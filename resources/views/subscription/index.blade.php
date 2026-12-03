@extends('layouts.app')

@section('title', 'My Subscription')

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">

                @include('common.alert')

                <div class="row">
                    <div class="col-12">
                        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                            <h4 class="mb-sm-0">My Subscription</h4>
                        </div>
                    </div>
                </div>

                {{-- Current subscription --}}
                <div class="card">
                    <div class="card-body">
                        <div class="row align-items-center g-3">
                            <div class="col-md-3">
                                <p class="text-muted mb-1">Current Plan</p>
                                <h5 class="mb-0">{{ optional($summary['current'])->plan_name ?? 'No active plan' }}</h5>
                            </div>
                            <div class="col-md-2">
                                <p class="text-muted mb-1">Status</p>
                                <span class="badge {{ $summary['badge'] }} fs-12">{{ $summary['label'] }}</span>
                            </div>
                            <div class="col-md-2">
                                <p class="text-muted mb-1">Start Date</p>
                                <h6 class="mb-0">{{ $summary['current'] ? $summary['current']->start_date->format('d-m-Y') : '-' }}</h6>
                            </div>
                            <div class="col-md-2">
                                <p class="text-muted mb-1">Expiry Date</p>
                                <h6 class="mb-0">{{ $summary['access_end'] ? $summary['access_end']->format('d-m-Y') : '-' }}</h6>
                            </div>
                            <div class="col-md-3">
                                <p class="text-muted mb-1">Remaining Days</p>
                                <h5 class="mb-0 {{ $summary['has_access'] && $summary['remaining_days'] <= config('subscription.expiring_soon_days') ? 'text-warning' : '' }}">
                                    @if ($summary['has_access'])
                                        {{ $summary['remaining_days'] }} {{ \Illuminate\Support\Str::plural('day', $summary['remaining_days']) }}
                                        @if ($summary['remaining_days'] === 0)
                                            <small class="text-danger">(expires today)</small>
                                        @endif
                                    @else
                                        0
                                    @endif
                                </h5>
                            </div>
                        </div>

                        @if ($summary['next'])
                            <div class="alert alert-info mt-3 mb-0">
                                Your next plan <strong>{{ $summary['next']->plan_name }}</strong> is paid and starts on
                                <strong>{{ $summary['next']->start_date->format('d-m-Y') }}</strong>
                                (valid till {{ $summary['next']->end_date->format('d-m-Y') }}).
                            </div>
                        @endif

                        @if (!$summary['has_access'])
                            <div class="alert alert-danger mt-3 mb-0">
                                Access to the clinic dashboard is locked until a plan is active.
                                @if ($canPay)
                                    Please choose a plan below and complete the payment.
                                @else
                                    Please ask your clinic admin to renew the subscription.
                                @endif
                            </div>
                        @elseif ($summary['status'] === 'expiring_soon')
                            <div class="alert alert-warning mt-3 mb-0">
                                Your subscription is expiring soon. Renew now - the new plan starts the day after your
                                current plan ends, so you will not lose any remaining days.
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Registered with a paid plan but never had a trial: the trial can still be chosen once --}}
                @if ($canStartTrial && !$summary['has_access'])
                    <div class="card border border-warning">
                        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                            <div>
                                <h6 class="mb-1">Not ready to pay yet?</h6>
                                <p class="text-muted mb-0">Start your free {{ $trialDays }}-day trial now and choose a paid plan later.</p>
                            </div>
                            <form method="POST" action="{{ route('subscription.start_trial') }}">@csrf
                                <button class="btn btn-warning">Start {{ $trialDays }}-day free trial</button>
                            </form>
                        </div>
                    </div>
                @endif

                {{-- Plans and payment --}}
                @if ($canPay)
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">{{ $isRenewal || $summary['has_access'] ? 'Renew Plan' : 'Choose a Plan' }}</h5>
                        </div>
                        <div class="card-body">
                            @if (!$razorpayReady)
                                <div class="alert alert-warning">Online payment is not configured yet. Please contact support.</div>
                            @endif

                            @if ($plans->isEmpty())
                                <p class="text-muted mb-0">No plans are available at the moment. Please contact support.</p>
                            @else
                                <form id="payment-form" autocomplete="off">
                                    <div class="row g-3 mb-4">
                                        @foreach ($plans as $plan)
                                            <div class="col-md-6 col-xl-4">
                                                <label class="card border h-100 mb-0 plan-option" style="cursor:pointer;">
                                                    <div class="card-body">
                                                        <div class="form-check mb-2">
                                                            <input class="form-check-input" type="radio" name="plan_id"
                                                                value="{{ $plan->plan_id }}" @checked($plan->plan_id === $preselectedPlanId)>
                                                            <span class="form-check-label fw-semibold fs-15">{{ $plan->name }}</span>
                                                            @if ($summary['current'] && $summary['current']->plan_id == $plan->plan_id)
                                                                <span class="badge bg-primary ms-1">Current</span>
                                                            @endif
                                                        </div>
                                                        <h4 class="mb-2">&#8377; {{ number_format($plan->price, 2) }}
                                                            @if ($gstSettings['enabled'])<small class="text-muted fs-12">+ GST</small>@endif</h4>
                                                        @if ($plan->description)
                                                            <p class="text-muted mb-2">{{ $plan->description }}</p>
                                                        @endif
                                                        <div class="small">
                                                            <div class="d-flex justify-content-between py-1">
                                                                <span class="text-muted">Plan period</span>
                                                                <span>{{ $plan->start_date->format('d-m-Y') }} to {{ $plan->end_date->format('d-m-Y') }}</span>
                                                            </div>
                                                            <div class="d-flex justify-content-between py-1">
                                                                <span class="text-muted">Plan duration</span>
                                                                <span>{{ $plan->duration_days }} days</span>
                                                            </div>
                                                            <div class="d-flex justify-content-between pt-2 mt-1 border-top">
                                                                <span class="text-muted">You will get</span>
                                                                <span class="fw-semibold text-end">
                                                                    {{ $plan->period['start']->format('d-m-Y') }} to {{ $plan->period['end']->format('d-m-Y') }}
                                                                    <br>{{ $plan->period['days'] }} days
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>

                                    <h6 class="mb-3">Billing Details</h6>
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label">Name <span class="text-danger">*</span></label>
                                            <input type="text" name="billing_name" class="form-control" maxlength="100"
                                                value="{{ $clinic->doctor ?: $clinic->name }}" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Email <span class="text-danger">*</span></label>
                                            <input type="email" name="billing_email" class="form-control" maxlength="150"
                                                value="{{ $clinic->email }}" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Mobile <span class="text-danger">*</span></label>
                                            <input type="text" name="billing_mobile" class="form-control" maxlength="10"
                                                oninput="this.value = this.value.replace(/\D/g, '')"
                                                value="{{ $clinic->mobile_no }}" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Clinic Name <span class="text-danger">*</span></label>
                                            <input type="text" name="billing_clinic_name" class="form-control" maxlength="150"
                                                value="{{ $clinic->name }}" required>
                                        </div>
                                        <div class="col-md-8">
                                            <label class="form-label">Address <span class="text-danger">*</span></label>
                                            <input type="text" name="billing_address" class="form-control" maxlength="255"
                                                value="{{ $clinic->address }}" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">City</label>
                                            <input type="text" name="billing_city" class="form-control" maxlength="100"
                                                value="{{ $clinic->city }}">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">State @if ($gstSettings['enabled'])<span class="text-danger">*</span>@endif</label>
                                            @php($clinicState = \App\Services\IndianStates::nameFor(\App\Services\IndianStates::codeFor($clinic->state)) ?: $clinic->state)
                                            <select name="billing_state" class="form-select" {{ $gstSettings['enabled'] ? 'required' : '' }}>
                                                <option value="">Select state</option>
                                                @foreach ($states as $state)
                                                    <option value="{{ $state }}" @selected($clinicState === $state)>{{ $state }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Pincode</label>
                                            <input type="text" name="billing_pincode" class="form-control" maxlength="6"
                                                oninput="this.value = this.value.replace(/\D/g, '')">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">GST Number (optional)</label>
                                            <input type="text" name="gst_number" class="form-control text-uppercase" maxlength="15">
                                        </div>
                                    </div>

                                    {{-- Amount to pay. Calculated on the server again when the order is created. --}}
                                    <div class="row justify-content-end mt-4">
                                        <div class="col-md-6 col-xl-5">
                                            <table class="table table-sm mb-0 border" id="tax-preview">
                                                <tr><td>Plan amount</td><td class="text-end" data-k="plan_amount">-</td></tr>
                                                <tr data-row="intra"><td>SGST (<span data-k="sgst_percent"></span>%)</td><td class="text-end" data-k="sgst_amount">-</td></tr>
                                                <tr data-row="intra"><td>CGST (<span data-k="cgst_percent"></span>%)</td><td class="text-end" data-k="cgst_amount">-</td></tr>
                                                <tr data-row="inter"><td>IGST (<span data-k="igst_percent"></span>%)</td><td class="text-end" data-k="igst_amount">-</td></tr>
                                                <tr class="table-light"><th>Total payable</th><th class="text-end" data-k="total_amount">-</th></tr>
                                            </table>
                                            <small class="text-muted" id="tax-note"></small>
                                        </div>
                                    </div>

                                    <div id="payment-errors" class="alert alert-danger mt-3 d-none"></div>

                                    <div class="mt-4 text-end">
                                        <button type="submit" id="pay-btn" class="btn btn-primary"
                                            {{ $razorpayReady ? '' : 'disabled' }}>
                                            <i class="ri-secure-payment-line align-middle me-1"></i> Proceed to Pay
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- Subscription history --}}
                <div class="card">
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
                                        <th>Start Date</th>
                                        <th>End Date</th>
                                        <th>Days</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($history as $row)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $row->plan_name }}</td>
                                            <td>{{ $row->type_label }}</td>
                                            <td>&#8377; {{ number_format($row->amount, 2) }}</td>
                                            <td>{{ $row->start_date ? $row->start_date->format('d-m-Y') : '-' }}</td>
                                            <td>{{ $row->end_date ? $row->end_date->format('d-m-Y') : '-' }}</td>
                                            <td>{{ $row->start_date ? $row->duration_days : '-' }}</td>
                                            <td>@include('subscription.partials.row_status', ['label' => $row->display_status])</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center text-muted">No subscriptions yet.</td>
                                        </tr>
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
                                        <th>Reference / Order ID</th>
                                        <th>Transaction ID</th>
                                        <th>Method</th>
                                        <th>Status</th>
                                        <th>Invoice</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($payments as $payment)
                                        <tr>
                                            <td>{{ $payment->created_at->format('d-m-Y h:i A') }}</td>
                                            <td>{{ optional($payment->plan)->name ?? '-' }} {{ $payment->is_renewal ? '(Renewal)' : '' }}</td>
                                            <td>&#8377; {{ number_format((float) $payment->payable_amount, 2) }}
                                                @if ((float) $payment->total_gst > 0)<br><small class="text-muted">incl. GST &#8377; {{ number_format((float) $payment->total_gst, 2) }}</small>@endif</td>
                                            <td><small>{{ $payment->order_reference }}<br>{{ $payment->razorpay_order_id }}</small></td>
                                            <td><small>{{ $payment->razorpay_payment_id ?? '-' }}</small></td>
                                            <td>{{ $payment->payment_method ? ucfirst($payment->payment_method) : '-' }}</td>
                                            <td>@include('subscription.partials.payment_status', ['payment' => $payment])</td>
                                            <td>
                                                @if ($payment->invoice)
                                                    <a href="{{ route('subscription.invoice', $payment->invoice->invoice_id) }}">{{ $payment->invoice->invoice_number }}</a>
                                                    <a href="{{ route('subscription.invoice.download', $payment->invoice->invoice_id) }}" title="Download PDF"><i class="ri-download-2-line"></i></a>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center text-muted">No payments yet.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection

@section('scripts')
    @if ($canPay && $plans->isNotEmpty() && $razorpayReady)
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
        <script>
            (function() {
                var form = document.getElementById('payment-form');
                var payBtn = document.getElementById('pay-btn');
                var errorBox = document.getElementById('payment-errors');
                var csrf = '{{ csrf_token() }}';

                // Live GST preview (server-side calculation; the order uses the same calculator)
                var preview = document.getElementById('tax-preview'), taxNote = document.getElementById('tax-note');
                function inr(v) { return '₹ ' + Number(v).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
                var previewTimer;
                function refreshTax() {
                    clearTimeout(previewTimer);
                    previewTimer = setTimeout(function () {
                        var d = Object.fromEntries(new FormData(form).entries());
                        post('{{ route('subscription.tax_preview') }}', { plan_id: d.plan_id, billing_state: d.billing_state, gst_number: d.gst_number }).then(function (t) {
                            if (!t.success) return;
                            preview.querySelectorAll('[data-k]').forEach(function (el) {
                                var k = el.dataset.k, v = t[k];
                                el.textContent = /percent/.test(k) ? parseFloat(v) : inr(v);
                            });
                            preview.querySelectorAll('[data-row="intra"]').forEach(function (r) { r.style.display = t.tax_type === 'intra' ? '' : 'none'; });
                            preview.querySelectorAll('[data-row="inter"]').forEach(function (r) { r.style.display = t.tax_type === 'inter' ? '' : 'none'; });
                            taxNote.textContent = t.tax_type === 'none' ? '' : 'Place of supply: ' + (t.place_of_supply || '-') + (t.tax_type === 'inter' ? ' (IGST, outside {{ $gstSettings['company_state'] }})' : ' (CGST + SGST)');
                            payBtn.dataset.amount = t.total_amount;
                            if (!payBtn.disabled) setBusy(false);
                        });
                    }, 200);
                }
                form.addEventListener('change', refreshTax);

                function post(url, data) {
                    return fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify(data)
                    }).then(function(response) {
                        return response.json().then(function(json) {
                            json._status = response.status;
                            return json;
                        });
                    });
                }

                function showError(json) {
                    var messages = [];
                    if (json && json.errors) {
                        Object.keys(json.errors).forEach(function(key) {
                            messages = messages.concat(json.errors[key]);
                        });
                    } else {
                        messages.push((json && json.message) || 'Something went wrong. Please try again.');
                    }
                    errorBox.innerHTML = messages.map(function(m) {
                        var div = document.createElement('div');
                        div.textContent = m;
                        return div.outerHTML;
                    }).join('');
                    errorBox.classList.remove('d-none');
                }

                function setBusy(busy, text) {
                    payBtn.disabled = busy;
                    payBtn.innerHTML = busy ? text : '<i class="ri-secure-payment-line align-middle me-1"></i> Proceed to Pay'
                        + (payBtn.dataset.amount ? ' ' + inr(payBtn.dataset.amount) : '');
                }
                refreshTax();

                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    errorBox.classList.add('d-none');
                    setBusy(true, 'Please wait...');

                    var data = Object.fromEntries(new FormData(form).entries());

                    post('{{ route('subscription.order') }}', data).then(function(order) {
                        if (!order.success) {
                            showError(order);
                            setBusy(false);
                            return;
                        }

                        var rzp = new Razorpay({
                            key: order.key,
                            amount: order.amount,
                            currency: order.currency,
                            name: order.name,
                            description: order.description,
                            order_id: order.order_id,
                            prefill: order.prefill,
                            theme: { color: '#203D69' },
                            // The browser only forwards these values; the server verifies them.
                            handler: function(result) {
                                setBusy(true, 'Verifying payment...');
                                post('{{ route('subscription.verify') }}', result).then(function(json) {
                                    if (json.success) {
                                        window.location.href = json.redirect;
                                    } else {
                                        showError(json);
                                        setBusy(false);
                                    }
                                }).catch(function() {
                                    showError({ message: 'Could not confirm the payment. If money was debited, please refresh this page in a minute.' });
                                    setBusy(false);
                                });
                            },
                            modal: {
                                ondismiss: function() { setBusy(false); }
                            }
                        });

                        rzp.on('payment.failed', function(response) {
                            post('{{ route('subscription.failed') }}', {
                                razorpay_order_id: order.order_id,
                                razorpay_payment_id: response.error && response.error.metadata ? response.error.metadata.payment_id : null,
                                reason: response.error ? response.error.description : null
                            });
                            showError({ message: 'Payment failed: ' + (response.error ? response.error.description : 'unknown error') + '. You can try again.' });
                        });

                        rzp.open();
                    }).catch(function() {
                        showError({ message: 'Could not start the payment. Please check your internet connection.' });
                        setBusy(false);
                    });
                });
            })();
        </script>
    @endif
@endsection
