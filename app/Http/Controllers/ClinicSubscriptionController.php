<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Models\ClinicPayment;
use App\Models\ClinicSubscription;
use App\Models\Plan;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Super Admin: registered clinics with their subscription status,
 * subscription / renewal history, payment history and manual activation.
 * Routes are protected by the "superadmin" middleware (role_id = 1).
 */
class ClinicSubscriptionController extends Controller
{
    private const PER_PAGE = 20;

    private SubscriptionService $subscriptions;

    public function __construct(SubscriptionService $subscriptions)
    {
        $this->subscriptions = $subscriptions;
    }

    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', Rule::in(array_keys(SubscriptionService::STATUS_LABELS))],
            'search' => 'nullable|string|max:100',
        ]);

        $clinicQuery = Clinic::query()->orderByDesc('clinic_id');

        if ($search = trim((string) $request->search)) {
            $clinicQuery->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('doctor', 'like', "%{$search}%")
                    ->orWhere('mobile_no', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $clinics = $clinicQuery->get();

        // One query for all subscription rows, then statuses are calculated in PHP.
        $rowsByClinic = ClinicSubscription::whereIn('clinic_id', $clinics->pluck('clinic_id'))
            ->get()
            ->groupBy('clinic_id');

        $clinics->each(function (Clinic $clinic) use ($rowsByClinic) {
            $clinic->summary = $this->subscriptions->summarize($rowsByClinic->get($clinic->clinic_id, collect()));
        });

        $counts = collect(SubscriptionService::STATUS_LABELS)->map(function ($label, $status) use ($clinics) {
            return $clinics->filter(fn ($clinic) => $clinic->summary['status'] === $status)->count();
        });

        if ($request->filled('status')) {
            $clinics = $clinics->filter(fn ($clinic) => $clinic->summary['status'] === $request->status)->values();
        }

        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginated = new LengthAwarePaginator(
            $clinics->forPage($page, self::PER_PAGE)->values(),
            $clinics->count(),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('clinic_subscriptions.index', [
            'clinics' => $paginated,
            'counts' => $counts,
            'statusLabels' => SubscriptionService::STATUS_LABELS,
        ]);
    }

    public function show(int $clinic)
    {
        $clinic = Clinic::with('user')->where('clinic_id', $clinic)->firstOrFail();
        $summary = $this->subscriptions->summary($clinic->clinic_id, true);

        $history = ClinicSubscription::with('payment')
            ->where('clinic_id', $clinic->clinic_id)
            ->orderByDesc('subscription_id')
            ->get();

        $payments = ClinicPayment::with('plan')
            ->where('clinic_id', $clinic->clinic_id)
            ->orderByDesc('clinic_payment_id')
            ->get();

        // Suggested dates for each plan when activating manually.
        $plans = Plan::active()->orderByDesc('plan_id')->get()->map(function (Plan $plan) use ($clinic) {
            $period = $this->subscriptions->periodFor($clinic->clinic_id, $plan);

            return [
                'plan_id' => $plan->plan_id,
                'name' => $plan->name,
                'price' => (float) $plan->price,
                'start' => $period ? $period['start']->toDateString() : $plan->start_date->toDateString(),
                'end' => $period ? $period['end']->toDateString() : $plan->end_date->toDateString(),
            ];
        });

        $latestEnd = $this->subscriptions->latestEndDate($clinic->clinic_id);
        $suggestedStart = ($latestEnd && $latestEnd->gte(today())) ? $latestEnd->copy()->addDay() : today();

        return view('clinic_subscriptions.show', compact('clinic', 'summary', 'history', 'payments', 'plans', 'suggestedStart'));
    }

    public function activate(Request $request, int $clinic)
    {
        $clinic = Clinic::where('clinic_id', $clinic)->firstOrFail();

        $data = $request->validate([
            'plan_id' => ['nullable', Rule::exists('plans', 'plan_id')->where('isDelete', 0)],
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'amount' => 'required|numeric|min:0|max:9999999',
            'remarks' => 'required|string|max:200',
        ], [
            'remarks.required' => 'Please enter a reason for the manual activation.',
        ]);

        $plan = !empty($data['plan_id']) ? Plan::find($data['plan_id']) : null;

        $this->subscriptions->manualActivate(
            $clinic,
            Carbon::parse($data['start_date']),
            Carbon::parse($data['end_date']),
            $plan,
            (float) $data['amount'],
            $data['remarks'],
            Auth::id()
        );

        return redirect()->route('clinic_subscriptions.show', $clinic->clinic_id)
            ->with('success', 'Subscription activated from ' . Carbon::parse($data['start_date'])->format('d-m-Y')
                . ' to ' . Carbon::parse($data['end_date'])->format('d-m-Y') . '.');
    }

    public function deactivate(Request $request, int $subscription)
    {
        $subscription = ClinicSubscription::findOrFail($subscription);

        $data = $request->validate([
            'remarks' => 'nullable|string|max:200',
        ]);

        if ($subscription->status !== ClinicSubscription::STATUS_ACTIVE) {
            return back()->with('error', 'Only active subscription periods can be deactivated.');
        }

        $this->subscriptions->cancel($subscription, $data['remarks'] ?? null, Auth::id());

        return redirect()->route('clinic_subscriptions.show', $subscription->clinic_id)
            ->with('success', 'Subscription period deactivated.');
    }

    public function payments(Request $request)
    {
        $request->validate([
            'status' => 'nullable|in:created,paid,failed',
            'search' => 'nullable|string|max:100',
        ]);

        $payments = ClinicPayment::with(['clinic', 'plan'])
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->when(trim((string) $request->search), function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('razorpay_order_id', 'like', "%{$search}%")
                        ->orWhere('razorpay_payment_id', 'like', "%{$search}%")
                        ->orWhere('billing_clinic_name', 'like', "%{$search}%")
                        ->orWhere('billing_mobile', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('clinic_payment_id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $totalPaid = ClinicPayment::where('status', ClinicPayment::STATUS_PAID)->sum('amount');

        return view('clinic_subscriptions.payments', compact('payments', 'totalPaid'));
    }
}
