@extends('layouts.app')

@section('title', 'Settings')

@php
    $v = fn ($k) => old($k, $values[$k] ?? '');
    $tabs = ['company' => 'Company & Invoice', 'gst' => 'GST', 'numbering' => 'Invoice Numbering', 'subscription' => 'Subscription & Trial', 'demo' => 'Request a Demo'];
    $field = function ($name, $label, $type = 'text', $attrs = '', $help = null, $col = 'col-md-6') use ($v, $errors) {
        $err = $errors->first($name);
        return '<div class="' . $col . '"><label class="form-label" for="s-' . $name . '">' . e($label) . '</label>'
            . '<input type="' . $type . '" id="s-' . $name . '" name="' . $name . '" value="' . e($v($name)) . '" class="form-control' . ($err ? ' is-invalid' : '') . '" ' . $attrs . '>'
            . ($err ? '<div class="invalid-feedback">' . e($err) . '</div>' : '')
            . ($help ? '<small class="text-muted">' . $help . '</small>' : '') . '</div>';
    };
@endphp

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                @include('common.alert')
                @include('admin.partials.page_header', ['title' => 'Settings'])
                @if ($errors->any())<div class="alert alert-danger">Please correct the highlighted fields. {{ $errors->first() }}</div>@endif

                <form method="POST" action="{{ route('settings.update') }}" autocomplete="off">
                    @csrf
                    <input type="hidden" name="tab" id="settings-tab" value="{{ $tab }}">
                    <div class="card">
                        <div class="card-header">
                            <ul class="nav nav-tabs-custom card-header-tabs border-bottom-0" role="tablist">
                                @foreach ($tabs as $key => $label)
                                    <li class="nav-item"><a class="nav-link {{ $tab === $key ? 'active' : '' }}" data-bs-toggle="tab" href="#tab-{{ $key }}" data-tab="{{ $key }}" role="tab">{{ $label }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="tab-content">
                                <div class="tab-pane {{ $tab === 'company' ? 'active' : '' }}" id="tab-company" role="tabpanel">
                                    <p class="text-muted">Shown on invoices, emails and the website footer. Invoices keep a copy of these details as they were on the invoice date.</p>
                                    <div class="row g-3">
                                        {!! $field('company_name', 'Brand / company name *', 'text', 'maxlength="150" required') !!}
                                        {!! $field('company_legal_name', 'Legal name (on invoice)', 'text', 'maxlength="150"') !!}
                                        {!! $field('company_gstin', 'Company GSTIN', 'text', 'maxlength="15" style="text-transform:uppercase"', 'First 2 digits = state code, e.g. 24 for Gujarat.', 'col-md-4') !!}
                                        {!! $field('company_pan', 'PAN', 'text', 'maxlength="10" style="text-transform:uppercase"', null, 'col-md-4') !!}
                                        {!! $field('company_website', 'Website', 'url', 'maxlength="150" placeholder="https://"', null, 'col-md-4') !!}
                                        {!! $field('company_address', 'Address', 'text', 'maxlength="255"', null, 'col-12') !!}
                                        {!! $field('company_city', 'City', 'text', 'maxlength="100"', null, 'col-md-4') !!}
                                        <div class="col-md-4">
                                            <label class="form-label">State * <small class="text-muted">(decides CGST+SGST vs IGST)</small></label>
                                            <select name="company_state" class="form-select @error('company_state') is-invalid @enderror">
                                                @foreach ($states as $state)<option value="{{ $state }}" @selected($v('company_state') === $state)>{{ $state }}</option>@endforeach
                                            </select>
                                        </div>
                                        {!! $field('company_pincode', 'Pincode', 'text', 'maxlength="6" inputmode="numeric"', null, 'col-md-4') !!}
                                        {!! $field('company_email', 'Contact email *', 'email', 'maxlength="150" required', null, 'col-md-4') !!}
                                        {!! $field('company_phone', 'Contact phone', 'text', 'maxlength="30"', null, 'col-md-4') !!}
                                        {!! $field('support_hours', 'Support hours (website footer)', 'text', 'maxlength="100"', null, 'col-md-4') !!}
                                        <div class="col-12">
                                            <label class="form-label">Invoice footer note</label>
                                            <textarea name="invoice_terms" rows="2" maxlength="500" class="form-control">{{ $v('invoice_terms') }}</textarea>
                                        </div>
                                        {!! $field('invoice_sac_code', 'SAC code (printed on invoice)', 'text', 'maxlength="20"', 'Confirm the correct SAC for your service with your tax advisor.', 'col-md-4') !!}
                                    </div>
                                </div>

                                <div class="tab-pane {{ $tab === 'gst' ? 'active' : '' }}" id="tab-gst" role="tabpanel">
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label">Charge GST</label>
                                            <select name="gst_enabled" class="form-select">
                                                <option value="1" @selected($v('gst_enabled') === '1')>Yes, add GST to plan prices</option>
                                                <option value="0" @selected($v('gst_enabled') === '0')>No GST</option>
                                            </select>
                                        </div>
                                        <div class="col-md-8">
                                            <label class="form-label">Tax rule</label>
                                            <select name="gst_mode" class="form-select">
                                                <option value="auto" @selected($v('gst_mode') === 'auto')>By customer location: same state as company → CGST + SGST, other state → IGST</option>
                                                <option value="intra" @selected($v('gst_mode') === 'intra')>Always CGST + SGST</option>
                                            </select>
                                            <small class="text-muted">The customer's state is taken from their GSTIN (if entered) or the billing state on the payment page.</small>
                                        </div>
                                        {!! $field('sgst_percent', 'SGST %', 'number', 'step="0.01" min="0" max="50"', null, 'col-md-4') !!}
                                        {!! $field('cgst_percent', 'CGST %', 'number', 'step="0.01" min="0" max="50"', null, 'col-md-4') !!}
                                        {!! $field('igst_percent', 'IGST % (other states)', 'number', 'step="0.01" min="0" max="100"', null, 'col-md-4') !!}
                                        <div class="col-12">
                                            <div class="alert alert-light border mb-0" id="gst-example"></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="tab-pane {{ $tab === 'numbering' ? 'active' : '' }}" id="tab-numbering" role="tabpanel">
                                    <div class="row g-3">
                                        {!! $field('invoice_prefix', 'Invoice prefix *', 'text', 'maxlength="40" required', 'e.g. App-Dent-2627 for financial year 2026-27.', 'col-md-4') !!}
                                        {!! $field('invoice_start_sequence', 'Starting number', 'number', 'min="1"', 'Used when a prefix is used for the first time. Can only move a series forward.', 'col-md-4') !!}
                                        {!! $field('invoice_number_padding', 'Digits', 'number', 'min="1" max="8"', '2 → 01, 02 … 99, 100', 'col-md-4') !!}
                                        <div class="col-12">
                                            <div class="alert alert-info mb-0">
                                                Next invoice number: <strong>{{ $nextInvoiceNumber }}</strong>.<br>
                                                Each prefix has its own counter. Changing the prefix (e.g. to <em>App-Dent-2728</em>) starts a new series from 01;
                                                invoices already issued never change. Numbers are created only after a payment is verified, inside a locked
                                                database transaction, so two payments can never get the same number.
                                            </div>
                                        </div>
                                        {!! $field('order_reference_prefix', 'Payment order reference prefix *', 'text', 'maxlength="25" required', 'Internal reference sent to Razorpay as the receipt, e.g. SALEXO-DENT-1. The Razorpay order ID is stored separately.', 'col-md-6') !!}
                                    </div>
                                </div>

                                <div class="tab-pane {{ $tab === 'subscription' ? 'active' : '' }}" id="tab-subscription" role="tabpanel">
                                    <div class="row g-3">
                                        {!! $field('trial_days', 'Free trial (days) *', 'number', 'min="1" max="365" required', 'Applies to new registrations. Shown on the website automatically.', 'col-md-4') !!}
                                        {!! $field('expiring_soon_days', '"Expiring soon" warning (days before expiry)', 'number', 'min="0" max="60"', null, 'col-md-4') !!}
                                        <div class="col-md-4">
                                            <label class="form-label">Paid plans on the registration form</label>
                                            <select name="allow_paid_plan_at_registration" class="form-select">
                                                <option value="1" @selected($v('allow_paid_plan_at_registration') === '1')>Show (clinic pays after verifying email)</option>
                                                <option value="0" @selected($v('allow_paid_plan_at_registration') === '0')>Hide (registration = free trial only)</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="tab-pane {{ $tab === 'demo' ? 'active' : '' }}" id="tab-demo" role="tabpanel">
                                    <div class="row g-3">
                                        {!! $field('demo_contact_within', 'We contact visitors within', 'text', 'maxlength="50"', 'Shown after a visitor verifies the request, e.g. "24 hours".', 'col-md-6') !!}
                                        {!! $field('demo_notify_email', 'Send new demo requests to', 'email', 'maxlength="150"', 'Leave empty to use the company contact email.', 'col-md-6') !!}
                                        <div class="col-12"><a href="{{ route('demo_requests.fields.index') }}">Manage the demo form fields →</a></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer text-end"><button class="btn btn-primary">Save Settings</button></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        (function () {
            document.querySelectorAll('[data-tab]').forEach(function (a) {
                a.addEventListener('click', function () { document.getElementById('settings-tab').value = a.dataset.tab; });
            });
            var ex = document.getElementById('gst-example');
            function money(p) { return (p / 100).toLocaleString('en-IN', { minimumFractionDigits: 2 }); }
            function pct(id) { return Math.round(parseFloat(document.getElementById(id).value || 0) * 100); }
            function update() {
                var base = 1000000, s = Math.round(base * pct('s-sgst_percent') / 10000), c = Math.round(base * pct('s-cgst_percent') / 10000), i = Math.round(base * pct('s-igst_percent') / 10000);
                ex.innerHTML = 'Example on a ₹10,000 plan: same state → SGST ₹' + money(s) + ' + CGST ₹' + money(c) + ' = <b>₹' + money(base + s + c) + '</b>'
                    + ' · other state → IGST ₹' + money(i) + ' = <b>₹' + money(base + i) + '</b>';
            }
            ['s-sgst_percent', 's-cgst_percent', 's-igst_percent'].forEach(function (id) { document.getElementById(id).addEventListener('input', update); });
            update();
        })();
    </script>
@endsection
