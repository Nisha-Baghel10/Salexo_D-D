{{-- Website footer (shared). Contact details come from Super Admin → Settings → Company. --}}
<footer class="site-footer">
    <div class="footer-wave" aria-hidden="true">
      <svg class="w1" viewBox="0 0 2880 120" preserveAspectRatio="none">
        <path d="M0 60 C240 10 480 110 720 60 S1200 10 1440 60 S1920 110 2160 60 S2640 10 2880 60 V120 H0Z" />
      </svg>
      <svg class="w2" viewBox="0 0 2880 120" preserveAspectRatio="none">
        <path d="M0 80 C240 40 480 120 720 80 S1200 40 1440 80 S1920 120 2160 80 S2640 40 2880 80 V120 H0Z" />
      </svg>
      <svg class="w3" viewBox="0 0 2880 120" preserveAspectRatio="none">
        <path d="M0 100 C240 75 480 120 720 100 S1200 75 1440 100 S1920 120 2160 100 S2640 75 2880 100 V120 H0Z" />
      </svg>
    </div>
    <div class="container">
      <div class="footer-hero">
        <h2 data-split>Run a smarter <span class="tooth-inline"><svg viewBox="0 0 92 92">
              <path
                d="M28 18c-6 0-10 5-10 13 0 10 4 18 6 30 1 6 3 9 6 9 4 0 4-8 6-15 1-3 2-4 4-4s3 1 4 4c2 7 2 15 6 15 3 0 5-3 6-9 2-12 6-20 6-30 0-8-4-13-10-13-5 0-8 3-12 3s-7-3-12-3z"
                transform="translate(4 4)" />
            </svg></span> clinic, <span class="text-gradient">starting today.</span></h2>
        <div class="news-box trial-box" data-reveal>
          <h6>🎁 {{ $trialDays }}-day free trial</h6>
          <small>Every feature unlocked. No credit card. Cancel anytime.</small>
          <form class="trial-form" novalidate>
            <input type="email" placeholder="Your clinic email" aria-label="Clinic email" required>
            <button type="submit" class="btn-trial">Start free</button>
          </form>
        </div>
      </div>
      <div class="footer-main">
        <div>
          <a href="{{ route('website.home') }}" class="footer-logo"><img src="{{ asset('website/assets/logo.png') }}" alt="Salexo"></a>
          <p class="mt-4 mb-0" style="max-width:330px;line-height:1.7">Salexo is cloud software for dental clinics:
            patients, appointments, charting, billing and reminders, all in one place.</p>
          <div class="socials"><a href="#" aria-label="Instagram"><svg viewBox="0 0 24 24">
                <path
                  d="M12 2.2c3.2 0 3.6 0 4.8.1 3.3.1 4.8 1.7 4.9 4.9.1 1.3.1 1.6.1 4.8s0 3.6-.1 4.8c-.1 3.2-1.7 4.8-4.9 4.9-1.3.1-1.6.1-4.8.1s-3.6 0-4.8-.1c-3.3-.1-4.8-1.7-4.9-4.9C2.2 15.6 2.2 15.2 2.2 12s0-3.6.1-4.8C2.4 3.9 3.9 2.4 7.2 2.3 8.4 2.2 8.8 2.2 12 2.2zM12 7a5 5 0 100 10 5 5 0 000-10zm0 8.2a3.2 3.2 0 110-6.4 3.2 3.2 0 010 6.4zM17.2 5.6a1.2 1.2 0 100 2.4 1.2 1.2 0 000-2.4z" />
              </svg></a><a href="#" aria-label="Facebook"><svg viewBox="0 0 24 24">
                <path
                  d="M13.5 22v-8.2h2.8l.4-3.2h-3.2V8.5c0-.9.3-1.6 1.6-1.6h1.7V4.1c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.3v2.4H7.3v3.2h2.8V22h3.4z" />
              </svg></a><a href="#" aria-label="LinkedIn"><svg viewBox="0 0 24 24">
                <path
                  d="M4.98 3.5a2.5 2.5 0 11-.02 5 2.5 2.5 0 01.02-5zM3 9h4v12H3zM9 9h3.8v1.7h.1c.5-1 1.8-2 3.8-2 4 0 4.8 2.6 4.8 6.1V21h-4v-5.5c0-1.3 0-3-1.8-3s-2.1 1.4-2.1 2.9V21H9z" />
              </svg></a><a href="#" aria-label="YouTube"><svg viewBox="0 0 24 24">
                <path
                  d="M23 7.2a3 3 0 00-2.1-2.1C19 4.6 12 4.6 12 4.6s-7 0-8.9.5A3 3 0 001 7.2 31 31 0 00.5 12 31 31 0 001 16.8a3 3 0 002.1 2.1c1.9.5 8.9.5 8.9.5s7 0 8.9-.5a3 3 0 002.1-2.1c.4-1.6.5-3.2.5-4.8s-.1-3.2-.5-4.8zM9.8 15.1V8.9l5.8 3.1z" />
              </svg></a><a href="#" aria-label="X"><svg viewBox="0 0 24 24">
                <path
                  d="M17.8 3h3.1l-6.8 7.7L22 21h-6.2l-4.9-6.4L5.3 21H2.2l7.2-8.3L1.8 3h6.4l4.4 5.8zm-1.1 16.2h1.7L7.3 4.7H5.5z" />
              </svg></a><a href="#" aria-label="WhatsApp"><svg viewBox="0 0 24 24">
                <path
                  d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm5.8 14.2c-.2.7-1.4 1.3-2 1.4-.5.1-1.2.1-1.9-.1-.4-.1-1-.3-1.7-.6-3-1.3-4.9-4.3-5.1-4.5-.1-.2-1.2-1.6-1.2-3.1s.8-2.2 1-2.5c.3-.3.6-.4.8-.4h.6c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .5l-.3.5-.4.4c-.1.1-.3.3-.1.6.2.3.7 1.2 1.6 2 1.1 1 2 1.3 2.3 1.4.3.1.5.1.6-.1l.9-1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.1.1.7-.1 1.4z" />
              </svg></a></div>
        </div>
        <div>
          <h6>Company</h6>
          <ul class="footer-links">
            <li><a href="{{ route('website.home') }}">Home</a></li>
            <li><a href="{{ route('website.home') }}#about">About Salexo</a></li>
            <li><a href="{{ route('website.plans') }}">Plans &amp; Pricing</a></li>
            <li><a href="{{ route('website.home') }}#free-trial">Free Trial</a></li>
            <li><a href="{{ route('website.home') }}#testimonials">Testimonials</a></li>
            <li><a href="{{ route('website.blog') }}">Blog</a></li>
          </ul>
        </div>
        <div>
          <h6>Features</h6>
          <ul class="footer-links">
            <li><a href="{{ route('website.home') }}#services">Patient Records</a></li>
            <li><a href="{{ route('website.home') }}#services">Appointments</a></li>
            <li><a href="{{ route('website.home') }}#services">Dental Charting</a></li>
            <li><a href="{{ route('website.home') }}#services">Billing &amp; Invoicing</a></li>
            <li><a href="{{ route('website.home') }}#services">Reports &amp; Analytics</a></li>
          </ul>
        </div>
        <div>
          <h6>Account</h6>
          <ul class="footer-links">
            <li><a href="{{ route('clinic.register') }}">Start free trial</a></li>
            <li><a href="{{ route('website.login') }}">Login</a></li>
            <li><a href="{{ route('website.terms') }}">Terms &amp; Conditions</a></li>
            <li><a href="{{ route('website.privacy') }}">Privacy Policy</a></li>
          </ul>
        </div>
        <div class="contact-card">
          <div class="contact-line"><span class="ci"><svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">
                <rect x="3" y="5" width="18" height="14" rx="3" />
                <path d="M3.5 6.5l8.5 6 8.5-6" />
              </svg></span>
            <div><small>Email</small><a href="mailto:{{ $site['company_email'] }}">{{ $site['company_email'] }}</a></div>
          </div>
          <div class="contact-line"><span class="ci"><svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2z" />
              </svg></span>
            <div><small>Call us</small>@if ($site['company_phone'])<a href="tel:{{ preg_replace('/[^0-9+]/', '', $site['company_phone']) }}">{{ $site['company_phone'] }}</a>@else +91 00000 00000 @endif</div>
          </div>
          <div class="contact-line"><span class="ci"><svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="12" r="9.5" />
                <path d="M12 7v5l3 2" />
              </svg></span>
            <div><small>Support hours</small>{{ $site['support_hours'] }}<br><span class="open-now"><i></i>Free onboarding
                support</span></div>
          </div>
        </div>
      </div>
      <div class="particle-word" aria-hidden="true"><canvas></canvas><span class="hint">MOVE YOUR CURSOR ✦</span></div>
      <div class="footer-bottom">
        <span>© <span data-year></span> {{ $site['company_name'] }}. All rights reserved.</span>
        <nav aria-label="Legal">
          <a href="{{ route('website.terms') }}">Terms &amp; Conditions</a>
          <a href="{{ route('website.privacy') }}">Privacy Policy</a>
          <a href="{{ route('website.privacy') }}#cookies">Cookie Policy</a>
        </nav>
        <button class="top-circle" data-top aria-label="Back to top">
          <svg viewBox="0 0 92 92">
            <defs>
              <path id="circ" d="M46 46 m-36 0 a36 36 0 1 1 72 0 a36 36 0 1 1 -72 0" />
            </defs><text>
              <textPath href="#circ">BACK TO TOP • BACK TO TOP • </textPath>
            </text>
          </svg>
          <span>↑</span>
        </button>
      </div>
    </div>
  </footer>
