{{-- Terms & Conditions / Privacy Policy (was terms.html / privacy.html).
     Content: Super Admin → Terms & Privacy. Only the published version is shown. --}}
@extends('website.layouts.app')

@section('title', $title . ' — ' . ($site['company_name'] ?: 'Salexo'))
@section('meta_description', optional($document)->summary ?: $title . ' of ' . ($site['company_name'] ?: 'Salexo') . '.')

@section('before_header')
  <div class="read-progress" aria-hidden="true"><i></i></div>
@endsection

@section('content')
    <section class="page-hero">
      <canvas id="page-canvas" aria-hidden="true"></canvas>
      <div class="container">
        <div class="crumbs" data-reveal><a href="{{ route('website.home') }}">Home</a><span>/</span><span data-policy-title>{{ $title }}</span></div>
        <h1 data-reveal data-delay="80" data-policy-title>{{ $title }}</h1>
        @if (optional($document)->summary)
          <p class="mt-3" data-reveal data-delay="160" data-policy-summary>{{ $document->summary }}</p>
        @endif
        @if ($document)
          <div class="legal-meta" data-reveal data-delay="200">
            <span>Version <b>{{ $document->version }}</b></span>
            @if ($document->effective_date)
              <span>Effective <b>{{ $document->effective_date->format('j F Y') }}</b></span>
            @endif
            <span>Last updated <b>{{ optional($document->published_at ?: $document->updated_at)->format('j F Y') }}</b></span>
          </div>
        @endif
      </div>
    </section>
    <section class="policy">
      <div class="container">
        @if ($document)
          <article class="rich-text policy-full" id="policy-content" data-reveal>
            {!! $content !!}
          </article>
        @else
          <article class="rich-text policy-full empty-legal" data-reveal>
            <h2>This page is being updated</h2>
            <p>Our {{ strtolower($title) }} will be available here shortly. For any questions, please email
              <a href="mailto:{{ $site['company_email'] }}">{{ $site['company_email'] }}</a>.</p>
          </article>
        @endif
      </div>
    </section>
@endsection
