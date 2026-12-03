@extends('layouts.app')

@section('title', 'Subscription Payments')

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">

                @include('common.alert')

                <div class="card">
                    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-0">Subscription Payments</h5>
                            <small class="text-muted">Total received: &#8377; {{ number_format($totalPaid, 2) }}</small>
                        </div>
                        <form method="GET" class="d-flex gap-2">
                            <select name="status" class="form-select form-select-sm" style="width:auto;">
                                <option value="">All</option>
                                <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                                <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                                <option value="created" {{ request('status') === 'created' ? 'selected' : '' }}>Pending</option>
                            </select>
                            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm"
                                placeholder="Clinic, mobile, order / payment id">
                            <button class="btn btn-sm btn-primary" type="submit">Filter</button>
                        </form>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table nowrap align-middle" style="width:100%">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Clinic</th>
                                        <th>Plan</th>
                                        <th>Type</th>
                                        <th>Amount</th>
                                        <th>Order ID</th>
                                        <th>Transaction ID</th>
                                        <th>Method</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($payments as $payment)
                                        <tr>
                                            <td>{{ $payment->created_at->format('d-m-Y h:i A') }}</td>
                                            <td>
                                                <a href="{{ route('clinic_subscriptions.show', $payment->clinic_id) }}">
                                                    {{ optional($payment->clinic)->name ?? $payment->billing_clinic_name }}
                                                </a>
                                            </td>
                                            <td>{{ optional($payment->plan)->name ?? '-' }}</td>
                                            <td>{{ $payment->is_renewal ? 'Renewal' : 'New' }}</td>
                                            <td>&#8377; {{ number_format($payment->amount, 2) }}</td>
                                            <td><small>{{ $payment->razorpay_order_id }}</small></td>
                                            <td><small>{{ $payment->razorpay_payment_id ?? '-' }}</small></td>
                                            <td>{{ $payment->payment_method ? ucfirst($payment->payment_method) : '-' }}</td>
                                            <td>@include('subscription.partials.payment_status', ['payment' => $payment])</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="9" class="text-center text-muted">No payments found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-center mt-3">
                            {{ $payments->links('pagination::bootstrap-4') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
