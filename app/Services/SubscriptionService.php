<?php

namespace App\Services;

use App\Models\Clinic;
use App\Models\ClinicPayment;
use App\Models\ClinicSubscription;
use App\Models\Plan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * All subscription business rules live here so that controllers,
 * middleware and views use the same logic.
 *
 * Rules
 * -----
 * - A clinic has access on a day when it has an "active" subscription row
 *   whose start_date <= today <= end_date (both dates inclusive).
 * - Plans are fixed calendar periods (plan.start_date .. plan.end_date).
 * - Buying / renewing a plan:
 *     base  = day after the clinic's latest end date, if that end date is today or later
 *             (renewing early never cuts the remaining period), otherwise today
 *     start = the later of base and plan.start_date
 *     end   = plan.end_date
 *   If start would fall after end the plan cannot be bought by that clinic.
 * - New clinics get a free trial: today .. today + trial_days.
 */
class SubscriptionService
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_EXPIRING_SOON = 'expiring_soon';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_PAYMENT_FAILED = 'payment_failed';

    public const STATUS_LABELS = [
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_EXPIRING_SOON => 'Expiring Soon',
        self::STATUS_EXPIRED => 'Expired',
        self::STATUS_PENDING_PAYMENT => 'Pending Payment',
        self::STATUS_PAYMENT_FAILED => 'Payment Failed',
    ];

    public const STATUS_BADGES = [
        self::STATUS_ACTIVE => 'bg-success',
        self::STATUS_EXPIRING_SOON => 'bg-warning',
        self::STATUS_EXPIRED => 'bg-danger',
        self::STATUS_PENDING_PAYMENT => 'bg-info',
        self::STATUS_PAYMENT_FAILED => 'bg-danger',
    ];

    /** Per-request cache so the middleware and views do not repeat queries. */
    private array $summaryCache = [];

    // ------------------------------------------------------------------
    // Reading the state of a clinic
    // ------------------------------------------------------------------

    public function hasAccess(int $clinicId): bool
    {
        return $this->summary($clinicId)['has_access'];
    }

    /** The subscription row covering today, if any. */
    public function currentSubscription(int $clinicId): ?ClinicSubscription
    {
        return $this->summary($clinicId)['current'];
    }

    /**
     * Everything the screens need to know about a clinic's subscription.
     *
     * @return array{
     *   status:string, label:string, badge:string, has_access:bool,
     *   current:?ClinicSubscription, access_end:?Carbon, remaining_days:int,
     *   next:?ClinicSubscription
     * }
     */
    public function summary(int $clinicId, bool $fresh = false): array
    {
        if (!$fresh && isset($this->summaryCache[$clinicId])) {
            return $this->summaryCache[$clinicId];
        }

        $rows = ClinicSubscription::where('clinic_id', $clinicId)->get();

        return $this->summaryCache[$clinicId] = $this->summarize($rows);
    }

    /**
     * Same as summary(), calculated from rows that are already loaded
     * (used by the Super Admin list to avoid one query per clinic).
     *
     * @param Collection<ClinicSubscription> $rows all subscription rows of ONE clinic
     */
    public function summarize(Collection $rows): array
    {
        $today = today();

        $activated = $rows->filter(function (ClinicSubscription $row) {
            return $row->status === ClinicSubscription::STATUS_ACTIVE && $row->start_date && $row->end_date;
        });

        $current = $activated
            ->filter(fn (ClinicSubscription $row) => $row->start_date->lte($today) && $row->end_date->gte($today))
            ->sortByDesc(fn (ClinicSubscription $row) => $row->end_date->timestamp)
            ->first();

        // Paid period that starts in the future (renewal already bought).
        $next = $activated
            ->filter(fn (ClinicSubscription $row) => $row->start_date->gt($today))
            ->sortBy(fn (ClinicSubscription $row) => $row->start_date->timestamp)
            ->first();

        $accessEnd = $current ? $this->accessEndDate($activated, $current) : null;

        if ($current) {
            $remaining = $today->diffInDays($accessEnd);
            $status = $remaining <= app(SettingsService::class)->expiringSoonDays()
                ? self::STATUS_EXPIRING_SOON
                : self::STATUS_ACTIVE;
        } else {
            $remaining = 0;
            $status = $this->statusWithoutAccess($rows, $activated->isNotEmpty());
        }

        return [
            'status' => $status,
            'label' => self::STATUS_LABELS[$status],
            'badge' => self::STATUS_BADGES[$status],
            'has_access' => (bool) $current,
            'current' => $current,
            'access_end' => $accessEnd,
            'remaining_days' => $remaining,
            'next' => $next,
        ];
    }

    /**
     * Last day of uninterrupted access starting from the current subscription
     * (follows renewals that begin on or before the day after the previous one ends).
     */
    private function accessEndDate(Collection $activated, ClinicSubscription $current): Carbon
    {
        $end = $current->end_date->copy();

        $following = $activated
            ->filter(fn (ClinicSubscription $row) => $row->end_date->gt($end))
            ->sortBy(fn (ClinicSubscription $row) => $row->start_date->timestamp);

        foreach ($following as $row) {
            if ($row->start_date->gt($end->copy()->addDay())) {
                break; // gap in coverage
            }
            if ($row->end_date->gt($end)) {
                $end = $row->end_date->copy();
            }
        }

        return $end;
    }

    /** Latest end date of any activated subscription (past, current or future). */
    public function latestEndDate(int $clinicId): ?Carbon
    {
        $date = ClinicSubscription::activated()->where('clinic_id', $clinicId)->max('end_date');

        return $date ? Carbon::parse($date)->startOfDay() : null;
    }

    private function statusWithoutAccess(Collection $rows, bool $everActivated): string
    {
        $latest = $rows
            ->where('status', '!=', ClinicSubscription::STATUS_CANCELLED)
            ->sortByDesc('subscription_id')
            ->first();

        if ($latest && $latest->status === ClinicSubscription::STATUS_PAYMENT_FAILED) {
            return self::STATUS_PAYMENT_FAILED;
        }
        if ($latest && $latest->status === ClinicSubscription::STATUS_PENDING_PAYMENT) {
            return self::STATUS_PENDING_PAYMENT;
        }

        return $everActivated ? self::STATUS_EXPIRED : self::STATUS_PENDING_PAYMENT;
    }

    // ------------------------------------------------------------------
    // Dates for a purchase
    // ------------------------------------------------------------------

    /**
     * Period the clinic would get if it bought $plan today.
     * Returns null when the plan cannot give this clinic any days.
     *
     * @return array{start:Carbon, end:Carbon, days:int, is_renewal:bool}|null
     */
    public function periodFor(int $clinicId, Plan $plan, ?Carbon $today = null): ?array
    {
        $today = ($today ?: today())->copy()->startOfDay();
        $latestEnd = $this->latestEndDate($clinicId);

        $base = ($latestEnd && $latestEnd->gte($today)) ? $latestEnd->copy()->addDay() : $today;
        $start = $plan->start_date->gt($base) ? $plan->start_date->copy() : $base;
        $end = $plan->end_date->copy();

        if ($start->gt($end)) {
            return null;
        }

        return [
            'start' => $start,
            'end' => $end,
            'days' => Plan::daysBetween($start, $end),
            'is_renewal' => $this->isRenewal($clinicId),
        ];
    }

    /** A purchase is a renewal once the clinic has had any paid / admin-given period. */
    public function isRenewal(int $clinicId): bool
    {
        return ClinicSubscription::activated()
            ->where('clinic_id', $clinicId)
            ->where(function ($query) {
                $query->whereIn('type', [
                    ClinicSubscription::TYPE_NEW,
                    ClinicSubscription::TYPE_RENEWAL,
                    ClinicSubscription::TYPE_MANUAL,
                ])->orWhere(function ($query) {
                    $query->where('type', ClinicSubscription::TYPE_LEGACY)->where('amount', '>', 0);
                });
            })
            ->exists();
    }

    // ------------------------------------------------------------------
    // Changing subscriptions
    // ------------------------------------------------------------------

    /** True when the clinic never had a trial and never had any active period. */
    public function canStartTrial(int $clinicId): bool
    {
        return !ClinicSubscription::where('clinic_id', $clinicId)
            ->where(function ($query) {
                $query->where('type', ClinicSubscription::TYPE_TRIAL)
                    ->orWhere('status', ClinicSubscription::STATUS_ACTIVE);
            })
            ->exists();
    }

    /** Free trial for a newly registered clinic. Does nothing if it already had one. */
    public function startTrial(Clinic $clinic): ?ClinicSubscription
    {
        $alreadyHadTrial = ClinicSubscription::where('clinic_id', $clinic->clinic_id)
            ->whereIn('type', [ClinicSubscription::TYPE_TRIAL])
            ->exists();

        if ($alreadyHadTrial) {
            return null;
        }

        $days = app(SettingsService::class)->trialDays(); // Super Admin → Settings (falls back to SUBSCRIPTION_TRIAL_DAYS)
        $start = today();

        $subscription = ClinicSubscription::create([
            'clinic_id' => $clinic->clinic_id,
            'plan_id' => null,
            'plan_name' => "Free Trial ({$days} days)",
            'type' => ClinicSubscription::TYPE_TRIAL,
            'amount' => 0,
            'start_date' => $start->toDateString(),
            'end_date' => $start->copy()->addDays($days)->toDateString(),
            'duration_days' => $days,
            'status' => ClinicSubscription::STATUS_ACTIVE,
            'activated_at' => now(),
        ]);

        $this->syncClinicDates($clinic->clinic_id);

        return $subscription;
    }

    /**
     * Activate the subscription that belongs to a verified Razorpay payment.
     * Safe to call more than once for the same payment (browser + webhook):
     * the second call returns the already-active subscription.
     */
    public function activateFromPayment(
        int $clinicPaymentId,
        string $razorpayPaymentId,
        ?string $signature = null,
        ?string $method = null,
        ?array $gatewayResponse = null
    ): ClinicSubscription {
        $newInvoice = null;
        app(InvoiceService::class)->prepareSequence();

        // Up to 3 attempts: a deadlock between simultaneous activations is retried (activation is idempotent).
        $subscription = DB::transaction(function () use ($clinicPaymentId, $razorpayPaymentId, $signature, $method, $gatewayResponse, &$newInvoice) {
            /** @var ClinicPayment $payment */
            $payment = ClinicPayment::whereKey($clinicPaymentId)->lockForUpdate()->firstOrFail();

            if ($payment->status === ClinicPayment::STATUS_PAID) {
                return $payment->subscription;
            }

            // Serialise activations of the same clinic so two payments cannot get overlapping periods.
            Clinic::where('clinic_id', $payment->clinic_id)->lockForUpdate()->first();

            $plan = Plan::findOrFail($payment->plan_id);
            $period = $this->periodFor($payment->clinic_id, $plan);

            if (!$period) {
                // The plan's period ended between order creation and payment. The money was
                // received, so give the clinic the plan's number of days from the next free day.
                $latestEnd = $this->latestEndDate($payment->clinic_id);
                $start = ($latestEnd && $latestEnd->gte(today())) ? $latestEnd->copy()->addDay() : today();
                $period = [
                    'start' => $start,
                    'end' => $start->copy()->addDays(max($plan->duration_days, 1) - 1),
                    'days' => max($plan->duration_days, 1),
                ];
            }

            $subscription = ClinicSubscription::whereKey($payment->subscription_id)->lockForUpdate()->firstOrFail();
            $subscription->update([
                'start_date' => $period['start']->toDateString(),
                'end_date' => $period['end']->toDateString(),
                'duration_days' => $period['days'],
                'status' => ClinicSubscription::STATUS_ACTIVE,
                'activated_at' => now(),
            ]);

            $payment->update([
                'razorpay_payment_id' => $razorpayPaymentId,
                'razorpay_signature' => $signature ?: $payment->razorpay_signature,
                'payment_method' => $method ?: $payment->payment_method,
                'status' => ClinicPayment::STATUS_PAID,
                'failure_reason' => null,
                'gateway_response' => $gatewayResponse ?: $payment->gateway_response,
                'paid_at' => now(),
            ]);

            $this->syncClinicDates($payment->clinic_id);

            // Tax invoice: numbered inside this transaction, so the number is used only if the
            // payment is really marked as paid (see InvoiceService for the numbering rules).
            $newInvoice = app(InvoiceService::class)->createForPayment($payment);

            return $subscription->fresh();
        }, 3);

        // Email the invoice only after the transaction has committed (a mail failure never affects the payment).
        if ($newInvoice) {
            app(InvoiceMailer::class)->send($newInvoice);
        }

        return $subscription;
    }

    /** Record a failed payment. A payment that is already paid is never changed. */
    public function markPaymentFailed(int $clinicPaymentId, ?string $reason, ?string $razorpayPaymentId = null): void
    {
        DB::transaction(function () use ($clinicPaymentId, $reason, $razorpayPaymentId) {
            $payment = ClinicPayment::whereKey($clinicPaymentId)->lockForUpdate()->first();

            if (!$payment || $payment->status === ClinicPayment::STATUS_PAID) {
                return;
            }

            $payment->update([
                'status' => ClinicPayment::STATUS_FAILED,
                'failure_reason' => $reason ? mb_substr($reason, 0, 255) : 'Payment failed',
            ]);

            ClinicSubscription::whereKey($payment->subscription_id)
                ->where('status', '!=', ClinicSubscription::STATUS_ACTIVE)
                ->update(['status' => ClinicSubscription::STATUS_PAYMENT_FAILED]);
        });
    }

    /** Super Admin: give a clinic access for a period without payment. */
    public function manualActivate(
        Clinic $clinic,
        Carbon $start,
        Carbon $end,
        ?Plan $plan,
        float $amount,
        ?string $remarks,
        ?int $adminUserId
    ): ClinicSubscription {
        return DB::transaction(function () use ($clinic, $start, $end, $plan, $amount, $remarks, $adminUserId) {
            $subscription = ClinicSubscription::create([
                'clinic_id' => $clinic->clinic_id,
                'plan_id' => optional($plan)->plan_id,
                'plan_name' => $plan ? $plan->name : 'Manual Activation',
                'type' => ClinicSubscription::TYPE_MANUAL,
                'amount' => $amount,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'duration_days' => Plan::daysBetween($start, $end),
                'status' => ClinicSubscription::STATUS_ACTIVE,
                'created_by' => $adminUserId,
                'remarks' => $remarks,
                'activated_at' => now(),
            ]);

            $this->syncClinicDates($clinic->clinic_id);

            return $subscription;
        });
    }

    /** Super Admin: switch off one subscription period. */
    public function cancel(ClinicSubscription $subscription, ?string $remarks, ?int $adminUserId): void
    {
        DB::transaction(function () use ($subscription, $remarks, $adminUserId) {
            $subscription->update([
                'status' => ClinicSubscription::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'remarks' => trim(($subscription->remarks ? $subscription->remarks . ' | ' : '')
                    . 'Deactivated by admin #' . $adminUserId . ($remarks ? ': ' . $remarks : '')),
            ]);

            $this->syncClinicDates($subscription->clinic_id);
        });
    }

    /**
     * Keep the existing clinic.start_date / clinic.end_date columns in step with
     * the subscription history, because existing screens already display them.
     */
    public function syncClinicDates(int $clinicId): void
    {
        $summary = $this->summary($clinicId, true);

        if ($summary['current']) {
            $start = $summary['current']->start_date;
            $end = $summary['access_end'];
        } else {
            $latest = ClinicSubscription::activated()
                ->where('clinic_id', $clinicId)
                ->orderByDesc('end_date')
                ->first();

            $start = optional($latest)->start_date;
            $end = optional($latest)->end_date;
        }

        Clinic::where('clinic_id', $clinicId)->update([
            'start_date' => $start ? $start->toDateString() : null,
            'end_date' => $end ? $end->toDateString() : null,
        ]);

        unset($this->summaryCache[$clinicId]);
    }
}
