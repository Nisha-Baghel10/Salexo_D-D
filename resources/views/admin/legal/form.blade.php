@extends('layouts.app')

@section('title', ($document->exists ? 'Edit ' : 'New ') . $label . ' Version')

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                @include('common.alert')
                @include('admin.partials.page_header', ['title' => ($document->exists ? 'Edit ' : 'New ') . $label . ' Version', 'back' => route('legal.index', $type)])
                <div class="card">
                    <div class="card-body">
                        <form method="POST" action="{{ $document->exists ? route('legal.update', $document->legal_document_id) : route('legal.store', $type) }}">
                            @csrf
                            @if ($document->exists) @method('PUT') @endif
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Title <span class="text-danger">*</span></label>
                                    <input type="text" name="title" maxlength="150" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $document->title) }}" required>
                                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Version <span class="text-danger">*</span></label>
                                    <input type="text" name="version" maxlength="20" class="form-control @error('version') is-invalid @enderror" value="{{ old('version', $document->version) }}" required>
                                    @error('version')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Effective Date</label>
                                    <input type="date" name="effective_date" class="form-control" value="{{ old('effective_date', optional($document->effective_date)->format('Y-m-d')) }}">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Summary</label>
                                    <input type="text" name="summary" maxlength="255" class="form-control" value="{{ old('summary', $document->summary) }}" placeholder="One line shown under the page title">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Content <span class="text-danger">*</span></label>
                                    <textarea name="content" rows="20" class="form-control js-editor @error('content') is-invalid @enderror">{{ old('content', $document->content) }}</textarea>
                                    @error('content')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <label class="form-check-label"><input type="checkbox" name="publish_now" value="1" class="form-check-input me-1" @checked(old('publish_now', $document->is_published))>
                                        Publish this version now (replaces the version that is live today)</label>
                                </div>
                            </div>
                            <div class="mt-4 text-end"><button class="btn btn-primary">Save Version</button></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    @include('admin.partials.editor')
@endsection
