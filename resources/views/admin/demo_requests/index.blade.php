@extends('layouts.app')

@section('title', 'Demo Requests')

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                @include('common.alert')
                @include('admin.partials.page_header', ['title' => 'Request a Demo', 'actions' => [
                    ['url' => route('demo_requests.fields.index'), 'label' => 'Form Fields', 'class' => 'btn-soft-primary', 'icon' => 'ri-list-settings-line'],
                ]])

                <div class="row g-3 mb-3">
                    @foreach (\App\Models\DemoRequest::STATUSES as $key => $label)
                        <div class="col-6 col-md">
                            <a href="{{ route('demo_requests.index', ['status' => $key]) }}" class="card card-animate mb-0 text-decoration-none {{ request('status') === $key ? 'border border-primary' : '' }}">
                                <div class="card-body py-3">
                                    <p class="text-muted mb-1 small text-uppercase">{{ $label }}</p>
                                    <h4 class="mb-0">{{ $counts[$key] ?? 0 }}</h4>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>

                <div class="card">
                    <div class="card-body">
                        <form class="row g-2 mb-3" method="GET">
                            <div class="col-md-3"><input type="text" name="search" class="form-control" placeholder="Name, email, mobile, clinic" value="{{ request('search') }}"></div>
                            <div class="col-md-2">
                                <select name="status" class="form-select">
                                    <option value="">All statuses</option>
                                    @foreach (\App\Models\DemoRequest::STATUSES as $key => $label)
                                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select name="verified" class="form-select">
                                    <option value="1" @selected($verified === '1')>Email verified</option>
                                    <option value="0" @selected($verified === '0')>Not verified ({{ $unverified }})</option>
                                    <option value="all" @selected($verified === 'all')>All</option>
                                </select>
                            </div>
                            <div class="col-md-2"><input type="date" name="from" class="form-control" value="{{ request('from') }}" title="From date"></div>
                            <div class="col-md-2"><input type="date" name="to" class="form-control" value="{{ request('to') }}" title="To date"></div>
                            <div class="col-md-1 d-flex gap-1"><button class="btn btn-primary">Go</button><a href="{{ route('demo_requests.index') }}" class="btn btn-light" title="Reset">↺</a></div>
                        </form>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead class="table-light"><tr><th>#</th><th>Requested on</th><th>Visitor</th><th>Clinic</th><th>Email verification</th><th>Status</th><th></th></tr></thead>
                                <tbody>
                                    @forelse ($requests as $r)
                                        <tr>
                                            <td>DEMO-{{ $r->demo_request_id }}</td>
                                            <td>{{ $r->created_at->format('d-m-Y') }}<br><small class="text-muted">{{ $r->created_at->format('h:i A') }}</small></td>
                                            <td><strong>{{ $r->name }}</strong><br><small>{{ $r->email }} · +91 {{ $r->mobile }}</small></td>
                                            <td>{{ $r->clinic_name ?: '-' }}</td>
                                            <td>
                                                @if ($r->is_email_verified)
                                                    <span class="badge bg-success">Verified</span><br><small class="text-muted">{{ optional($r->email_verified_at)->format('d-m-Y h:i A') }}</small>
                                                @else
                                                    <span class="badge bg-light text-dark">Not verified</span>
                                                @endif
                                            </td>
                                            <td><span class="badge {{ $r->status_badge }}">{{ $r->status_label }}</span>
                                                @if ($r->status === 'demo_scheduled' && $r->demo_scheduled_at)<br><small>{{ $r->demo_scheduled_at->format('d-m-Y h:i A') }}</small>@endif</td>
                                            <td><a href="{{ route('demo_requests.show', $r->demo_request_id) }}" class="btn btn-sm btn-soft-primary">View</a></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7" class="text-center text-muted">No demo requests found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $requests->links('pagination::bootstrap-4') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
