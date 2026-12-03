@extends('layouts.app')

@section('title', 'Clinic Subscription - ' . $clinic->name)

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">

                @include('common.alert')

                @if ($errors->any())
                    <div class="alert alert-danger">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <div class="row">
                    <div class="col-12">
                        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                            <h4 class="mb-sm-0">{{ $clinic->name }}</h4>
                            <a href="{{ route('clinic_subscriptions.index') }}" class="btn btn-sm btn-primary">
                                <i class="fas fa-arrow-left fa-sm text-white-50"></i> Back
                            </a>
                        </div>
                    </div>
                </div>

                <div class="row">
                    {{-- Registration details --}}
                    <div class="col-xl-6">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Registration Details</h5>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm table-borderless mb-0">
                                    <tr><th class="ps-0" style="width:40%">Clinic Name</th><td>{{ $clinic->name }}</td></tr>
                                    <tr><th class="ps-0">Owner / Doctor</th><td>{{ $clinic->doctor }}</td></tr>
                                    <tr><th class="ps-0">Mobile</th><td>{{ $clinic->mobile_no }}</td></tr>
                                    <tr><th class="ps-0">Email</th><td>{{ $clinic->email ?: '-' }}</td></tr>
                                    <tr><th class="ps-0">Address</th><td>{{ $clinic->address ?: '-' }}</td></tr>
                                    <tr><th class="ps-0">City / State</th><td>{{ $clinic->city ?: '-' }} / {{ $clinic->state ?: '-' }}</td></tr>
                                    <tr><th class="ps-0">Registered On</th><td>{{ optional($clinic->created_at)->format('d-m-Y h:i A') }}</td></tr>
                                    <tr><th class="ps-0">Source</th><td>{{ $clinic->registration_source === 'self' ? 'Self registration' : 'Added by admin' }}</td></tr>
                                    <tr>
                                        <th class="ps-0">Email Verified</th>
                                        <td>
                                            @if ((int) $clinic->is_verified === 1)
                                                <span class="badge bg-success">Yes</span>
                                                {{ $clinic->email_verified_at ? $clinic->email_verified_at->format('d-m-Y h:i A') : '' }}
                                            @else
                                                <span class="badge bg-secondary">OTP pending</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="ps-0">Clinic Login</th>
                                        <td>
                                            @if ((int) $clinic->iStatus === 1)
                                                <span class="badge bg-success">Active</span>
                                            @else
                                                <span class="badge bg-danger">Inactive</span>
                                            @endif
                                            <small class="text-muted">(change from Manage Clinic)</small>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- Current subscription --}}
                    <div class="col-xl-6">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Current Subscription</h5>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm table-borderless mb-3">
                                    <tr><th class="ps-0" style="width:40%">Status</th><td><span class="badge {{ $summary['badge'] }}">{{ $summary['label'] }}</span></td></tr>
                                    <tr><th class="ps-0">Plan</th><td>{{ optional($summary['current'])->plan_name ?? '-' }}</td></tr>
                                    <tr><th class="ps-0">Start Date</th><td>{{ $summary['current'] ? $summary['current']->start_date->format('d-m-Y') : '-' }}</td></tr>
                                    <tr><th class="ps-0">Access Until</th><td>{{ $summary['access_end'] ? $summary['access_end']->format('d-m-Y') : '-' }}</td></tr>
                                    <tr><th class="ps-0">Remaining Days</th><td>{{ $summary['has_access'] ? $summary['remaining_days'] : 0 }}</td></tr>
                                    @if ($summary['next'])
                                        <tr><th class="ps-0">Next Plan</th><td>{{ $summary['next']->plan_name }} from {{ $summary['next']->start_date->format('d-m-Y') }}</td></tr>
                                    @endif
                                </table>

                                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#activateModal">
                                    <i class="ri-add-line align-middle"></i> Activate Subscription Manually
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Subscription & renewal history --}}
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Subscription &amp; Renewal History</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table align-middle table-nowrap mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Plan</th>
                                        <th>Type</th>
                                        <th>Amount</th>
                                        <th>Start</th>
                                        <th>End</th>
                                        <th>Days</th>
                                        <th>Status</th>
                                        <th>Remarks</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($history as $row)
                                        <tr>
                                            <td>{{ $row->subscription_id }}</td>
                                            <td>{{ $row->plan_name }}</td>
                                            <td>{{ $row->type_label }}</td>
                                            <td>&#8377; {{ number_format($row->amount, 2) }}</td>
                                            <td>{{ $row->start_date ? $row->start_date->format('d-m-Y') : '-' }}</td>
                                            <td>{{ $row->end_date ? $row->end_date->format('d-m-Y') : '-' }}</td>
                                            <td>{{ $row->start_date ? $row->duration_days : '-' }}</td>
                                            <td>@include('subscription.partials.row_status', ['label' => $row->display_status])</td>
                                            <td class="text-wrap" style="max-width:260px;"><small>{{ $row->remarks ?: '-' }}</small></td>
                                            <td>
                                                @if ($row->status === 'active')
                                                    <form method="POST" action="{{ route('clinic_subscriptions.deactivate', $row->subscription_id) }}"
                                                        onsubmit="var r = prompt('Reason for deactivating this period?'); if (r === null) return false; this.remarks.value = r; return true;">
                                                        @csrf
                                                        <input type="hidden" name="remarks" value="">
                                                        <button type="submit" class="btn btn-sm btn-soft-danger">Deactivate</button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="10" class="text-center text-muted">No subscriptions.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Payment history --}}
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Payment History</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table align-middle table-nowrap mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>Plan</th>
                                        <th>Amount</th>
                                        <th>Order ID</th>
                                        <th>Transaction ID</th>
                                        <th>Method</th>
                                        <th>Billing</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($payments as $payment)
                                        <tr>
                                            <td>{{ $payment->created_at->format('d-m-Y h:i A') }}</td>
                                            <td>{{ optional($payment->plan)->name ?? '-' }} {{ $payment->is_renewal ? '(Renewal)' : '' }}</td>
                                            <td>&#8377; {{ number_format($payment->amount, 2) }}</td>
                                            <td><small>{{ $payment->razorpay_order_id }}</small></td>
                                            <td><small>{{ $payment->razorpay_payment_id ?? '-' }}</small></td>
                                            <td>{{ $payment->payment_method ? ucfirst($payment->payment_method) : '-' }}</td>
                                            <td class="text-wrap" style="max-width:240px;">
                                                <small>
                                                    {{ $payment->billing_name }}, {{ $payment->billing_mobile }}<br>
                                                    {{ $payment->billing_email }}
                                                    @if ($payment->gst_number)<br>GST: {{ $payment->gst_number }}@endif
                                                </small>
                                            </td>
                                            <td>
                                                @include('subscription.partials.payment_status', ['payment' => $payment])
                                                @if ($payment->failure_reason)
                                                    <small class="d-block text-muted">{{ $payment->failure_reason }}</small>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="8" class="text-center text-muted">No payments.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Manual activation modal --}}
    <div class="modal fade" id="activateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-light p-3">
                    <h5 class="modal-title">Activate Subscription</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('clinic_subscriptions.activate', $clinic->clinic_id) }}" autocomplete="off">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Plan (optional)</label>
                            <select name="plan_id" id="manual_plan" class="form-select">
                                <option value="">Custom period (no plan)</option>
                                @foreach ($plans as $plan)
                                    <option value="{{ $plan['plan_id'] }}" data-start="{{ $plan['start'] }}"
                                        data-end="{{ $plan['end'] }}" data-price="{{ $plan['price'] }}"
                                        {{ old('plan_id') == $plan['plan_id'] ? 'selected' : '' }}>
                                        {{ $plan['name'] }} (&#8377; {{ number_format($plan['price'], 2) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-3">
                            <div class="col-6">
                                <label class="form-label">Start Date <span class="text-danger">*</span></label>
                                <input type="date" name="start_date" id="manual_start" class="form-control"
                                    value="{{ old('start_date', $suggestedStart->toDateString()) }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label">End Date <span class="text-danger">*</span></label>
                                <input type="date" name="end_date" id="manual_end" class="form-control"
                                    value="{{ old('end_date') }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Amount Received (&#8377;) <span class="text-danger">*</span></label>
                                <input type="number" name="amount" id="manual_amount" step="0.01" min="0" class="form-control"
                                    value="{{ old('amount', 0) }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Total Days</label>
                                <input type="text" id="manual_days" class="form-control" readonly>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Reason / Remarks <span class="text-danger">*</span></label>
                                <input type="text" name="remarks" maxlength="200" class="form-control"
                                    value="{{ old('remarks') }}" placeholder="e.g. Paid by bank transfer, ref 12345" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Activate</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        (function() {
            var plan = document.getElementById('manual_plan');
            var start = document.getElementById('manual_start');
            var end = document.getElementById('manual_end');
            var amount = document.getElementById('manual_amount');
            var days = document.getElementById('manual_days');

            function updateDays() {
                if (start.value && end.value && end.value >= start.value) {
                    var diff = (new Date(end.value + 'T00:00:00Z') - new Date(start.value + 'T00:00:00Z')) / 86400000;
                    days.value = Math.round(diff) + 1;
                } else {
                    days.value = '';
                }
            }

            plan.addEventListener('change', function() {
                var option = plan.options[plan.selectedIndex];
                if (option.value) {
                    start.value = option.dataset.start;
                    end.value = option.dataset.end;
                    amount.value = option.dataset.price;
                }
                updateDays();
            });
            start.addEventListener('change', updateDays);
            end.addEventListener('change', updateDays);
            updateDays();

            @if ($errors->any())
                if (window.bootstrap) {
                    new bootstrap.Modal(document.getElementById('activateModal')).show();
                }
            @endif
        })();
    </script>
@endsection
