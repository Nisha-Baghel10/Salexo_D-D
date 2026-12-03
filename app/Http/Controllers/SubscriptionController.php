<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Models\ClinicPayment;
use App\Models\ClinicSubscription;
use App\Models\Plan;
use App\Models\DocumentSequence;
use App\Services\GstCalculator;
use App\Services\IndianStates;
use App\Services\RazorpayService;
use App\Services\SequenceService;
use App\Services\SettingsService;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Clinic panel: "My Subscription" page, plan purchase / renewal and
 * Razorpay payment handling.
 *
 * Payment flow
 *   1. createOrder()  - server creates the Razorpay order for the plan price
 *                       (price always taken from the database, never from the browser)
 *   2. Razorpay Checkout runs in the browser
 *   3. verify()       - server checks the signature and the payment with Razorpay,
 *                       then activates the subscription
 *   4. failed()       - browser reports a failed attempt (never activates anything)
 *   The Razorpay webhook (RazorpayWebhookController) does step 3 as a backup.
 */
class SubscriptionController extends Controller
{
    /** Reuse an unpaid order for the same plan created within this many minutes. */
    private const ORDER_REUSE_MINUTES = 30;

    private SubscriptionService $subscriptions;
    private RazorpayService $razorpay;
    private GstCalculator $gst;

    public function __construct(SubscriptionService $subscriptions, RazorpayService $razorpay, GstCalculator $gst)
    {
        $this->middleware(['auth', 'no.cache']);
        $this->subscriptions = $subscriptions;
        $this->razorpay = $razorpay;
        $this->gst = $gst;
    }

    public function index()
    {
        $clinic = $this->clinicOrFail();
        $summary = $this->subscriptions->summary($clinic->clinic_id, true);

        $plans = Plan::purchasable()->orderBy('price')->get()
            ->map(function (Plan $plan) use ($clinic) {
                $plan->period = $this->subscriptions->periodFor($clinic->clinic_id, $plan);
                return $plan;
            })
            ->filter(fn (Plan $plan) => $plan->period !== null)
            ->values();

        $history = ClinicSubscription::where('clinic_id', $clinic->clinic_id)
            ->orderByDesc('subscription_id')
            ->get();

        $payments = ClinicPayment::with('plan')
            ->where('clinic_id', $clinic->clinic_id)
            ->orderByDesc('clinic_payment_id')
            ->get();

        return view('subscription.index', [
            'clinic' => $clinic,
            'summary' => $summary,
            'plans' => $plans,
            'history' => $history,
            'payments' => $payments,
            'canPay' => $this->canPay(),
            'razorpayReady' => $this->razorpay->isConfigured(),
            'isRenewal' => $this->subscriptions->isRenewal($clinic->clinic_id),
            'states' => IndianStates::names(),
            'gstSettings' => $this->gstSettingsForView(),
            'preselectedPlanId' => $this->preselectedPlanId($clinic, $plans),
            'canStartTrial' => $this->canPay() && $this->subscriptions->canStartTrial($clinic->clinic_id),
            'trialDays' => app(SettingsService::class)->trialDays(),
        ]);
    }

    /** Tax preview for the payment page (the server recalculates when the order is created). */
    public function taxPreview(Request $request)
    {
        $data = $request->validate([
            'plan_id' => 'required|integer',
            'billing_state' => 'nullable|string|max:100',
            'gst_number' => 'nullable|string|max:20',
        ]);

        $plan = Plan::purchasable()->whereKey($data['plan_id'])->firstOrFail();

        return response()->json(['success' => true] + $this->gst->calculate($plan->price, $data['billing_state'] ?? null, $data['gst_number'] ?? null));
    }

    /**
     * A clinic that registered with a paid plan (and so got no trial) may still
     * choose the free trial once, as long as it never had any subscription.
     */
    public function startTrial()
    {
        abort_unless($this->canPay(), 403);
        $clinic = $this->clinicOrFail();

        if (!$this->subscriptions->canStartTrial($clinic->clinic_id)) {
            return redirect()->route('subscription.index')->with('error', 'The free trial is not available for this clinic.');
        }

        DB::transaction(function () use ($clinic) {
            $this->subscriptions->startTrial($clinic);
            $clinic->update(['registration_plan_type' => 'trial', 'registration_plan_id' => null]);
        });

        return redirect()->route('home')->with('success', 'Your ' . app(SettingsService::class)->trialDays() . '-day free trial is now active.');
    }

    private function gstSettingsForView(): array
    {
        $settings = app(SettingsService::class);

        return [
            'enabled' => $settings->gstEnabled(),
            'mode' => $settings->get('gst_mode'),
            'company_state' => $settings->get('company_state'),
        ];
    }

    /** Plan chosen on the registration form, if it can still be bought. */
    private function preselectedPlanId(Clinic $clinic, $plans): ?int
    {
        $id = (int) request('plan', $clinic->registration_plan_id);

        return $plans->firstWhere('plan_id', $id) ? $id : optional($plans->first())->plan_id;
    }

    /**
     * Step 1: create (or reuse) a Razorpay order. Returns the data Razorpay Checkout needs.
     */
    public function createOrder(Request $request)
    {
        if (!$this->canPay()) {
            return response()->json(['success' => false, 'message' => 'Only the clinic admin can make payments.'], 403);
        }

        $validated = $request->validate([
            'plan_id' => 'required|integer',
            'billing_name' => 'required|string|max:100',
            'billing_email' => 'required|email|max:150',
            'billing_mobile' => 'required|digits:10',
            'billing_clinic_name' => 'required|string|max:150',
            'billing_address' => 'required|string|max:255',
            'billing_city' => 'nullable|string|max:100',
            'billing_state' => [app(SettingsService::class)->gstEnabled() ? 'required' : 'nullable', 'string', 'max:100'],
            'billing_pincode' => 'nullable|digits:6',
            'gst_number' => ['nullable', 'string', 'size:15', 'regex:/^[0-9A-Z]{15}$/i'],
        ], [
            'gst_number.size' => 'GST number must be 15 characters.',
            'gst_number.regex' => 'GST number may contain only letters and digits.',
        ]);

        $clinic = $this->clinicOrFail();
        $plan = Plan::purchasable()->whereKey($validated['plan_id'])->first();

        if (!$plan) {
            return response()->json(['success' => false, 'message' => 'This plan is not available.'], 422);
        }

        $period = $this->subscriptions->periodFor($clinic->clinic_id, $plan);
        if (!$period) {
            return response()->json([
                'success' => false,
                'message' => 'Your current subscription already covers the whole period of this plan.',
            ], 422);
        }

        if (!$this->razorpay->isConfigured()) {
            return response()->json(['success' => false, 'message' => 'Online payment is not configured. Please contact support.'], 503);
        }

        $billing = collect($validated)->except('plan_id')->all();
        $billing['gst_number'] = isset($billing['gst_number']) ? strtoupper($billing['gst_number']) : null;
        $currency = config('subscription.currency', 'INR');

        // GST is always calculated on the server from the plan price in the database.
        $tax = $this->gst->calculate($plan->price, $billing['billing_state'] ?? null, $billing['gst_number']);
        unset($tax['plan_amount']);

        // Duplicate prevention: reuse the recent unpaid order for the same plan and final amount
        // instead of creating a new Razorpay order every time the button is clicked.
        $payment = ClinicPayment::where('clinic_id', $clinic->clinic_id)
            ->where('plan_id', $plan->plan_id)
            ->where('status', ClinicPayment::STATUS_CREATED)
            ->where('amount', $plan->price)
            ->where('total_amount', $tax['total_amount'])
            ->where('tax_type', $tax['tax_type'])
            ->where('created_at', '>=', now()->subMinutes(self::ORDER_REUSE_MINUTES))
            ->latest('clinic_payment_id')
            ->first();

        try {
            if ($payment) {
                $payment->update($billing + ['place_of_supply' => $tax['place_of_supply']]);
            } else {
                $amountInPaise = \App\Services\Money::toPaise($tax['total_amount']);

                // Our own order reference (SALEXO-DENT-{n}). Razorpay generates its own order id,
                // which is stored separately in razorpay_order_id; our reference is sent as the receipt.
                $prefix = trim((string) app(SettingsService::class)->get('order_reference_prefix')) ?: 'SALEXO-DENT';
                $orderReference = $prefix . '-' . app(SequenceService::class)->next(DocumentSequence::TYPE_ORDER, $prefix);

                $orderId = $this->razorpay->createOrder($amountInPaise, $currency, $orderReference, [
                    'order_reference' => $orderReference,
                    'clinic_id' => (string) $clinic->clinic_id,
                    'plan_id' => (string) $plan->plan_id,
                ]);

                $payment = DB::transaction(function () use ($clinic, $plan, $period, $orderId, $orderReference, $billing, $tax, $currency, $request) {
                    $subscription = ClinicSubscription::create([
                        'clinic_id' => $clinic->clinic_id,
                        'plan_id' => $plan->plan_id,
                        'plan_name' => $plan->name,
                        'type' => $period['is_renewal'] ? ClinicSubscription::TYPE_RENEWAL : ClinicSubscription::TYPE_NEW,
                        'amount' => $plan->price,
                        'status' => ClinicSubscription::STATUS_PENDING_PAYMENT,
                        'created_by' => Auth::id(),
                    ]);

                    $payment = ClinicPayment::create($billing + $tax + [
                        'order_reference' => $orderReference,
                        'clinic_id' => $clinic->clinic_id,
                        'plan_id' => $plan->plan_id,
                        'plan_name' => $plan->name,
                        'subscription_id' => $subscription->subscription_id,
                        'is_renewal' => $period['is_renewal'],
                        'amount' => $plan->price,
                        'currency' => $currency,
                        'razorpay_order_id' => $orderId,
                        'status' => ClinicPayment::STATUS_CREATED,
                        'created_by' => Auth::id(),
                        'strIP' => $request->ip(),
                    ]);

                    $subscription->update(['clinic_payment_id' => $payment->clinic_payment_id]);

                    return $payment;
                });
            }
        } catch (\Throwable $th) {
            Log::error('Razorpay order creation failed', ['clinic_id' => $clinic->clinic_id, 'error' => $th->getMessage()]);

            return response()->json(['success' => false, 'message' => 'Could not start the payment. Please try again.'], 500);
        }

        return response()->json([
            'success' => true,
            'key' => $this->razorpay->keyId(),
            'order_id' => $payment->razorpay_order_id,
            'amount' => $payment->amount_in_paise,
            'currency' => $payment->currency,
            'name' => app(SettingsService::class)->get('company_name') ?: config('app.name'),
            'description' => $plan->name . ' (' . $period['start']->format('d-m-Y') . ' to ' . $period['end']->format('d-m-Y') . ')',
            'order_reference' => $payment->order_reference,
            'notes' => ['order_reference' => $payment->order_reference],
            'prefill' => [
                'name' => $payment->billing_name,
                'email' => $payment->billing_email,
                'contact' => $payment->billing_mobile,
            ],
        ]);
    }

    /**
     * Step 3: verify the payment on the server and activate the subscription.
     */
    public function verify(Request $request)
    {
        $data = $request->validate([
            'razorpay_order_id' => 'required|string|max:50',
            'razorpay_payment_id' => 'required|string|max:50',
            'razorpay_signature' => 'required|string|max:255',
        ]);

        $clinic = $this->clinicOrFail();
        $payment = ClinicPayment::where('razorpay_order_id', $data['razorpay_order_id'])
            ->where('clinic_id', $clinic->clinic_id)
            ->first();

        if (!$payment) {
            return response()->json(['success' => false, 'message' => 'Payment not found.'], 404);
        }

        // Duplicate submit (double click, page refresh, webhook already handled it)
        if ($payment->status === ClinicPayment::STATUS_PAID) {
            return $this->successResponse();
        }

        // 1. Signature check: proves Razorpay issued this payment for this order.
        if (!$this->razorpay->isValidPaymentSignature($data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature'])) {
            $this->subscriptions->markPaymentFailed($payment->clinic_payment_id, 'Signature verification failed');
            Log::warning('Razorpay signature mismatch', ['clinic_payment_id' => $payment->clinic_payment_id]);

            return response()->json(['success' => false, 'message' => 'Payment verification failed. If money was debited, it will be refunded by Razorpay.'], 422);
        }

        // 2. Payment id must not already be used by another record.
        $usedElsewhere = ClinicPayment::where('razorpay_payment_id', $data['razorpay_payment_id'])
            ->where('clinic_payment_id', '!=', $payment->clinic_payment_id)
            ->exists();
        if ($usedElsewhere) {
            return response()->json(['success' => false, 'message' => 'This payment has already been used.'], 422);
        }

        // 3. Confirm status and amount with Razorpay (server to server).
        $method = null;
        $remote = null;
        try {
            $remote = $this->razorpay->fetchPayment($data['razorpay_payment_id']);
            $method = $remote['method'] ?? null;

            if (($remote['order_id'] ?? null) !== $payment->razorpay_order_id
                || (int) ($remote['amount'] ?? 0) !== $payment->amount_in_paise
                || strtoupper($remote['currency'] ?? '') !== strtoupper($payment->currency)) {
                $this->subscriptions->markPaymentFailed($payment->clinic_payment_id, 'Amount / order mismatch');

                return response()->json(['success' => false, 'message' => 'Payment details do not match the order.'], 422);
            }

            if (($remote['status'] ?? null) === 'authorized') {
                $remote = $this->razorpay->capturePayment($data['razorpay_payment_id'], $payment->amount_in_paise, $payment->currency);
            }

            if (($remote['status'] ?? null) !== 'captured') {
                $this->subscriptions->markPaymentFailed($payment->clinic_payment_id, 'Payment status: ' . ($remote['status'] ?? 'unknown'));

                return response()->json(['success' => false, 'message' => 'Payment was not completed.'], 422);
            }
        } catch (\Throwable $th) {
            // The signature is already verified on the server, so a temporary network
            // problem talking to Razorpay should not lose a genuine payment.
            Log::warning('Razorpay payment fetch failed, continuing with verified signature', [
                'clinic_payment_id' => $payment->clinic_payment_id,
                'error' => $th->getMessage(),
            ]);
        }

        try {
            $this->subscriptions->activateFromPayment(
                $payment->clinic_payment_id,
                $data['razorpay_payment_id'],
                $data['razorpay_signature'],
                $method,
                $remote ? array_intersect_key($remote, array_flip([
                    'id', 'order_id', 'amount', 'currency', 'status', 'method', 'bank', 'wallet', 'vpa',
                    'card_id', 'email', 'contact', 'fee', 'tax', 'acquirer_data', 'created_at',
                ])) : null
            );
        } catch (\Throwable $th) {
            Log::error('Subscription activation failed', ['clinic_payment_id' => $payment->clinic_payment_id, 'error' => $th->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Payment received but activation failed. Please contact support with payment id ' . $data['razorpay_payment_id'] . '.',
            ], 500);
        }

        return $this->successResponse();
    }

    /**
     * Step 4: the browser reports a failed / cancelled payment attempt.
     */
    public function failed(Request $request)
    {
        $data = $request->validate([
            'razorpay_order_id' => 'required|string|max:50',
            'razorpay_payment_id' => 'nullable|string|max:50',
            'reason' => 'nullable|string|max:255',
        ]);

        $clinic = $this->clinicOrFail();
        $payment = ClinicPayment::where('razorpay_order_id', $data['razorpay_order_id'])
            ->where('clinic_id', $clinic->clinic_id)
            ->first();

        if ($payment) {
            $this->subscriptions->markPaymentFailed($payment->clinic_payment_id, $data['reason'] ?? 'Payment failed');
        }

        return response()->json(['success' => true, 'message' => 'Payment failed. You can try again.']);
    }

    private function successResponse()
    {
        $clinic = $this->clinicOrFail();
        $summary = $this->subscriptions->summary($clinic->clinic_id, true);

        $message = 'Payment successful. Your subscription is active';
        if ($summary['access_end']) {
            $message .= ' until ' . $summary['access_end']->format('d-m-Y');
        } elseif ($summary['next']) {
            $message = 'Payment successful. Your plan starts on ' . $summary['next']->start_date->format('d-m-Y');
        }

        session()->flash('success', $message . '.');

        return response()->json([
            'success' => true,
            'message' => $message . '.',
            'redirect' => $summary['has_access'] ? route('home') : route('subscription.index'),
        ]);
    }

    private function clinicOrFail(): Clinic
    {
        $user = Auth::user();

        abort_unless($user && in_array((int) $user->role_id, [2, 3], true) && $user->clinic_id, 403);

        return Clinic::where('clinic_id', $user->clinic_id)->firstOrFail();
    }

    /** Only the clinic admin (role_id 2) may pay; employees can only view. */
    private function canPay(): bool
    {
        return (int) optional(Auth::user())->role_id === 2;
    }
}
