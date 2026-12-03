@extends('layouts.app')

@section('title', 'Subscription Plans')

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">

                @include('common.alert')

                <div class="row">
                    <div class="col-lg-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Subscription Plans</h5>
                                <a href="{{ route('plans.create') }}" class="btn btn-sm btn-primary">
                                    <i data-feather="plus"></i> Add New Plan
                                </a>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table nowrap align-middle" style="width:100%">
                                        <thead>
                                            <tr>
                                                <th>Sr no.</th>
                                                <th>Plan Name</th>
                                                <th>Price</th>
                                                <th>Start Date</th>
                                                <th>End Date</th>
                                                <th>Total Days</th>
                                                <th>Subscriptions</th>
                                                <th>Website</th>
                                                <th>Status</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($plans as $plan)
                                                <tr>
                                                    <td>{{ $plans->firstItem() + $loop->index }}</td>
                                                    <td>
                                                        {{ $plan->name }}
                                                        @if ($plan->end_date->lt(today()))
                                                            <span class="badge bg-secondary ms-1">Period over</span>
                                                        @endif
                                                    </td>
                                                    <td>&#8377; {{ number_format($plan->price, 2) }}</td>
                                                    <td>{{ $plan->start_date->format('d-m-Y') }}</td>
                                                    <td>{{ $plan->end_date->format('d-m-Y') }}</td>
                                                    <td>{{ $plan->duration_days }} days</td>
                                                    <td>{{ $plan->active_subscriptions_count }}</td>
                                                    <td>
                                                        {!! $plan->show_on_website ? '<span class="badge bg-soft-info text-info">Shown</span>' : '<span class="badge bg-light text-muted">Hidden</span>' !!}
                                                        @if ($plan->is_featured)<span class="badge bg-warning">Best value</span>@endif
                                                    </td>
                                                    <td>
                                                        @if ($plan->iStatus)
                                                            <span class="badge bg-success">Active</span>
                                                        @else
                                                            <span class="badge bg-danger">Inactive</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div class="d-flex gap-1">
                                                            <a href="{{ route('plans.edit', $plan) }}" class="btn btn-sm btn-soft-primary">Edit</a>
                                                            <form method="POST" action="{{ route('plans.status', $plan) }}"
                                                                onsubmit="return confirm('{{ $plan->iStatus ? 'Deactivate' : 'Activate' }} this plan?');">
                                                                @csrf
                                                                <button type="submit" class="btn btn-sm {{ $plan->iStatus ? 'btn-soft-danger' : 'btn-soft-success' }}">
                                                                    {{ $plan->iStatus ? 'Deactivate' : 'Activate' }}
                                                                </button>
                                                            </form>
                                                            <form method="POST" action="{{ route('plans.destroy', $plan) }}"
                                                                onsubmit="return confirm('Delete this plan? It disappears from the website and payment page. Existing subscriptions are not affected.');">
                                                                @csrf @method('DELETE')
                                                                <button type="submit" class="btn btn-sm btn-soft-danger">Delete</button>
                                                            </form>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="10" class="text-center text-muted">No plans yet. Click "Add New Plan".</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                <div class="d-flex justify-content-center mt-3">
                                    {{ $plans->links('pagination::bootstrap-4') }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
