@extends('auth.layouts.app')

@section('title', 'Verify Mobile Number')

@section('content')
    <div class="row justify-content-center">
        <div class="auth-page-wrapper">
            <div class="auth-one-bg-position auth-one-bg" id="auth-particles">
                <div class="bg-overlay"></div>
                <div class="shape">
                    <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink"
                        viewBox="0 0 1440 120">
                        <path d="M 0,36 C 144,53.6 432,123.2 720,124 C 1008,124.8 1296,56.8 1440,40L1440 140L0 140z"></path>
                    </svg>
                </div>
            </div>

            <div class="auth-page-content">
                <div class="container">
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="text-center mt-sm-5 mb-4 text-white-50">
                                <img src="{{ asset('assets/images/logo-new-rbg.png') }}" alt="" height="120">
                            </div>
                        </div>
                    </div>

                    <div class="row justify-content-center">
                        <div class="col-md-8 col-lg-6 col-xl-5">
                            <div class="card mt-4">
                                <div class="card-body p-4">
                                    <div class="text-center mt-2">
                                        <h5 class="text-primary">Verify Your Mobile Number</h5>
                                        <p class="text-muted">
                                            Enter the verification code sent to your WhatsApp number.
                                            for <strong>{{ $clinic->name }}</strong>.
                                            The code is valid for {{ $expiryMinutes }} minutes.
                                        </p>
                                    </div>

                                    @if (session('success'))
                                        <div class="alert alert-success">{{ session('success') }}</div>
                                    @endif
                                    @if (session('error'))
                                        <div class="alert alert-danger">{{ session('error') }}</div>
                                    @endif

                                    <form method="POST" action="{{ route('clinic.register.verify.submit') }}"
                                        autocomplete="off">
                                        @csrf
                                        <div class="mb-3">
                                            <label class="form-label" for="otp">Verification Code</label>
                                            <input type="text" id="otp" name="otp" inputmode="numeric"
                                                maxlength="{{ config('subscription.otp.length') }}"
                                                oninput="this.value = this.value.replace(/\D/g, '')"
                                                class="form-control form-control-lg text-center @error('otp') is-invalid @enderror"
                                                style="letter-spacing: 8px;" placeholder="------" required autofocus>
                                            @error('otp')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <button class="btn btn-primary w-100" type="submit">Verify</button>
                                    </form>

                                    <form method="POST" action="{{ route('clinic.register.resend') }}"
                                        class="mt-3 text-center">
                                        @csrf
                                        <span class="text-muted">Didn't receive the code?</span>
                                        <button type="submit" id="resend-btn"
                                            class="btn btn-link p-0 align-baseline">Resend OTP</button>
                                        <span id="resend-timer" class="text-muted"></span>
                                    </form>

                                    <div class="mt-3 text-center">
                                        <a href="{{ route('clinic.register') }}" class="text-muted">Change registration
                                            details</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <footer class="footer">
                <div class="container">
                    <div class="text-center">
                        <p class="mb-0 text-muted">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <script>
        // Visual countdown only - the server enforces the real resend cooldown.
        (function() {
            var seconds = {{ (int) $cooldown }};
            var btn = document.getElementById('resend-btn');
            var timer = document.getElementById('resend-timer');
            btn.disabled = true;
            var tick = setInterval(function() {
                seconds--;
                timer.textContent = seconds > 0 ? '(' + seconds + 's)' : '';
                if (seconds <= 0) {
                    btn.disabled = false;
                    clearInterval(tick);
                }
            }, 1000);
        })();
    </script>
@endsection
