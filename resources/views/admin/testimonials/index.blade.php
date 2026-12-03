@extends('layouts.app')

@section('title', 'Testimonials')

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                @include('common.alert')
                @include('admin.partials.page_header', ['title' => 'Testimonials', 'actions' => [
                    ['url' => route('testimonials.create'), 'label' => 'Add Testimonial', 'icon' => 'ri-add-line'],
                ]])

                <div class="card">
                    <div class="card-body">
                        <form class="row g-2 mb-3" method="GET">
                            <div class="col-md-4"><input type="text" name="search" class="form-control" placeholder="Search name or designation" value="{{ request('search') }}"></div>
                            <div class="col-md-3">
                                <select name="status" class="form-select">
                                    <option value="">All statuses</option>
                                    <option value="1" @selected(request('status') === '1')>Active</option>
                                    <option value="0" @selected(request('status') === '0')>Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-3"><button class="btn btn-primary">Filter</button> <a href="{{ route('testimonials.index') }}" class="btn btn-light">Reset</a></div>
                        </form>
                        <p class="text-muted small">Active testimonials appear on the website home page, ordered by "Sort order" (lowest first).</p>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead class="table-light">
                                    <tr><th>Order</th><th>Photo</th><th>Customer</th><th>Testimonial</th><th>Rating</th><th>Status</th><th>Action</th></tr>
                                </thead>
                                <tbody>
                                    @forelse ($testimonials as $t)
                                        <tr>
                                            <td>{{ $t->sort_order }}</td>
                                            <td>
                                                @if ($t->image_url)
                                                    <img src="{{ $t->image_url }}" alt="" class="rounded-circle" width="42" height="42" style="object-fit:cover">
                                                @else
                                                    <span class="avatar-title rounded-circle bg-soft-primary text-primary d-inline-flex align-items-center justify-content-center" style="width:42px;height:42px">{{ mb_substr($t->customer_name, 0, 1) }}</span>
                                                @endif
                                            </td>
                                            <td><strong>{{ $t->customer_name }}</strong><br><small class="text-muted">{{ $t->designation }}</small>
                                                @if ($t->tag)<br><span class="badge bg-light text-dark">{{ $t->tag }}</span>@endif</td>
                                            <td style="max-width:420px;white-space:normal">{{ \Illuminate\Support\Str::limit($t->description, 140) }}</td>
                                            <td class="text-warning text-nowrap">{{ str_repeat('★', $t->rating) }}<span class="text-muted">{{ str_repeat('☆', 5 - $t->rating) }}</span></td>
                                            <td>{!! $t->iStatus ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-danger">Inactive</span>' !!}</td>
                                            <td>
                                                <div class="d-flex gap-1">
                                                    <a href="{{ route('testimonials.edit', $t) }}" class="btn btn-sm btn-soft-primary">Edit</a>
                                                    <form method="POST" action="{{ route('testimonials.status', $t) }}">@csrf
                                                        <button class="btn btn-sm {{ $t->iStatus ? 'btn-soft-warning' : 'btn-soft-success' }}">{{ $t->iStatus ? 'Deactivate' : 'Activate' }}</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('testimonials.destroy', $t) }}" onsubmit="return confirm('Delete this testimonial?');">@csrf @method('DELETE')
                                                        <button class="btn btn-sm btn-soft-danger">Delete</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7" class="text-center text-muted">No testimonials yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $testimonials->links('pagination::bootstrap-4') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
