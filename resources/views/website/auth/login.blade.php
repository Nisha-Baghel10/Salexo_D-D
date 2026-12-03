{{-- Website login (was login.html). Posts to the EXISTING clinic login: ClinicController@Loginstore (route "Loginstore"),
     the same one used by /ClinicLogin. Clinic admins and staff sign in with their registered mobile number. --}}
@extends('website.layouts.app')

@section('title', 'Login — ' . ($site['company_name'] ?: 'Salexo'))
@section('meta_description', 'Log in to your ' . ($site['company_name'] ?: 'Salexo') . ' clinic account.')
@section('hide_trial_pill', '1')
@section('inline_errors', '1')

@section('content')
    <div class="auth-page">
      <div class="auth-visual">
        <canvas id="auth-canvas" aria-hidden="true"></canvas>
        <div class="auth-copy" data-reveal>
          <span class="eyebrow on-dark"><span class="dot">✦</span>Welcome back</span>
          <h2 class="mt-3">Welcome back<br>to your clinic.</h2>
          <p class="mt-3">Log in to manage today's appointments, patient records, billing and reports.</p>
        </div>
      </div>
      <div class="auth-form-wrap">
        <div class="auth-card">
          <form method="POST" action="{{ route('Loginstore') }}" data-validate data-submit="server" novalidate autocomplete="on">
            @csrf
            <h1>Log in</h1>
            <p class="text-secondary fw-semibold">New to {{ $site['company_name'] ?: 'Salexo' }}? <a href="{{ route('clinic.register') }}" class="fw-bold">Start a {{ $trialDays }}-day free trial</a></p>
            <p class="text-secondary small fw-semibold mb-4">Clinic owners and staff both sign in with their registered mobile number.</p>

            @include('website.auth.partials.field', [
                'name' => 'mobile_no', 'id' => 'log-mobile', 'label' => 'Registered mobile number', 'type' => 'tel',
                'attrs' => 'inputmode="numeric" maxlength="10" autocomplete="tel-national" data-pattern="^[0-9]{10}$"',
                'error' => 'Please enter your 10-digit mobile number',
            ])
            @include('website.auth.partials.field', [
                'name' => 'password', 'id' => 'log-pass', 'label' => 'Password', 'type' => 'password',
                'attrs' => 'autocomplete="current-password"', 'error' => 'Please enter your password',
            ])
            {{-- No "Remember me": the existing users table has no remember_token column. --}}
            <div class="d-flex justify-content-end align-items-center mb-4">
              @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="fw-bold">Forgot password?</a>
              @endif
            </div>
            <button class="btn-salexo w-100 py-3" type="submit"><span data-roll>Log in</span><span class="arrow-c">↗</span></button>
          </form>
        </div>
      </div>
    </div>
@endsection

@push('scripts')
  <script>
    (function () {
      var m = document.getElementById('log-mobile');
      if (m) m.addEventListener('input', function () { m.value = m.value.replace(/\D/g, '').slice(0, 10); });
    })();
  </script>
@endpush
