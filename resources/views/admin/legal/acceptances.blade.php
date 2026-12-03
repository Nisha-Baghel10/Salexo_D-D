@extends('layouts.app')

@section('title', 'Terms Acceptances')

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                @include('common.alert')
                @include('admin.partials.page_header', ['title' => 'Terms & Conditions Acceptances', 'back' => route('legal.index', 'terms')])
                <div class="card">
                    <div class="card-body">
                        <form class="row g-2 mb-3" method="GET">
                            <div class="col-md-4"><input type="text" name="search" class="form-control" placeholder="Clinic name, email or mobile" value="{{ request('search') }}"></div>
                            <div class="col-md-3"><button class="btn btn-primary">Search</button> <a href="{{ route('legal.acceptances') }}" class="btn btn-light">Reset</a></div>
                        </form>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead class="table-light"><tr><th>Accepted on</th><th>Clinic</th><th>Version</th><th>IP address</th><th>Emailed</th><th></th></tr></thead>
                                <tbody>
                                    @forelse ($acceptances as $a)
                                        <tr>
                                            <td>{{ $a->accepted_at->format('d-m-Y h:i:s A') }}</td>
                                            <td>{{ optional($a->clinic)->name ?? 'Clinic #' . $a->clinic_id }}<br><small class="text-muted">{{ optional($a->clinic)->email }}</small></td>
                                            <td>{{ $a->title }} v{{ $a->version }}</td>
                                            <td>{{ $a->ip_address }}</td>
                                            <td>{{ $a->emailed_at ? $a->emailed_at->format('d-m-Y h:i A') : '-' }}</td>
                                            <td><a href="{{ route('legal.acceptance', $a->id) }}" class="btn btn-sm btn-soft-info">View accepted copy</a></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="text-center text-muted">No acceptances yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $acceptances->links('pagination::bootstrap-4') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
