@extends('layouts.app')

@section('title', 'Payment Management')

@php($m = fn ($v) => '&#8377; ' . \App\Services\Money::format($v ?? 0))

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                @include('common.alert')
                @include('admin.partials.page_header', ['title' => 'Payment Management', 'actions' => [
                    ['url' => route('payment_management.export', request()->query()), 'label' => 'Export to Excel', 'class' => 'btn-success', 'icon' => 'ri-file-excel-2-line'],
                ]])

                <div class="row g-3 mb-3">
                    @foreach ([
                        ['Paid payments', number_format($totals->cnt ?? 0), false],
                        ['Plan amount', $totals->plan_total, true],
                        ['SGST', $totals->sgst, true],
                        ['CGST', $totals->cgst, true],
                        ['IGST', $totals->igst, true],
                        ['Total received', $totals->final_total, true],
                    ] as [$label, $value, $isMoney])
                        <div class="col-6 col-md-4 col-xl-2">
                            <div class="card mb-0"><div class="card-body py-3">
                                <p class="text-muted text-uppercase small mb-1">{{ $label }}</p>
                                <h5 class="mb-0">{!! $isMoney ? $m($value) : e($value) !!}</h5>
                            </div></div>
                        </div>
                    @endforeach
                </div>
                <p class="text-muted small">Totals include only <strong>paid</strong> payments that match the filters.</p>

                <div class="card">
                    <div class="card-body">
                        <form class="row g-2 mb-3" method="GET">
                            <div class="col-md-3"><input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Clinic name, mobile, order / payment ID"></div>
                            <div class="col-md-3"><input type="text" name="invoice" class="form-control" value="{{ request('invoice') }}" placeholder="Invoice number"></div>
                            <div class="col-md-3">
                                <select name="status" class="form-select">
                                    <option value="">All statuses</option>
                                    <option value="paid" @selected(request('status') === 'paid')>Paid</option>
                                    <option value="failed" @selected(request('status') === 'failed')>Failed</option>
                                    <option value="created" @selected(request('status') === 'created')>Pending (not completed)</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select name="plan_id" class="form-select">
                                    <option value="">All plans</option>
                                    @foreach ($plans as $plan)<option value="{{ $plan->plan_id }}" @selected((string) request('plan_id') === (string) $plan->plan_id)>{{ $plan->name }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-3"><div class="input-group"><span class="input-group-text">From</span><input type="date" name="from" class="form-control" value="{{ request('from') }}"></div></div>
                            <div class="col-md-3"><div class="input-group"><span class="input-group-text">To</span><input type="date" name="to" class="form-control" value="{{ request('to') }}"></div></div>
                            <div class="col-md-3 d-flex gap-1"><button class="btn btn-primary">Filter</button><a href="{{ route('payment_management.index') }}" class="btn btn-light">Reset</a></div>
                        </form>
                        @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
                        <div class="table-responsive">
                            <table class="table align-middle table-nowrap">
                                <thead class="table-light">
                                    <tr><th>Date</th><th>Invoice</th><th>Clinic</th><th>Plan</th><th class="text-end">Plan amt</th><th class="text-end">SGST</th><th class="text-end">CGST</th><th class="text-end">IGST</th><th class="text-end">Final</th><th>Reference</th><th>Status</th><th></th></tr>
                                </thead>
                                <tbody>
                                    @forelse ($payments as $p)
                                        <tr>
                                            <td>{{ optional($p->paid_at ?: $p->created_at)->format('d-m-Y') }}<br><small class="text-muted">{{ optional($p->paid_at ?: $p->created_at)->format('h:i A') }}</small></td>
                                            <td>
                                                @if ($p->invoice)
                                                    <a href="{{ route('payment_management.invoice', $p->invoice->invoice_id) }}">{{ $p->invoice->invoice_number }}</a>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>{{ $p->billing_clinic_name ?: optional($p->clinic)->name }}<br><small class="text-muted">{{ $p->billing_mobile }}</small></td>
                                            <td>{{ $p->plan_name ?: optional($p->plan)->name }}</td>
                                            <td class="text-end">{!! $m($p->amount) !!}</td>
                                            <td class="text-end">{!! $m($p->sgst_amount) !!}<br><small class="text-muted">{{ (float) $p->sgst_percent }}%</small></td>
                                            <td class="text-end">{!! $m($p->cgst_amount) !!}<br><small class="text-muted">{{ (float) $p->cgst_percent }}%</small></td>
                                            <td class="text-end">{!! $m($p->igst_amount) !!}<br><small class="text-muted">{{ (float) $p->igst_percent }}%</small></td>
                                            <td class="text-end fw-semibold">{!! $m($p->payable_amount) !!}</td>
                                            <td><small>{{ $p->order_reference }}<br>{{ $p->razorpay_payment_id ?: $p->razorpay_order_id }}</small></td>
                                            <td>@include('subscription.partials.payment_status', ['payment' => $p])</td>
                                            <td><a href="{{ route('payment_management.show', $p->clinic_payment_id) }}" class="btn btn-sm btn-soft-primary">View</a></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="12" class="text-center text-muted">No payments found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $payments->links('pagination::bootstrap-4') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
