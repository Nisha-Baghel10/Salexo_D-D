{{-- Clinic registration / free trial (was register.html).
     Posts to the EXISTING registration: ClinicRegistrationController@store (route "clinic.register.store"),
     which emails an OTP before the clinic is activated. --}}
@extends('website.layouts.app')

@section('title', 'Start your ' . $trialDays . '-day free trial — ' . ($site['company_name'] ?: 'Salexo'))
@section('meta_description', 'Start your free ' . $trialDays . '-day trial of ' . ($site['company_name'] ?: 'Salexo') . ' dental clinic software. No credit card required.')
@section('hide_trial_pill', '1')
@section('inline_errors', '1')

@php
    $chosen = (string) old('plan_choice', $selectedPlan);
@endphp

@section('content')
    <div class="auth-page">
      <div class="auth-visual">
        <canvas id="auth-canvas" aria-hidden="true"></canvas>
        <div class="auth-copy" data-reveal>
          <div class="auth-14"><span class="n">{{ $trialDays }}<small>DAYS</small></span><div><b>Free trial, full access</b><span>No credit card · Cancel anytime</span></div></div>
          <h2>Your smarter clinic<br>starts today.</h2>
          <ul class="auth-perks">
            <li><span>📅</span>Appointments, charting &amp; billing in one place</li>
            <li><span>📥</span>Free patient data import by our team</li>
            <li><span>💬</span>Automatic WhatsApp &amp; SMS reminders</li>
            <li><span>🎓</span>Free onboarding &amp; staff training</li>
          </ul>
        </div>
      </div>
      <div class="auth-form-wrap">
        <div class="auth-card">
          <form method="POST" action="{{ route('clinic.register.store') }}" data-validate data-submit="server" novalidate autocomplete="on" id="register-form">
            @csrf
            <span class="hero-offer" style="background:#fff7dc;color:#8a6200;border-color:#ffe08a"><b>{{ $trialDays }}-DAY FREE TRIAL</b>No credit card required</span>
            <h1 class="mt-3">Create your clinic account</h1>
            <p class="text-secondary fw-semibold mb-4">Already using {{ $site['company_name'] ?: 'Salexo' }}? <a href="{{ route('website.login') }}" class="fw-bold">Log in</a></p>

            @include('website.auth.partials.field', ['name' => 'name', 'id' => 'reg-clinic', 'label' => 'Clinic name', 'attrs' => 'maxlength="100"', 'error' => 'Please enter your clinic name'])
            <div class="row g-0 gx-3">
              <div class="col-sm-6">
                @include('website.auth.partials.field', ['name' => 'doctor_name', 'id' => 'reg-first', 'label' => 'Doctor / owner name', 'attrs' => 'maxlength="100" autocomplete="name"', 'error' => 'Please enter your name'])
              </div>
              <div class="col-sm-6">
                @include('website.auth.partials.field', ['name' => 'mobile_no', 'id' => 'reg-phone', 'label' => 'Mobile number', 'type' => 'tel',
                    'attrs' => 'inputmode="numeric" maxlength="10" autocomplete="tel-national" data-pattern="^[0-9]{10}$"', 'error' => 'Please enter a valid 10-digit mobile number'])
              </div>
            </div>
            @include('website.auth.partials.field', ['name' => 'email', 'id' => 'reg-email', 'label' => 'Clinic email (OTP will be sent here)', 'type' => 'email', 'value' => request('email'), 'attrs' => 'maxlength="150" autocomplete="email"', 'error' => 'Please enter a valid email'])
            @include('website.auth.partials.field', ['name' => 'address', 'id' => 'reg-address', 'label' => 'Clinic address', 'attrs' => 'maxlength="255" autocomplete="street-address"', 'error' => 'Please enter your clinic address'])
            <div class="row g-0 gx-3">
              <div class="col-sm-6">
                @include('website.auth.partials.field', ['name' => 'state', 'id' => 'reg-state', 'label' => 'State', 'type' => 'select', 'options' => $states, 'error' => 'Please choose your state'])
              </div>
              <div class="col-sm-6">
                @include('website.auth.partials.field', ['name' => 'city', 'id' => 'reg-city', 'label' => 'City', 'attrs' => 'maxlength="100" autocomplete="address-level2"', 'error' => 'Please enter your city'])
              </div>
            </div>
            <div class="row g-0 gx-3">
              <div class="col-sm-6">
                @include('website.auth.partials.field', ['name' => 'password', 'id' => 'reg-password', 'label' => 'Create password', 'type' => 'password', 'attrs' => 'minlength="8" maxlength="50" autocomplete="new-password"', 'error' => 'At least 8 characters'])
              </div>
              <div class="col-sm-6">
                @include('website.auth.partials.field', ['name' => 'password_confirmation', 'id' => 'reg-confirm', 'label' => 'Confirm password', 'type' => 'password', 'attrs' => 'minlength="8" maxlength="50" autocomplete="new-password"', 'error' => 'Passwords do not match'])
              </div>
            </div>
            <div class="strength"><i></i><i></i><i></i><i></i></div>
            <div class="strength-label">Use 8+ characters with a mix of letters, numbers &amp; symbols</div>

            {{-- Plan selection: Free Trial or one of the active paid plans --}}
            <div class="plan-pick" role="radiogroup" aria-label="Choose your plan">
              <div class="plan-pick-title">Choose how you want to start</div>
              <label>
                <input type="radio" name="plan_choice" value="trial" @checked($chosen === 'trial' || $chosen === '')>
                <span class="dot"></span>
                <span class="pp-main"><b>Free Trial</b><small>{{ $trialDays }} days · all features · until <span data-trial-end></span></small></span>
                <span class="pp-price">₹0<small>No card needed</small></span>
              </label>
              @foreach ($plans as $plan)
                <label>
                  @if ($plan->is_featured)<span class="pp-badge">BEST VALUE</span>@endif
                  <input type="radio" name="plan_choice" value="{{ $plan->plan_id }}" @checked($chosen === (string) $plan->plan_id)>
                  <span class="dot"></span>
                  <span class="pp-main"><b>{{ $plan->name }}</b><small>{{ $plan->period['days'] }} days · {{ $plan->period['start']->format('d M Y') }} – {{ $plan->period['end']->format('d M Y') }}</small></span>
                  <span class="pp-price">₹{{ \App\Services\Money::display($plan->price) }}<small>{{ $gstEnabled ? '+ GST · pay after verifying' : 'pay after verifying' }}</small></span>
                </label>
              @endforeach
              @error('plan_choice')<div class="err server" style="display:block">{{ $message }}</div>@enderror
            </div>

            <label @class(['check-row', 'terms-box', 'mb-4', 'text-danger' => $errors->has('terms')])>
              <input type="checkbox" id="agree" name="terms" value="1" @checked(old('terms'))>
              <span>I have read and agree to the
                <a href="{{ route('website.terms') }}" target="_blank" rel="noopener">{{ optional($terms)->title ?: 'Terms & Conditions' }}</a>
                and <a href="{{ route('website.privacy') }}" target="_blank" rel="noopener">Privacy Policy</a>.
                @if ($terms)
                  <small>Terms version {{ $terms->version }}. A copy will be emailed to you after you verify your email.</small>
                @endif
                @error('terms')<small class="text-danger">{{ $message }}</small>@enderror
              </span>
            </label>
            <button class="btn-trial w-100 justify-content-center py-3" type="submit" id="reg-submit"><span>Continue &amp; verify email</span> <span class="arrow-c">↗</span></button>
            <p class="trial-end" id="trial-note">🗓 Your free trial will run until <b data-trial-end></b>. We'll never charge you automatically.</p>
            <p class="trial-end" id="paid-note" hidden>💳 After verifying your email, log in to pay for your plan securely with Razorpay. A GST invoice is emailed after payment.</p>
          </form>
        </div>
      </div>
    </div>
@endsection

@push('scripts')
  <script>
    (function () {
      var phone = document.getElementById('reg-phone');
      if (phone) phone.addEventListener('input', function () { phone.value = phone.value.replace(/\D/g, '').slice(0, 10); });
      var trialNote = document.getElementById('trial-note'), paidNote = document.getElementById('paid-note');
      function sync() {
        var picked = document.querySelector('input[name="plan_choice"]:checked');
        var isTrial = !picked || picked.value === 'trial';
        trialNote.hidden = !isTrial; paidNote.hidden = isTrial;
      }
      document.querySelectorAll('input[name="plan_choice"]').forEach(function (r) { r.addEventListener('change', sync); });
      sync();
    })();
  </script>
@endpush
