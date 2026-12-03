<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', ($site['company_name'] ?: 'Salexo') . ' — Dental Clinic Management Software · ' . $trialDays . '-Day Free Trial')</title>
  <meta name="description" content="@yield('meta_description', 'Salexo is cloud-based dental practice management software: patient records, appointments, charting, billing and reminders. Start your ' . $trialDays . '-day free trial.')">
  <link rel="canonical" href="@yield('canonical', url()->current())">
  <meta property="og:type" content="@yield('og_type', 'website')">
  <meta property="og:title" content="@yield('title', ($site['company_name'] ?: 'Salexo') . ' — Dental Clinic Management Software')">
  <meta property="og:description" content="@yield('meta_description', 'Cloud-based dental practice management software.')">
  <meta property="og:url" content="{{ url()->current() }}">
  @hasSection('og_image')<meta property="og:image" content="@yield('og_image')">@endif
  <meta name="theme-color" content="#0a2557">
  <link rel="icon" type="image/png" href="{{ asset('website/assets/favicon.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link
    href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Manrope:wght@400;500;600;700;800&display=swap"
    rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="{{ asset('website/css/style.css') }}?v={{ @filemtime(public_path('website/css/style.css')) }}" rel="stylesheet">
  <link href="{{ asset('website/css/demo-request.css') }}?v={{ @filemtime(public_path('website/css/demo-request.css')) }}" rel="stylesheet">
  <link href="{{ asset('website/css/integration.css') }}?v={{ @filemtime(public_path('website/css/integration.css')) }}" rel="stylesheet">
  <script type="importmap">
  { "imports": {
      "three": "https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js",
      "three/addons/": "https://cdn.jsdelivr.net/npm/three@0.160.0/examples/jsm/"
  } }
  </script>
  @stack('head')
</head>

<body class="@yield('body_class')">
  @yield('before_header')
  <div class="promo-bar" role="region" aria-label="Offer">
    <span class="tag">NEW</span>
    <span>Try {{ $site['company_name'] ?: 'Salexo' }} free for <b>{{ $trialDays }} days</b><span class="hide-sm"> · No credit card · Free data import</span></span>
    <a href="#request-demo" data-demo-open>Request a Free demo</a>
    <button class="promo-close" type="button" aria-label="Close offer">✕</button>
  </div>
  @sectionMissing('hide_trial_pill')
    <a href="{{ route('clinic.register') }}" class="trial-pill" aria-label="Start your {{ $trialDays }}-day free trial"><span
        class="d">{{ $trialDays }}<small>DAYS</small></span><span>Start free trial<small>No credit card needed</small></span></a>
  @endif
  @include('website.partials.header')
  <main>
    @include('website.partials.flash')
    @yield('content')
  </main>
  @include('website.partials.footer')

  <script>
    window.SALEXO = @json($websiteConfig);
    window.SALEXO_DEMO = @json($demoConfig);
  </script>
  @stack('data')
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="{{ asset('website/js/main.js') }}?v={{ @filemtime(public_path('website/js/main.js')) }}"></script>
  {{-- Request-a-demo floating button + popup: included on every website page --}}
  <script src="{{ asset('website/js/demo-request.js') }}?v={{ @filemtime(public_path('website/js/demo-request.js')) }}"></script>
  <script type="module">
    import * as THREE from "three";
    import { RoomEnvironment } from "three/addons/environments/RoomEnvironment.js";
    window.THREE = Object.assign({}, THREE, { RoomEnvironment });
    window.dispatchEvent(new Event("salexo:three-ready"));
  </script>
  <script src="{{ asset('website/js/scenes.js') }}?v={{ @filemtime(public_path('website/js/scenes.js')) }}" defer></script>
  @stack('scripts')
</body>

</html>
