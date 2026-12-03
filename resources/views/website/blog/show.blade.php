{{-- Blog article (was blog-detail.html?post=slug). Rendered on the server for SEO. --}}
@extends('website.layouts.app')

@php
    $initials = function ($name) {
        $name = preg_replace('/^Dr\.\s*/', '', (string) $name);
        return strtoupper(mb_substr(collect(explode(' ', $name))->map(fn ($w) => mb_substr($w, 0, 1))->implode(''), 0, 2));
    };
    $author = $blog->author_name ?: (($site['company_name'] ?: 'Salexo') . ' Team');
    $date = optional($blog->published_at ?: $blog->created_at)->format('M j, Y');
@endphp

@section('title', ($blog->meta_title ?: $blog->title) . ' — ' . ($site['company_name'] ?: 'Salexo') . ' Blog')
@section('meta_description', $blog->meta_description ?: $blog->excerpt)
@section('og_type', 'article')
@if ($blog->image_url)
  @section('og_image', $blog->image_url)
@endif

@section('before_header')
  <div class="read-progress" aria-hidden="true"><i></i></div>
@endsection

@push('head')
  <script type="application/ld+json">{!! json_encode([
      '@context' => 'https://schema.org',
      '@type' => 'BlogPosting',
      'headline' => $blog->title,
      'description' => $blog->meta_description ?: $blog->excerpt,
      'datePublished' => optional($blog->published_at ?: $blog->created_at)->toIso8601String(),
      'dateModified' => optional($blog->updated_at)->toIso8601String(),
      'author' => ['@type' => 'Person', 'name' => $author],
      'image' => $blog->image_url,
      'mainEntityOfPage' => url()->current(),
  ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
    <section class="post-hero">
      <canvas id="page-canvas" aria-hidden="true"></canvas>
      <div class="container">
        <div class="crumbs" data-reveal><a href="{{ route('website.home') }}">Home</a><span>/</span><a href="{{ route('website.blog') }}">Blog</a><span>/</span><span id="post-crumb">{{ $blog->category ?: 'General' }}</span></div>
        <h1 id="post-title" data-reveal data-delay="80">{{ $blog->title }}</h1>
        <div class="post-meta" id="post-meta" data-reveal data-delay="160">
          <span class="author"><span class="avatar">{{ $initials($author) }}</span><span>{{ $author }}<small>{{ $blog->author_designation }}</small></span></span>
          <span>📅 {{ $date }}</span><span>⏱ {{ $blog->reading_time }} min read</span><span>🏷 {{ $blog->category ?: 'General' }}</span>
        </div>
        <div class="post-cover" id="post-cover" data-reveal="zoom">
          @if ($blog->image_url)
            <div class="art art-img"><img src="{{ $blog->image_url }}" alt="{{ $blog->title }}" style="width:100%;height:100%;object-fit:cover;display:block"></div>
          @else
            <div class="art art-{{ $blog->art_number }}" data-art-placeholder="{{ $blog->art_number }}"></div>
          @endif
          <span class="cat">{{ $blog->category ?: 'General' }}</span>
        </div>
      </div>
    </section>
    <section>
      <div class="container">
        <div class="post-layout">
          <aside class="share-rail" aria-label="Share">
            <small>SHARE</small>
            <a id="share-x" href="#" target="_blank" rel="noopener" aria-label="Share on X"><svg viewBox="0 0 24 24"><path d="M17.8 3h3.1l-6.8 7.7L22 21h-6.2l-4.9-6.4L5.3 21H2.2l7.2-8.3L1.8 3h6.4l4.4 5.8zm-1.1 16.2h1.7L7.3 4.7H5.5z"/></svg></a>
            <a id="share-in" href="#" target="_blank" rel="noopener" aria-label="Share on LinkedIn"><svg viewBox="0 0 24 24"><path d="M4.98 3.5a2.5 2.5 0 11-.02 5 2.5 2.5 0 01.02-5zM3 9h4v12H3zM9 9h3.8v1.7h.1c.5-1 1.8-2 3.8-2 4 0 4.8 2.6 4.8 6.1V21h-4v-5.5c0-1.3 0-3-1.8-3s-2.1 1.4-2.1 2.9V21H9z"/></svg></a>
            <a id="share-wa" href="#" target="_blank" rel="noopener" aria-label="Share on WhatsApp"><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm5.8 14.2c-.2.7-1.4 1.3-2 1.4-.5.1-1.2.1-1.9-.1-.4-.1-1-.3-1.7-.6-3-1.3-4.9-4.3-5.1-4.5-.1-.2-1.2-1.6-1.2-3.1s.8-2.2 1-2.5c.3-.3.6-.4.8-.4h.6c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .5l-.3.5-.4.4c-.1.1-.3.3-.1.6.2.3.7 1.2 1.6 2 1.1 1 2 1.3 2.3 1.4.3.1.5.1.6-.1l.9-1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.1.1.7-.1 1.4z"/></svg></a>
            <button id="share-copy" type="button" aria-label="Copy link"><svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 14a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1"/><path d="M14 10a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1"/></svg></button>
          </aside>
          <article class="article" id="article">
            @if ($blog->description)
              <p class="lead-p">{{ $blog->description }}</p>
            @endif
            {!! \App\Services\LegalContent::forDisplay($blog->content) !!}
            @if ($blog->tag_list)
              <div class="tags">@foreach ($blog->tag_list as $tag)<span>#{{ $tag }}</span>@endforeach</div>
            @endif
            <div class="author-card"><div class="avatar">{{ $initials($author) }}</div><div><small class="tile-label">Written by</small><h5 class="mb-0 mt-1 fw-bold">{{ $author }}</h5><p>{{ $blog->author_designation ? $blog->author_designation . ' and contributor' : 'Contributor' }} to the {{ $site['company_name'] ?: 'Salexo' }} Smile Journal, sharing practical advice for modern dental clinics.</p></div></div>
            @if ($prev && $next)
              <div class="post-nav"><a href="{{ route('website.blog.show', $prev->slug) }}"><small>← Previous</small><b>{{ $prev->title }}</b></a><a class="next" href="{{ route('website.blog.show', $next->slug) }}"><small>Next →</small><b>{{ $next->title }}</b></a></div>
            @endif
          </article>
          <aside class="post-side">
            <nav class="toc" id="toc" aria-label="Table of contents"></nav>
            <div class="side-cta">
              <div class="auth-14 mb-3" style="padding:8px 14px 8px 8px"><span class="n" style="width:54px;height:54px;font-size:1.6rem">{{ $trialDays }}<small>DAYS</small></span><span>Free trial</span></div>
              <h6>Try {{ $site['company_name'] ?: 'Salexo' }} free</h6>
              <p>Every feature unlocked for {{ $trialDays }} days. No credit card.</p>
              <a href="{{ route('clinic.register') }}" class="btn-trial w-100 justify-content-center">Start free trial</a>
            </div>
            @if ($popularTags->isNotEmpty())
              <div class="toc">
                <h6>Popular topics</h6>
                <div class="tags mt-0">@foreach ($popularTags as $tag)<a href="{{ route('website.blog') }}?q={{ urlencode($tag) }}"><span>#{{ $tag }}</span></a>@endforeach</div>
              </div>
            @endif
          </aside>
        </div>
      </div>
    </section>
    @if ($related->isNotEmpty())
      <section class="section related">
        <div class="container">
          <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-5">
            <div>
              <span class="eyebrow" data-reveal><span class="dot">✦</span>Related articles</span>
              <h2 class="section-title mb-0" data-split>Keep <span class="text-gradient-dark">reading.</span></h2>
            </div>
            <a href="{{ route('website.blog') }}" class="btn-ghost" data-reveal><span data-roll>All articles</span><span class="arrow-c">↗</span></a>
          </div>
          <div class="row g-4" id="related-grid"></div>
        </div>
      </section>
    @endif
@endsection

@push('data')
  <script>window.SALEXO_RELATED = @json($related);</script>
@endpush
