@extends('layouts.app')

@section('title', $label)

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                @include('common.alert')
                @include('admin.partials.page_header', ['title' => $label, 'actions' => [
                    ['url' => route($type === 'terms' ? 'website.terms' : 'website.privacy'), 'label' => 'View on website', 'class' => 'btn-light', 'target' => '_blank', 'icon' => 'ri-external-link-line'],
                    ['url' => route('legal.create', $type), 'label' => 'New Version', 'icon' => 'ri-add-line'],
                ]])
                <div class="alert alert-info">
                    Only the <strong>published</strong> version is shown on the website{{ $type === 'terms' ? ' and accepted by clinics during registration' : '' }}.
                    Every change is saved as a new version, so you can always see exactly which version a clinic accepted.
                    @if ($type === 'terms') Versions already accepted by clinics are locked. @endif
                </div>
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead class="table-light"><tr><th>Version</th><th>Title</th><th>Effective</th><th>Last change</th>@if ($type === 'terms')<th>Accepted by</th>@endif<th>Status</th><th>Action</th></tr></thead>
                                <tbody>
                                    @forelse ($documents as $doc)
                                        <tr>
                                            <td><strong>{{ $doc->version }}</strong></td>
                                            <td>{{ $doc->title }}</td>
                                            <td>{{ optional($doc->effective_date)->format('d-m-Y') ?: '-' }}</td>
                                            <td>{{ $doc->updated_at->format('d-m-Y h:i A') }}</td>
                                            @if ($type === 'terms')<td>{{ $doc->acceptances_count }} clinic(s)</td>@endif
                                            <td>{!! $doc->is_published ? '<span class="badge bg-success">Published</span>' : '<span class="badge bg-secondary">Not published</span>' !!}</td>
                                            <td>
                                                <div class="d-flex gap-1 flex-wrap">
                                                    <a href="{{ route('legal.show', $doc->legal_document_id) }}" class="btn btn-sm btn-soft-info">View</a>
                                                    @if (!$doc->acceptances_count)
                                                        <a href="{{ route('legal.edit', $doc->legal_document_id) }}" class="btn btn-sm btn-soft-primary">Edit</a>
                                                    @endif
                                                    @if ($doc->is_published)
                                                        <form method="POST" action="{{ route('legal.unpublish', $doc->legal_document_id) }}" onsubmit="return confirm('Unpublish? The website will show a &quot;being updated&quot; message until another version is published.');">@csrf
                                                            <button class="btn btn-sm btn-soft-warning">Unpublish</button></form>
                                                    @else
                                                        <form method="POST" action="{{ route('legal.publish', $doc->legal_document_id) }}" onsubmit="return confirm('Publish version {{ $doc->version }}? It replaces the currently published version.');">@csrf
                                                            <button class="btn btn-sm btn-soft-success">Publish</button></form>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7" class="text-center text-muted">No versions yet. Click "New Version".</td></tr>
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
