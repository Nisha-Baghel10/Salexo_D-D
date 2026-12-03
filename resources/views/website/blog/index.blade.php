{{-- Blog list (was blog.html) --}}
@extends('website.layouts.app')

@section('title', 'Blog — ' . ($site['company_name'] ?: 'Salexo') . ' Smile Journal')
@section('meta_description', 'Practice management guides and clinic growth articles for dentists from ' . ($site['company_name'] ?: 'Salexo') . '.')

@push('data')
  <script>window.SALEXO_POSTS = @json($posts);</script>
@endpush

@section('content')
    <section class="page-hero">
      <canvas id="page-canvas" aria-hidden="true"></canvas>
      <div class="container">
        <div class="crumbs" data-reveal><a href="{{ route('website.home') }}">Home</a><span>/</span><span>Blog</span></div>
        <h1 data-reveal data-delay="80">The Salexo <span class='text-gradient'>Smile Journal</span></h1>
        <p class="mt-3" data-reveal data-delay="160">Practical guides for dentists and clinic teams on going paperless, cutting no-shows, billing, data security and growing a modern practice.</p>
      </div>
    </section>
    <section class="section blog-index">
      <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
          <div>
            <span class="eyebrow" data-reveal><span class="dot">✦</span>All articles</span>
            <h2 class="section-title mb-0" data-split>Insights for <span class="text-gradient-dark">modern clinics.</span></h2>
          </div>
          <span class="blog-count" data-reveal><i></i><span id="blog-count">0 articles</span></span>
        </div>
        <div class="blog-tools">
          <div class="filter-bar" role="group" aria-label="Filter by category"><span class="fi"></span><button type="button" data-filter="all" class="active">All</button></div>
          <label class="search-box"><svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-5-5"/></svg><input id="blog-search" type="search" placeholder="Search articles…" aria-label="Search articles"></label>
        </div>
        {{-- Posts come from Super Admin → Blogs (published only) and are rendered by js/main.js --}}
        <div class="ed-list" id="blog-list" data-page-size="6"></div>
        <div class="empty-state">No articles match that search yet. Try another keyword. 🦷</div>
        <div class="load-more-wrap"><button type="button" class="btn-ghost" id="blog-more"><span data-roll>Load more articles</span><span class="arrow-c">↓</span></button></div>
      </div>
    </section>
@endsection
