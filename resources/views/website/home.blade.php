{{-- Website home page (was index.html). Testimonials and blog posts come from the Super Admin panel. --}}
@extends('website.layouts.app')

@section('before_header')
  <div class="preloader" aria-hidden="true">
    <div class="pre-inner">
      <svg viewBox="0 0 92 92">
        <circle class="ring" cx="46" cy="46" r="42" />
        <path class="tooth-path" transform="translate(4 4)"
          d="M28 18c-6 0-10 5-10 13 0 10 4 18 6 30 1 6 3 9 6 9 4 0 4-8 6-15 1-3 2-4 4-4s3 1 4 4c2 7 2 15 6 15 3 0 5-3 6-9 2-12 6-20 6-30 0-8-4-13-10-13-5 0-8 3-12 3s-7-3-12-3z" />
      </svg>
      <div class="pre-count">0%</div>
    </div>
  </div>
@endsection

@push('data')
  <script>
    window.SALEXO_POSTS = @json($posts);
    window.SALEXO_TESTIMONIALS = @json($testimonials);
  </script>
@endpush

@section('content')
    <section class="hero" id="home" data-spy="home">
      <canvas id="hero-canvas" aria-label="Animated 3D tooth being scanned"></canvas>
      <div class="scan-hud" aria-hidden="true">
        <span class="corner tl"></span><span class="corner tr"></span><span class="corner bl"></span><span
          class="corner br"></span>
        <div class="hud-meter">SCAN <span class="bar"><i></i></span><span id="hud-pct">00%</span></div>
      </div>
      <a href="{{ route('clinic.register') }}" class="trial-sticker" aria-label="Start your {{ $trialDays }}-day free trial">
        <svg viewBox="0 0 150 150">
          <defs>
            <path id="stk" d="M75 75 m-60 0 a60 60 0 1 1 120 0 a60 60 0 1 1 -120 0" />
          </defs><text>
            <textPath href="#stk">FREE TRIAL • NO CREDIT CARD • FREE TRIAL • NO CARD • </textPath>
          </text>
        </svg>
        <span class="core"><span><b>{{ $trialDays }}</b><small>DAYS FREE</small></span></span>
      </a>
      <div class="container">
        <div class="row">
          <div class="col-lg-6 hero-copy">
            <span class="hero-offer"><b>{{ $trialDays }}-DAY FREE TRIAL</b>Dental practice management software</span>
            <h1>
              <span class="line"><span style="--d:0">Run your</span></span>
              <span class="line"><span style="--d:.1">dental clinic</span></span>
              <span class="line"><span style="--d:.2"><span class="rotator"
                    data-words="smarter.,paperless.,faster.,stress-free."></span></span></span>
            </h1>
            <p class="lead">Patients, appointments, dental charts, billing and WhatsApp reminders: everything your
              clinic needs in one simple cloud software.</p>
            <form class="trial-form mt-4" novalidate>
              <input type="email" placeholder="Enter your clinic email" aria-label="Clinic email" required>
              <button type="submit" class="btn-trial">Start {{ $trialDays }}-day free trial <span class="arrow-c">↗</span></button>
            </form>
            <div class="trial-checks"><span>Full access for {{ $trialDays }} days</span><span>No credit card</span><span>Free data
                import</span></div>
            <div class="hero-trust"><span
                class="avatar-stack"><span>AI</span><span>RM</span><span>PS</span><span>+</span></span><span>Trusted by
                <b>1,200+ dental clinics</b> · <b>4.9★</b> rating</span></div>
          </div>
        </div>
      </div>
      <a href="#about" class="scroll-cue" aria-label="Scroll down">SCROLL<i></i></a>
    </section>

    <div class="ticker" aria-hidden="true">
      <div class="ticker-track"></div>
    </div>

    <section class="section about" id="about" data-spy="home">
      <div class="container">
        <div class="bento">
          <div class="tile t-intro" data-reveal>
            <span class="eyebrow"><span class="dot">01</span>About Salexo</span>
            <h2 class="section-title" data-split>Less paperwork. <span class="text-gradient-dark">More smiles.</span>
            </h2>
            <p class="section-lead">Salexo is practice management software built only for dental clinics. It replaces
              paper registers, Excel sheets and scattered WhatsApp chats with one simple system for patient records,
              appointments, charting, billing and reminders, so you can spend your time on dentistry, not admin.</p>
            <div class="trust-row">
              <span><svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M7 18.5a4.5 4.5 0 0 1-.6-9 6 6 0 0 1 11.5 1.6A3.8 3.8 0 0 1 17.5 18.5z" />
                </svg> 100% cloud-based</span><span><svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">
                  <rect x="4" y="10" width="16" height="11" rx="3" />
                  <path d="M8 10V7a4 4 0 0 1 8 0v3" />
                </svg> Secure &amp; encrypted</span><span><svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">
                  <rect x="2.5" y="4" width="14" height="10" rx="2" />
                  <path d="M6 18h7M9.5 14v4" />
                  <rect x="17" y="8" width="4.5" height="12" rx="1.2" />
                </svg> Works on any device</span><span><svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M21 12a8 8 0 0 1-11.8 7L3 21l2-6A8 8 0 1 1 21 12z" />
                </svg> WhatsApp reminders</span>
            </div>
          </div>
          <div class="tile t-app" data-reveal data-delay="100">
            <span class="tile-label" style="color:var(--glow)">Clinic app</span>
            <h3 class="mt-2">Your whole clinic, in your pocket.</h3>
            <p class="mb-0">Check today's schedule, patient history and collections from anywhere, on mobile, tablet or
              desktop.</p>
            <div class="phone-wrap">
              <div class="phone">
                <div class="phone-screen">
                  <div class="app-head"><small>Today · 14 appointments</small><b>Hi Dr. Iyer 👋</b>
                    <div class="app-search">🔍 Search patients, invoices…</div>
                  </div>
                  <div class="app-feed">
                    <div class="app-card upcoming"><span class="av">RM</span>
                      <div><b>Rahul Mehta</b><span>Root canal · 10:30 · Chair 1</span></div><span class="pill">In
                        chair</span>
                    </div>
                    <div class="app-card"><span class="av">PS</span>
                      <div><b>Priya Sharma</b><span>Aligner review · 11:15</span></div><span
                        class="pill">Confirmed</span>
                    </div>
                    <div class="app-card"><span class="av">₹</span>
                      <div><b>Today's collection</b><span>₹48,500 · 9 invoices</span></div><span
                        class="pill">+12%</span>
                    </div>
                    <div class="app-card"><span class="av">SK</span>
                      <div><b>Sneha Kapoor</b><span>Check-up · 12:00</span></div><span class="pill">Reminded</span>
                    </div>
                    <div class="app-card"><span class="av">📦</span>
                      <div><b>Low stock: Composite A2</b><span>2 units left</span></div><span
                        class="pill">Reorder</span>
                    </div>
                    <div class="app-card upcoming"><span class="av">RM</span>
                      <div><b>Rahul Mehta</b><span>Root canal · 10:30 · Chair 1</span></div><span class="pill">In
                        chair</span>
                    </div>
                    <div class="app-card"><span class="av">PS</span>
                      <div><b>Priya Sharma</b><span>Aligner review · 11:15</span></div><span
                        class="pill">Confirmed</span>
                    </div>
                    <div class="app-card"><span class="av">₹</span>
                      <div><b>Today's collection</b><span>₹48,500 · 9 invoices</span></div><span
                        class="pill">+12%</span>
                    </div>
                    <div class="app-card"><span class="av">SK</span>
                      <div><b>Sneha Kapoor</b><span>Check-up · 12:00</span></div><span class="pill">Reminded</span>
                    </div>
                    <div class="app-card"><span class="av">📦</span>
                      <div><b>Low stock: Composite A2</b><span>2 units left</span></div><span
                        class="pill">Reorder</span>
                    </div>
                  </div>
                </div>
              </div>
              <div class="notif"><span class="ic">✓</span>
                <div>WhatsApp reminder sent<small>to 14 patients for tomorrow</small></div>
              </div>
            </div>
          </div>
          <div class="tile t-ba" data-reveal data-delay="150">
            <span class="tile-label">Digital charting</span>
            <h3 class="mt-2 mb-0">Tap a tooth to chart it.</h3>
            <div class="odontogram" aria-label="Interactive dental chart demo"></div>
            <div class="odo-legend"><span><i style="background:#fff;border:1px solid #9db3cc"></i>Healthy</span><span><i
                  style="background:#ffd1d8"></i>Caries</span><span><i
                  style="background:#cfe5f6"></i>Treated</span><span><i style="background:#fff2c9"></i>Planned</span>
            </div>
          </div>
          <div class="tile t-growth" data-reveal data-delay="200">
            <span class="tile-label">Save time</span>
            <h3 class="mt-2 mb-0">Admin work, cut down</h3>
            <div class="growth-num"><span data-count="10" data-suffix="+ hrs">0</span></div>
            <small class="fw-bold text-secondary">saved every week, on average*</small>
            <svg class="growth-chart" viewBox="0 0 260 130" preserveAspectRatio="none">
              <rect x="10" y="90" width="34" height="40" rx="8" />
              <rect x="60" y="72" width="34" height="58" rx="8" />
              <rect x="110" y="56" width="34" height="74" rx="8" />
              <rect x="160" y="34" width="34" height="96" rx="8" />
              <rect x="210" y="10" width="34" height="120" rx="8" />
              <path d="M27 82 L77 64 L127 48 L177 26 L240 4 M226 2 L242 3 L238 18" />
            </svg>
          </div>
          <div class="tile t-stats" data-reveal data-delay="100">
            <span class="tile-label">By the numbers</span>
            <svg width="0" height="0" style="position:absolute">
              <defs>
                <linearGradient id="ringGrad" x1="0" y1="0" x2="1" y2="1">
                  <stop offset="0" stop-color="#6aa9d2" />
                  <stop offset="1" stop-color="#0a2557" />
                </linearGradient>
              </defs>
            </svg>
            <div class="rings">
              <div class="ring-stat"><svg viewBox="0 0 100 100">
                  <circle class="bg" cx="50" cy="50" r="45" />
                  <circle class="fg" cx="50" cy="50" r="45" data-ring="86" />
                </svg>
                <div class="val"><span data-count="1200" data-suffix="+">0</span></div><small>Dental clinics</small>
              </div>
              <div class="ring-stat"><svg viewBox="0 0 100 100">
                  <circle class="bg" cx="50" cy="50" r="45" />
                  <circle class="fg" cx="50" cy="50" r="45" data-ring="99.9" />
                </svg>
                <div class="val"><span data-count="99.9" data-suffix="%">0</span></div><small>Uptime</small>
              </div>
              <div class="ring-stat"><svg viewBox="0 0 100 100">
                  <circle class="bg" cx="50" cy="50" r="45" />
                  <circle class="fg" cx="50" cy="50" r="45" data-ring="98" />
                </svg>
                <div class="val"><span data-count="98" data-suffix="%">0</span></div><small>Would recommend</small>
              </div>
            </div>
          </div>
          <div class="tile t-steps" data-reveal data-delay="150">
            <span class="tile-label">How it works</span>
            <h3 class="mt-2 mb-0">Go live in three simple steps</h3>
            <div class="steps">
              <svg class="path" viewBox="0 0 100 20" preserveAspectRatio="none">
                <path d="M0 10 Q25 -5 50 10 T100 10" />
              </svg>
              <span class="traveller"></span>
              <div class="step">
                <div class="num"><svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3.5" y="9" width="17" height="12" rx="2" />
                    <path
                      d="M2.5 9h19v-3.5h-19zM12 5.5V21M12 5.5C10.5 2 6.5 2 7 4.5S12 5.5 12 5.5zM12 5.5c1.5-3.5 5.5-3.5 5-1S12 5.5 12 5.5z" />
                  </svg></div>
                <h6>Start free trial</h6>
                <p>Sign up in 2 minutes. No credit card needed.</p>
              </div>
              <div class="step">
                <div class="num"><svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 3v12M7 10l5 5 5-5" />
                    <path d="M4 17v2.5A1.5 1.5 0 0 0 5.5 21h13a1.5 1.5 0 0 0 1.5-1.5V17" />
                  </svg></div>
                <h6>Import your data</h6>
                <p>We move your patient records for free.</p>
              </div>
              <div class="step">
                <div class="num"><svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="9.5" />
                    <path d="M8 14c2 2.4 6 2.4 8 0" />
                    <circle cx="9" cy="9.5" r=".7" fill="currentColor" />
                    <circle cx="15" cy="9.5" r=".7" fill="currentColor" />
                  </svg></div>
                <h6>Run your clinic</h6>
                <p>Appointments, charts and billing, all in one place.</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="services" id="services" data-spy="features">
      <div class="container services-intro">
        <div class="row align-items-end g-4">
          <div class="col-lg-7">
            <span class="eyebrow on-dark" data-reveal><span class="dot">02</span>Software features</span>
            <h2 class="section-title" data-split>Everything your clinic needs. <span class="text-gradient">One smart
                software.</span></h2>
          </div>
          <div class="col-lg-5">
            <p class="section-lead" data-reveal data-delay="150">Scroll along the smile: every tooth is a feature. All
              of them are unlocked during your {{ $trialDays }}-day free trial.</p>
          </div>
        </div>
      </div>
      <div class="svc-scroll">
        <div class="svc-sticky">
          <div class="svc-bg-word" aria-hidden="true"></div>
          <canvas id="arch-canvas" aria-label="3D dental arch: each tooth is a software feature"></canvas>
          <div class="svc-rail" aria-label="Jump to a feature"></div>
          <div class="svc-content" aria-live="polite"></div>
          <div class="svc-hint"><span class="pulse"></span>SCROLL · CLICK A TOOTH · DRAG</div>
          <div class="svc-progress"><i></i></div>
        </div>
      </div>
    </section>

    @if ($testimonials->isNotEmpty())
    <section class="section testimonials" id="testimonials" data-spy="testimonials">
      <div class="container">
        <div class="row align-items-end g-3">
          <div class="col-lg-7">
            <span class="eyebrow" data-reveal><span class="dot">03</span>Testimonials</span>
            <h2 class="section-title" data-split>Loved by dentists. <span class="text-gradient-dark">Trusted by
                clinics.</span></h2>
          </div>
          <div class="col-lg-5">
            <p class="section-lead" data-reveal data-delay="120">Tap a face on the orbit to hear from dentists and
              clinic owners about what changed after they switched to Salexo.</p>
          </div>
        </div>
        <div class="testi-grid">
          <div class="orbit" data-reveal="zoom">
            <div class="orbit-track"></div>
            <div class="orbit-center">
              <div>
                <div class="score">{{ number_format($testimonials->avg('rating') ?: 5, 1) }}</div>
                <div class="stars">★★★★★</div><small>from 1,200+ clinics</small>
              </div>
            </div>
            <span class="orbit-pointer" aria-hidden="true">➜</span>
          </div>
          <div class="quote-stage" data-reveal="right">
            <div class="q-top"><span class="q-tag"></span><span class="q-stars"
                aria-label="5 out of 5 stars">★★★★★</span></div>
            <p class="q-text"></p>
            <div class="q-person"><span class="avatar"></span>
              <div><strong></strong><small></small></div><span class="q-verified">✔ Verified</span>
            </div>
            <div class="q-controls"><button class="q-prev" aria-label="Previous review">←</button><span
                class="q-timer"><i></i></span><button class="q-next" aria-label="Next review">→</button></div>
          </div>
        </div>
      </div>
      <div class="review-marquee" aria-hidden="true"></div>
    </section>
    @endif

    <section class="section trial" id="free-trial">
      <div class="container">
        <div class="row g-5 align-items-center">
          <div class="col-lg-6">
            <span class="eyebrow on-dark" data-reveal><span class="dot">🎁</span>Free trial offer</span>
            <div class="big-14" data-reveal data-delay="80"><span class="n">{{ $trialDays }}</span><span
                class="t"><small>days</small>completely free</span></div>
            <h2 class="section-title" data-split>Try every feature. <span class="text-gradient">Pay nothing.</span></h2>
            <ul class="trial-incl" data-reveal data-delay="150">
              <li><svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">
                  <rect x="4" y="10" width="16" height="11" rx="3" />
                  <path d="M8 10V7a4 4 0 0 1 7.7-1.5" />
                </svg>All features unlocked</li>
              <li><svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">
                  <rect x="2.5" y="5" width="19" height="14" rx="3" />
                  <path d="M2.5 10h19M6 15h4" />
                  <path d="M3 3l18 18" />
                </svg>No credit card required</li>
              <li><svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M12 3v12M7 10l5 5 5-5" />
                  <path d="M4 17v2.5A1.5 1.5 0 0 0 5.5 21h13a1.5 1.5 0 0 0 1.5-1.5V17" />
                </svg>Free patient data import</li>
              <li><svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M4 14v-2a8 8 0 0 1 16 0v2" />
                  <rect x="3" y="13" width="4" height="6" rx="1.5" />
                  <rect x="17" y="13" width="4" height="6" rx="1.5" />
                  <path d="M19 19c0 1.5-2 2.5-5 2.5" />
                </svg>Free onboarding &amp; training</li>
              <li><svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">
                  <circle cx="9" cy="8" r="3.2" />
                  <path d="M3 20c.7-3.3 3-5.2 6-5.2s5.3 1.9 6 5.2" />
                  <circle cx="17" cy="9" r="2.4" />
                  <path d="M16.5 14.2c2.4.2 4 1.8 4.5 4.3" />
                </svg>Unlimited staff logins</li>
              <li><svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M12 2l8 3v6c0 5-3.5 9-8 11-4.5-2-8-6-8-11V5z" />
                  <path d="M8.5 12l2.5 2.5 4.5-5" />
                </svg>Cancel anytime, no charge</li>
            </ul>
            <form class="trial-form" novalidate data-reveal data-delay="200">
              <input type="email" placeholder="Enter your clinic email" aria-label="Clinic email" required>
              <button type="submit" class="btn-trial">Start my free trial <span class="arrow-c">↗</span></button>
            </form>
          </div>
          <div class="col-lg-6">
            <div class="journey" data-reveal="right">
              <h5 class="mb-0">Your first {{ $trialDays }} days with Salexo</h5>
              <div class="days-grid" aria-hidden="true"></div>
              <ol class="trial-steps">
                <li><small>Day 1</small><b>Create your clinic account</b><span>Add your chairs, dentists and staff in
                    minutes.</span></li>
                <li><small>Day 2</small><b>We import your patient data</b><span>Excel, old software or paper. Our team
                    handles it, free.</span></li>
                <li><small>Day 3</small><b>Go live</b><span>Appointments, charting, billing and WhatsApp reminders
                    running.</span></li>
                <li><small>Day 7</small><b>See your first weekly report</b><span>Revenue, new patients and no-shows at a
                    glance.</span></li>
                <li><small>Day {{ $trialDays }}</small><b>Choose a plan, or walk away</b><span>No automatic charges. Your data stays
                    yours.</span></li>
              </ol>
            </div>
          </div>
        </div>
      </div>
    </section>

    @if ($posts->isNotEmpty())
    <section class="section blog-home" id="blog" data-spy="blog">
      <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
          <div>
            <span class="eyebrow" data-reveal><span class="dot">04</span>From the blog</span>
            <h2 class="section-title mb-0" data-split>Insights for <span class="text-gradient-dark">modern
                clinics.</span></h2>
          </div>
          <a href="{{ route('website.blog') }}" class="btn-salexo" data-reveal><span data-roll>View all articles</span><span
              class="arrow-c">↗</span></a>
        </div>
        <div class="ed-list"></div>
      </div>
    </section>
    @endif
@endsection
