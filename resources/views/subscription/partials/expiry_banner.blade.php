{{-- Shown on the clinic dashboard when the subscription is about to expire --}}
@php
    $subscriptionUser = Auth::user();
    $subscriptionSummary = ($subscriptionUser && in_array((int) $subscriptionUser->role_id, [2, 3]) && $subscriptionUser->clinic_id)
        ? app(\App\Services\SubscriptionService::class)->summary((int) $subscriptionUser->clinic_id)
        : null;
@endphp

@if ($subscriptionSummary && $subscriptionSummary['status'] === 'expiring_soon' && !$subscriptionSummary['next'])
    <div class="alert alert-warning d-flex justify-content-between align-items-center" role="alert">
        <span>
            <i class="ri-alarm-warning-line align-middle me-1"></i>
            Your subscription expires on <strong>{{ $subscriptionSummary['access_end']->format('d-m-Y') }}</strong>
            ({{ $subscriptionSummary['remaining_days'] }} {{ \Illuminate\Support\Str::plural('day', $subscriptionSummary['remaining_days']) }} left).
        </span>
        @if ((int) $subscriptionUser->role_id === 2)
            <a href="{{ route('subscription.index') }}" class="btn btn-sm btn-warning">Renew Plan</a>
        @endif
    </div>
@endif
