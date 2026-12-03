@extends('layouts.app')

@section('title', $document->type_label . ' v' . $document->version)

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                @include('common.alert')
                @include('admin.partials.page_header', ['title' => $document->type_label . ' · Version ' . $document->version, 'back' => route('legal.index', $document->type)])
                <div class="card">
                    <div class="card-body">
                        <p class="text-muted">
                            {!! $document->is_published ? '<span class="badge bg-success">Published</span>' : '<span class="badge bg-secondary">Not published</span>' !!}
                            · Effective {{ optional($document->effective_date)->format('d-m-Y') ?: '-' }}
                            · Last change {{ $document->updated_at->format('d-m-Y h:i A') }}
                            @if ($document->type === 'terms') · Accepted by {{ $document->acceptances_count }} clinic(s) @endif
                            · SHA-256 <code>{{ substr($document->contentHash(), 0, 16) }}…</code>
                        </p>
                        <h3>{{ $document->title }}</h3>
                        @if ($document->summary)<p class="lead">{{ $document->summary }}</p>@endif
                        <hr>
                        <div class="legal-preview">{!! $content !!}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
