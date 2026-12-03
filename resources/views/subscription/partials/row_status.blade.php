@php
    $badge = [
        'Active' => 'bg-success',
        'Expiring Soon' => 'bg-warning',
        'Expired' => 'bg-danger',
        'Upcoming' => 'bg-primary',
        'Pending Payment' => 'bg-info',
        'Payment Failed' => 'bg-danger',
        'Cancelled' => 'bg-secondary',
    ][$label] ?? 'bg-secondary';
@endphp
<span class="badge {{ $badge }}">{{ $label }}</span>
