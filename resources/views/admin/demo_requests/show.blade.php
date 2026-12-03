@extends('layouts.app')

@section('title', 'Demo Request DEMO-' . $demo->demo_request_id)

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                @include('common.alert')
                @include('admin.partials.page_header', ['title' => 'Demo Request DEMO-' . $demo->demo_request_id, 'back' => route('demo_requests.index')])
                <div class="row">
                    <div class="col-lg-7">
                        <div class="card">
                            <div class="card-header"><h6 class="card-title mb-0">Visitor details</h6></div>
                            <div class="card-body">
                                <table class="table table-sm mb-0">
                                    <tr><th style="width:35%">Name</th><td>{{ $demo->name }}</td></tr>
                                    <tr><th>Email</th><td><a href="mailto:{{ $demo->email }}">{{ $demo->email }}</a></td></tr>
                                    <tr><th>Mobile</th><td><a href="tel:+91{{ $demo->mobile }}">+91 {{ $demo->mobile }}</a></td></tr>
                                    <tr><th>Clinic name</th><td>{{ $demo->clinic_name ?: '-' }}</td></tr>
                                    <tr><th>Message</th><td style="white-space:pre-line">{{ $demo->message ?: '-' }}</td></tr>
                                    @foreach ((array) $demo->extra_fields as $field)
                                        <tr><th>{{ $field['label'] ?? '' }}</th><td>{{ $field['value'] ?? '' }}</td></tr>
                                    @endforeach
                                    <tr><th>Email verification</th><td>
                                        @if ($demo->is_email_verified)
                                            <span class="badge bg-success">Verified by OTP</span> {{ optional($demo->email_verified_at)->format('d-m-Y h:i:s A') }}
                                        @else
                                            <span class="badge bg-light text-dark">Not verified</span> ({{ $demo->otp_send_count }} code(s) sent, {{ $demo->otp_attempts }} wrong attempt(s))
                                        @endif
                                    </td></tr>
                                    <tr><th>Requested on</th><td>{{ $demo->created_at->format('d-m-Y h:i:s A') }}</td></tr>
                                    <tr><th>Submitted on</th><td>{{ optional($demo->submitted_at)->format('d-m-Y h:i:s A') ?: '-' }}</td></tr>
                                    <tr><th>Page</th><td>{{ $demo->source_page ?: '-' }}</td></tr>
                                    <tr><th>IP address</th><td>{{ $demo->ip_address }}</td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="card">
                            <div class="card-header"><h6 class="card-title mb-0">Status</h6></div>
                            <div class="card-body">
                                <p>Current: <span class="badge {{ $demo->status_badge }}">{{ $demo->status_label }}</span>
                                    @if ($demo->status_updated_at)<br><small class="text-muted">Updated {{ $demo->status_updated_at->format('d-m-Y h:i A') }} by {{ optional($demo->statusUpdater)->name ?? 'admin' }}</small>@endif</p>
                                @if ($demo->is_email_verified)
                                    <form method="POST" action="{{ route('demo_requests.status', $demo->demo_request_id) }}">
                                        @csrf
                                        <div class="mb-3">
                                            <label class="form-label">New status</label>
                                            <select name="status" id="demo-status" class="form-select">
                                                @foreach (\App\Models\DemoRequest::STATUSES as $key => $label)
                                                    <option value="{{ $key }}" @selected(old('status', $demo->status) === $key)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="mb-3" id="demo-when">
                                            <label class="form-label">Demo date &amp; time</label>
                                            <input type="datetime-local" name="demo_scheduled_at" class="form-control @error('demo_scheduled_at') is-invalid @enderror" value="{{ old('demo_scheduled_at', optional($demo->demo_scheduled_at)->format('Y-m-d\TH:i')) }}">
                                            @error('demo_scheduled_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Remarks</label>
                                            <textarea name="admin_remarks" rows="4" maxlength="2000" class="form-control">{{ old('admin_remarks', $demo->admin_remarks) }}</textarea>
                                        </div>
                                        <button class="btn btn-primary w-100">Update Status</button>
                                    </form>
                                @else
                                    <div class="alert alert-warning mb-0">The visitor did not complete the email OTP, so this is not a submitted request.</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        (function () {
            var s = document.getElementById('demo-status'), w = document.getElementById('demo-when');
            if (!s) return;
            function sync() { w.style.display = s.value === 'demo_scheduled' ? '' : 'none'; }
            s.addEventListener('change', sync); sync();
        })();
    </script>
@endsection
