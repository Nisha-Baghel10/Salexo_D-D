@extends('layouts.app')

@section('title', 'Clinic Subscriptions')

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">

                @include('common.alert')

                {{-- Status counters (click to filter) --}}
                <div class="row g-3 mb-3">
                    @foreach ($statusLabels as $key => $label)
                        <div class="col">
                            <a href="{{ route('clinic_subscriptions.index', ['status' => $key]) }}" class="card mb-0 h-100 {{ request('status') === $key ? 'border-primary' : '' }}">
                                <div class="card-body py-3">
                                    <p class="text-muted mb-1 text-truncate">{{ $label }}</p>
                                    <h4 class="mb-0">{{ $counts[$key] }}</h4>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>

                <div class="card">
                    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Clinic Subscriptions</h5>
                        <form method="GET" class="d-flex gap-2">
                            <select name="status" class="form-select form-select-sm" style="width:auto;">
                                <option value="">All statuses</option>
                                @foreach ($statusLabels as $key => $label)
                                    <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm"
                                placeholder="Clinic, doctor, mobile, email">
                            <button class="btn btn-sm btn-primary" type="submit">Filter</button>
                            @if (request()->hasAny(['status', 'search']))
                                <a href="{{ route('clinic_subscriptions.index') }}" class="btn btn-sm btn-light">Reset</a>
                            @endif
                        </form>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table nowrap align-middle" style="width:100%">
                                <thead>
                                    <tr>
                                        <th>Sr no.</th>
                                        <th>Clinic</th>
                                        <th>Doctor</th>
                                        <th>Mobile</th>
                                        <th>Registered</th>
                                        <th>Current Plan</th>
                                        <th>Start Date</th>
                                        <th>End Date</th>
                                        <th>Days Left</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($clinics as $clinic)
                                        @php($s = $clinic->summary)
                                        <tr>
                                            <td>{{ $clinics->firstItem() + $loop->index }}</td>
                                            <td>
                                                {{ $clinic->name }}
                                                @if ((int) $clinic->is_verified === 0)
                                                    <span class="badge bg-secondary ms-1">OTP pending</span>
                                                @endif
                                                @if ((int) $clinic->iStatus === 0)
                                                    <span class="badge bg-dark ms-1">Clinic inactive</span>
                                                @endif
                                            </td>
                                            <td>{{ $clinic->doctor }}</td>
                                            <td>{{ $clinic->mobile_no }}</td>
                                            <td>
                                                {{ optional($clinic->created_at)->format('d-m-Y') }}
                                                <small class="text-muted d-block">{{ $clinic->registration_source === 'self' ? 'Self registered' : 'Added by admin' }}</small>
                                            </td>
                                            <td>{{ optional($s['current'])->plan_name ?? '-' }}</td>
                                            <td>{{ $s['current'] ? $s['current']->start_date->format('d-m-Y') : '-' }}</td>
                                            <td>{{ $s['access_end'] ? $s['access_end']->format('d-m-Y') : '-' }}</td>
                                            <td>{{ $s['has_access'] ? $s['remaining_days'] : 0 }}</td>
                                            <td><span class="badge {{ $s['badge'] }}">{{ $s['label'] }}</span></td>
                                            <td>
                                                <a href="{{ route('clinic_subscriptions.show', $clinic->clinic_id) }}" class="btn btn-sm btn-soft-primary">View</a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="11" class="text-center text-muted">No clinics found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-center mt-3">
                            {{ $clinics->links('pagination::bootstrap-4') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
