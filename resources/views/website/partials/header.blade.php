{{-- Website header (shared by every page). $activeNav: home / features / plans / testimonials / blog / login --}}
<header class="site-header">
    <div class="nav-shell">
      <a class="brand" href="{{ route('website.home') }}" aria-label="Salexo home"><img src="{{ asset('website/assets/logo.png') }}" alt="Salexo" width="770"
          height="174"></a>
      <button class="nav-toggle" aria-label="Open menu" aria-expanded="false"><span></span></button>
      <nav class="nav-menu" aria-label="Main">
        <ul class="main-nav"><span class="nav-indicator" aria-hidden="true"></span>
          <li><a href="{{ route('website.home') }}" data-nav="home" @class(["active" => ($activeNav ?? "") === "home"])><span class="nav-ic"><svg class="ic-svg"
                  viewBox="0 0 24 24" aria-hidden="true">
                  <path
                    d="M7 3c-2.2 0-3.5 1.8-3.5 4.4 0 3 1.2 5.4 1.8 8.8.3 1.9.9 4.8 2.2 4.8 1.4 0 1.5-2.6 2-4.6.3-1.2.7-1.7 1.5-1.7s1.2.5 1.5 1.7c.5 2 .6 4.6 2 4.6 1.3 0 1.9-2.9 2.2-4.8.6-3.4 1.8-5.8 1.8-8.8C20.5 4.8 19.2 3 17 3c-1.9 0-3 1-5 1S8.9 3 7 3z" />
                </svg></span><span data-roll>Home</span></a></li>
          <li><a href="{{ route('website.home') }}#services" data-nav="features" @class(["active" => ($activeNav ?? "") === "features"])><span class="nav-ic"><svg class="ic-svg"
                  viewBox="0 0 24 24" aria-hidden="true">
                  <rect x="3.5" y="3.5" width="7" height="7" rx="2" />
                  <rect x="13.5" y="3.5" width="7" height="7" rx="2" />
                  <rect x="3.5" y="13.5" width="7" height="7" rx="2" />
                  <rect x="13.5" y="13.5" width="7" height="7" rx="2" />
                </svg></span><span data-roll>Features</span></a></li>
          <li><a href="{{ route('website.plans') }}" data-nav="plans" @class(["active" => ($activeNav ?? "") === "plans"])><span class="nav-ic"><svg class="ic-svg"
                  viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M3 12V4.5A1.5 1.5 0 0 1 4.5 3H12l9 9-9 9z" />
                  <circle cx="7.5" cy="7.5" r="1.5" />
                </svg></span><span data-roll>Plans</span></a></li>
          <li><a href="{{ route('website.home') }}#testimonials" data-nav="testimonials" @class(["active" => ($activeNav ?? "") === "testimonials"])><span class="nav-ic"><svg class="ic-svg"
                  viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9z" />
                </svg></span><span data-roll>Testimonials</span></a></li>
          <li><a href="{{ route('website.blog') }}" data-nav="blog" @class(["active" => ($activeNav ?? "") === "blog"])><span class="nav-ic"><svg class="ic-svg" viewBox="0 0 24 24"
                  aria-hidden="true">
                  <path d="M4 20h4L19 9l-4-4L4 16z" />
                  <path d="M13.5 6.5l4 4" />
                </svg></span><span data-roll>Blog</span></a></li>
        </ul>
        <div class="nav-actions">
          @if ($websiteUser)
            <a href="{{ $websiteUser['dashboard'] }}" class="nav-login"><svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">
              <circle cx="12" cy="8" r="4" />
              <path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6" />
            </svg><span data-roll>Dashboard</span></a>
          @else
            <a href="{{ route('website.login') }}" @class(['nav-login', 'active' => ($activeNav ?? '') === 'login'])><svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">
              <circle cx="12" cy="8" r="4" />
              <path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6" />
            </svg><span data-roll>Login</span></a>
          @endif
          <a href="{{ route('clinic.register') }}" class="btn-trial nav-trial"><span class="badge14">{{ $trialDays }}</span><span data-roll>Days Free Trial</span></a>
        </div>
      </nav>
      <span class="nav-progress"><i></i></span>
    </div>
  </header>
