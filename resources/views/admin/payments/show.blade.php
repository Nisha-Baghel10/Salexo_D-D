@extends('layouts.app')

@section('title', 'Payment ' . ($payment->order_reference ?: $payment->razorpay_order_id))

@php($m = fn ($v) => '&#8377; ' . \App\Services\Money::format($v ?? 0))

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                @include('common.alert')
                @include('admin.partials.page_header', ['title' => 'Payment ' . ($payment->order_reference ?: '#' . $payment->clinic_payment_id), 'back' => route('payment_management.index')])
                <div class="row">
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center"><h6 class="card-title mb-0">Payment</h6>@include('subscription.partials.payment_status', ['payment' => $payment])</div>
                            <div class="card-body">
                                <table class="table table-sm mb-0">
                                    <tr><th style="width:42%">Internal order reference</th><td>{{ $payment->order_reference ?: '-' }}</td></tr>
                                    <tr><th>Razorpay order ID</th><td>{{ $payment->razorpay_order_id }}</td></tr>
                                    <tr><th>Razorpay payment ID</th><td>{{ $payment->razorpay_payment_id ?: '-' }}</td></tr>
                                    <tr><th>Method</th><td>{{ $payment->payment_method ? ucfirst($payment->payment_method) : '-' }}</td></tr>
                                    <tr><th>Created</th><td>{{ $payment->created_at->format('d-m-Y h:i:s A') }}</td></tr>
                                    <tr><th>Paid at</th><td>{{ optional($payment->paid_at)->format('d-m-Y h:i:s A') ?: '-' }}</td></tr>
                                    @if ($payment->failure_reason)<tr><th>Failure reason</th><td class="text-danger">{{ $payment->failure_reason }}</td></tr>@endif
                                    <tr><th>Renewal</th><td>{{ $payment->is_renewal ? 'Yes' : 'No (first purchase)' }}</td></tr>
                                </table>
                            </div>
                        </div>
                        <div class="card">
                            <div class="card-header"><h6 class="card-title mb-0">Amount &amp; GST</h6></div>
                            <div class="card-body">
                                <table class="table table-sm mb-0">
                                    <tr><th style="width:42%">Plan amount (taxable)</th><td class="text-end">{!! $m($payment->amount) !!}</td></tr>
                                    <tr><th>SGST ({{ (float) $payment->sgst_percent }}%)</th><td class="text-end">{!! $m($payment->sgst_amount) !!}</td></tr>
                                    <tr><th>CGST ({{ (float) $payment->cgst_percent }}%)</th><td class="text-end">{!! $m($payment->cgst_amount) !!}</td></tr>
                                    <tr><th>IGST ({{ (float) $payment->igst_percent }}%)</th><td class="text-end">{!! $m($payment->igst_amount) !!}</td></tr>
                                    <tr><th>Total GST</th><td class="text-end">{!! $m($payment->total_gst) !!}</td></tr>
                                    <tr class="table-light"><th>Final payable amount</th><td class="text-end fw-bold">{!! $m($payment->payable_amount) !!}</td></tr>
                                    <tr><th>Tax type</th><td class="text-end">{{ $payment->tax_label }}{{ $payment->place_of_supply ? ' · Place of supply: ' . $payment->place_of_supply : '' }}</td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header"><h6 class="card-title mb-0">Invoice</h6></div>
                            <div class="card-body">
                                @if ($payment->invoice)
                                    <p class="mb-2">Invoice <strong>{{ $payment->invoice->invoice_number }}</strong> dated {{ $payment->invoice->invoice_date->format('d-m-Y') }}
                                        @if ($payment->invoice->emailed_at)<br><small class="text-muted">Emailed {{ $payment->invoice->emailed_at->format('d-m-Y h:i A') }}</small>@endif</p>
                                    <a href="{{ route('payment_management.invoice', $payment->invoice->invoice_id) }}" class="btn btn-sm btn-primary">View / Print</a>
                                    <a href="{{ route('payment_management.invoice.download', $payment->invoice->invoice_id) }}" class="btn btn-sm btn-soft-primary">Download PDF</a>
                                @elseif ($payment->status === 'paid')
                                    <p class="text-muted">This payment was completed before invoicing was set up.</p>
                                    <form method="POST" action="{{ route('payment_management.generate_invoice', $payment->clinic_payment_id) }}" onsubmit="return confirm('Generate an invoice with the next invoice number?');">@csrf
                                        <button class="btn btn-sm btn-primary">Generate invoice</button></form>
                                @else
                                    <p class="text-muted mb-0">An invoice is created automatically only after a successful payment.</p>
                                @endif
                            </div>
                        </div>
                        <div class="card">
                            <div class="card-header"><h6 class="card-title mb-0">Clinic &amp; billing</h6></div>
                            <div class="card-body">
                                <table class="table table-sm mb-0">
                                    <tr><th style="width:42%">Clinic</th><td>
                                        @if ($payment->clinic)<a href="{{ route('clinic_subscriptions.show', $payment->clinic_id) }}">{{ $payment->clinic->name }}</a> (ID {{ $payment->clinic_id }})@else Clinic #{{ $payment->clinic_id }} @endif
                                    </td></tr>
                                    <tr><th>Billing name</th><td>{{ $payment->billing_name }}</td></tr>
                                    <tr><th>Billing clinic</th><td>{{ $payment->billing_clinic_name }}</td></tr>
                                    <tr><th>Email / Mobile</th><td>{{ $payment->billing_email }} / {{ $payment->billing_mobile }}</td></tr>
                                    <tr><th>Address</th><td>{{ $payment->billing_address }}{{ $payment->billing_city ? ', ' . $payment->billing_city : '' }}{{ $payment->billing_state ? ', ' . $payment->billing_state : '' }} {{ $payment->billing_pincode }}</td></tr>
                                    <tr><th>Customer GSTIN</th><td>{{ $payment->gst_number ?: '-' }}</td></tr>
                                </table>
                            </div>
                        </div>
                        <div class="card">
                            <div class="card-header"><h6 class="card-title mb-0">Plan &amp; subscription</h6></div>
                            <div class="card-body">
                                <table class="table table-sm mb-0">
                                    <tr><th style="width:42%">Plan</th><td>{{ $payment->plan_name ?: optional($payment->plan)->name }}</td></tr>
                                    @if ($payment->plan)
                                        <tr><th>Plan period / duration</th><td>{{ $payment->plan->start_date->format('d-m-Y') }} to {{ $payment->plan->end_date->format('d-m-Y') }} · {{ $payment->plan->duration_days }} days</td></tr>
                                    @endif
                                    @if ($payment->subscription)
                                        <tr><th>Subscription #</th><td>{{ $payment->subscription->subscription_id }} · {{ $payment->subscription->type_label }}</td></tr>
                                        <tr><th>Access period</th><td>{{ optional($payment->subscription->start_date)->format('d-m-Y') ?: '-' }} to {{ optional($payment->subscription->end_date)->format('d-m-Y') ?: '-' }}</td></tr>
                                        <tr><th>Subscription status</th><td>@include('subscription.partials.row_status', ['label' => $payment->subscription->display_status])</td></tr>
                                    @endif
                                </table>
                            </div>
                        </div>
                        @if ($payment->gateway_response)
                            <div class="card">
                                <div class="card-header"><h6 class="card-title mb-0">Transaction details (from Razorpay)</h6></div>
                                <div class="card-body"><pre class="small mb-0" style="white-space:pre-wrap">{{ json_encode($payment->gateway_response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre></div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
