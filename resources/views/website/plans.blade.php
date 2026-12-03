{{-- Plans & pricing (was plans.html). Paid plans come from Super Admin → Subscription Plans. --}}
@extends('website.layouts.app')

@section('title', 'Plans & Pricing — ' . ($site['company_name'] ?: 'Salexo'))
@section('meta_description', ($site['company_name'] ?: 'Salexo') . ' plans: ' . $trialDays . '-day free trial and paid plans. Every plan includes every feature.')

@section('content')
    <section class="page-hero">
      <canvas id="page-canvas" aria-hidden="true"></canvas>
      <div class="container">
        <div class="crumbs" data-reveal><a href="{{ route('website.home') }}">Home</a><span>/</span><span>Plans</span></div>
        <h1 data-reveal data-delay="80">Simple plans. <span class='text-gradient'>Serious value.</span></h1>
        <p class="mt-3" data-reveal data-delay="160">Start free for {{ $trialDays }} days, then pick the plan that fits your clinic.
          Every plan includes every feature, with no hidden charges.</p>
      </div>
    </section>
    <section class="plans-sec">
      <div class="container">
        @php
            $pct = fn ($days) => number_format(min(100, max(1.5, $days / $maxDays * 100)), 2, '.', '');
            $marks = collect([['days' => $trialDays, 'label' => 'Free trial']])
                ->concat($plans->map(fn ($p) => ['days' => $p->duration_days, 'label' => $p->tagline ?: $p->name]))
                ->unique('days')->sortBy('days')->values();
        @endphp
        <div class="span-track" data-reveal>
          <div class="st-head"><span class="tile-label">Plan length at a glance</span><span class="st-legend">Longest plan = {{ $maxDays }} days</span></div>
          <div class="st-line"><i class="st-fill"></i>
            @php
                // Hide labels that would overlap (closer than 12% of the track); the last mark always keeps its label.
                $marks = $marks->map(fn ($m) => $m + ['x' => (float) $pct($m['days'])]);
                $show = array_fill(0, $marks->count(), false);
                $next = PHP_INT_MAX;
                for ($i = $marks->count() - 1; $i >= 0; $i--) {
                    if ($next - $marks[$i]['x'] >= 12 || $i === $marks->count() - 1) { $show[$i] = true; $next = $marks[$i]['x']; }
                }
            @endphp
            @foreach ($marks as $i => $mark)
              <span class="st-mark {{ $loop->first ? 'm1' : ($loop->last ? 'm3' : 'm2') }}" style="--x:{{ $mark['x'] }}%"><b>{{ $show[$i] ? $mark['days'] : '' }}</b>@if ($show[$i])<small>{{ \Illuminate\Support\Str::limit($mark['label'], 18) }}</small>@endif</span>
            @endforeach
          </div>
        </div>

        <div class="plans-grid">

          <article class="plan" data-plan="free" data-reveal data-delay="0">
            <div class="plan-top">
              <span class="plan-ic"><svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">
                  <rect x="3.5" y="9" width="17" height="12" rx="2" />
                  <path
                    d="M2.5 9h19v-3.5h-19zM12 5.5V21M12 5.5C10.5 2 6.5 2 7 4.5S12 5.5 12 5.5zM12 5.5c1.5-3.5 5.5-3.5 5-1S12 5.5 12 5.5z" />
                </svg></span>
              <div>
                <h3>Free Trial</h3><span class="plan-tag">Try everything</span>
              </div>
            </div>
            <div class="plan-days"><span class="num" data-count="{{ $trialDays }}">0</span><span class="unit">days<small>free
                  access</small></span></div>
            <div class="plan-bar" aria-hidden="true"><i style="--w:{{ $pct($trialDays) }}%"></i></div>
            <div class="plan-price">
              <span class="amt">₹0</span><span class="per">/ {{ $trialDays }} days</span>
            </div>
            <p class="plan-note">No credit card required. Explore every feature with your real clinic data.</p>
            <a href="{{ route('clinic.register', ['plan' => 'trial']) }}" class="btn-trial w-100 justify-content-center">Start free trial <span
                class="arrow-c">↗</span></a>
          </article>

          {{-- Paid plans: Super Admin → Subscription Plans (active, "show on website", not yet ended) --}}
          @foreach ($plans as $plan)
            @php
                $perMonth = $plan->duration_days >= 28 ? round($plan->price / ($plan->duration_days / 30.4375)) : null;
            @endphp
            <article @class(['plan', 'featured' => $plan->is_featured]) data-plan="plan-{{ $plan->plan_id }}" data-reveal data-delay="{{ min(($loop->iteration) * 120, 480) }}">
              @if ($plan->is_featured)
                <span class="plan-ribbon">★ Best value</span>
              @endif
              <div class="plan-top">
                <span class="plan-ic">
                  @if ($plan->is_featured)
                    <svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">
                      <path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9z" />
                    </svg>
                  @else
                    <svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">
                      <rect x="3" y="4.5" width="18" height="17" rx="3" />
                      <path d="M3 9.5h18M8 2.5v4M16 2.5v4" />
                    </svg>
                  @endif
                </span>
                <div>
                  <h3>{{ $plan->name }}</h3><span class="plan-tag">{{ $plan->tagline ?: $plan->duration_days . ' days' }}</span>
                </div>
              </div>
              <div class="plan-days"><span class="num" data-count="{{ $plan->duration_days }}">0</span><span class="unit">days<small>full
                    access</small></span></div>
              <div class="plan-bar" aria-hidden="true"><i style="--w:{{ $pct($plan->duration_days) }}%"></i></div>
              <div class="plan-price">
                <span class="amt">₹{{ \App\Services\Money::display($plan->price) }}</span><span class="per">/ {{ $plan->duration_days }} days</span>
              </div>
              @if ($gstEnabled)
                <div class="plan-gst">+ GST ({{ $gstRate }})</div>
              @endif
              <p class="plan-note">{{ $plan->description ?: ($perMonth ? '≈ ₹' . number_format($perMonth) . ' per month · billed once for ' . $plan->duration_days . ' days.' : 'Billed once for ' . $plan->duration_days . ' days.') }}</p>
              <a href="{{ route('clinic.register', ['plan' => $plan->plan_id]) }}" class="{{ $plan->is_featured ? 'btn-trial' : 'btn-salexo' }} w-100 justify-content-center">Choose {{ $plan->name }}
                <span class="arrow-c">↗</span></a>
              @if ($plan->feature_list)
                <ul class="plan-feats dynamic">
                  @foreach ($plan->feature_list as $feature)
                    <li>{{ $feature }}</li>
                  @endforeach
                </ul>
              @endif
            </article>
          @endforeach
        </div>
        <p class="plans-foot" data-reveal>
          All prices in INR{{ $gstEnabled ? ', exclusive of GST. GST (' . $gstRate . ') is added at checkout and shown on your tax invoice.' : '.' }}
          Every plan includes every {{ $site['company_name'] }} feature.
        </p>
      </div>
    </section>

    <section class="section-sm faq-sec">
      <div class="container">
        <div class="row g-5">
          <div class="col-lg-4">
            <span class="eyebrow" data-reveal><span class="dot">?</span>Questions</span>
            <h2 class="section-title" data-split>Plans, <span class="text-gradient-dark">explained.</span></h2>
            <p class="section-lead" data-reveal>Still unsure which plan fits? Our team is happy to help you choose.</p>
            <a href="mailto:{{ $site['company_email'] }}" class="btn-ghost mt-2" data-reveal><span data-roll>Talk to us</span><span
                class="arrow-c">↗</span></a>
          </div>
          <div class="col-lg-8">
            <div class="faq">
              <details open data-reveal>
                <summary>What happens when my {{ $trialDays }}-day free trial ends?</summary>
                <p>Your account is paused, not deleted. Choose any paid plan any time to continue
                  exactly where you left off, with all your data intact.</p>
              </details>
              <details data-reveal>
                <summary>Will I be charged automatically after the trial?</summary>
                <p>No. We never charge automatically after the free trial. You only pay when you choose a plan.</p>
              </details>
              <details data-reveal>
                <summary>Do the paid plans have fewer features than each other?</summary>
                <p>No. Every plan includes every feature. The plans differ only in how long they last and the level of
                  support.</p>
              </details>
              <details data-reveal>
                <summary>Can I renew or switch plans early?</summary>
                <p>Yes. You can buy your next plan at any time. It starts the day after your current plan ends, so you never lose remaining days.
                </p>
              </details>
              <details data-reveal>
                <summary>Do I get a GST invoice?</summary>
                <p>Yes. A GST invoice is generated for every paid plan and is available from your account.</p>
              </details>
              <details data-reveal>
                <summary>Is my clinic data safe if I don't renew?</summary>
                <p>Yes. Your data stays encrypted and stored securely, and you can export it whenever you need.</p>
              </details>
            </div>
          </div>
        </div>
      </div>
    </section>
@endsection
