{{-- Email OTP step of the existing registration (ClinicRegistrationController@showVerify / verify / resend) --}}
@extends('website.layouts.app')

@section('title', 'Verify your WhatsApp — ' . ($site['company_name'] ?: 'Salexo'))
@section('hide_trial_pill', '1')
@section('inline_errors', '1')

@section('content')
    <div class="auth-page">
        <div class="auth-visual">
            <canvas id="auth-canvas" aria-hidden="true"></canvas>
            <div class="auth-copy" data-reveal>
                <span class="eyebrow on-dark"><span class="dot">✉</span>One last step</span>
                <h2 class="mt-3">Check your<br>WhatsApp.</h2>
                <p class="mt-3">We sent a {{ $otpLength }}-digit code to <b>{{ $maskedEmail }}</b>. It is valid for
                    {{ $expiryMinutes }} minutes.</p>
            </div>
        </div>
        <div class="auth-form-wrap">
            <div class="auth-card">
                <form method="POST" action="{{ route('clinic.register.verify.submit') }}" id="otp-form" novalidate>
                    @csrf
                    <h1>Verify your WhatsApp</h1>
                    <p class="text-secondary fw-semibold">Enter the code sent to <b>{{ $maskedMobile }}</b> for
                        <b>{{ $clinic->name }}</b>.
                    </p>
                    <input type="hidden" name="otp" id="otp-value">
                    <div class="otp-row" id="otp-row" role="group" aria-label="One-time password">
                        @for ($i = 0; $i < $otpLength; $i++)
                            <input type="text" inputmode="numeric" maxlength="1" aria-label="Digit {{ $i + 1 }}"
                                {!! $i === 0 ? 'autocomplete="one-time-code" autofocus' : 'autocomplete="off"' !!}>
                        @endfor
                    </div>
                    @error('otp')
                        <p class="text-danger fw-bold small">{{ $message }}</p>
                    @enderror
                    <button class="btn-trial w-100 justify-content-center py-3" type="submit" id="verify-btn">
                        <span id="verify-loader" class="spinner-border spinner-border-sm d-none" role="status">
                        </span>
                        <span>Verify &amp; activate</span> <span class="arrow-c">✓</span>
                    </button>
                </form>
                <form method="POST" action="{{ route('clinic.register.resend') }}" class="mt-3 text-center">
                    @csrf
                    <span class="text-secondary fw-semibold">Didn't get it?</span>
                    <button type="submit" class="btn btn-link fw-bold p-0 align-baseline" id="resend-btn">Resend
                        code</button>
                    <span class="text-secondary small" id="resend-timer"></span>
                </form>
                <p class="text-center mt-3 small"><a href="{{ route('clinic.register') }}" class="fw-bold">← Change my
                        details</a></p>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function() {

            var boxes = Array.from(
                document.querySelectorAll('#otp-row input')
            );

            var hidden = document.getElementById('otp-value');
            var form = document.getElementById('otp-form');
            var verifyBtn = document.getElementById('verify-btn');

            var isSubmitting = false;

            function sync() {
                hidden.value = boxes.map(function(b) {
                    return b.value;
                }).join('');
            }

            function fill(from, digits) {

                digits.split('').forEach(function(d, k) {
                    if (boxes[from + k]) {
                        boxes[from + k].value = d;
                    }
                });

                sync();

                boxes[Math.min(
                    from + digits.length,
                    boxes.length - 1
                )].focus();
            }

            boxes.forEach(function(b, i) {

                b.addEventListener('input', function() {

                    var v = b.value.replace(/\D/g, '');

                    if (v.length > 1) {
                        b.value = '';
                        fill(i, v.slice(0, boxes.length - i));
                        return;
                    }

                    b.value = v;

                    sync();

                    if (v && boxes[i + 1]) {
                        boxes[i + 1].focus();
                    }

                    // No automatic form submission
                });

                b.addEventListener('keydown', function(e) {

                    if (e.key === 'Backspace' &&
                        !b.value && boxes[i - 1]) {

                        boxes[i - 1].focus();
                        boxes[i - 1].value = '';

                        sync();

                        e.preventDefault();
                    }
                });

                b.addEventListener('paste', function(e) {

                    e.preventDefault();

                    var v = (
                        e.clipboardData || window.clipboardData
                    ).getData('text').replace(/\D/g, '');

                    if (v) {
                        fill(i, v.slice(0, boxes.length - i));
                    }
                });
            });

            form.addEventListener('submit', function(e) {

                sync();

                if (isSubmitting) {
                    e.preventDefault();
                    return;
                }

                if (hidden.value.length !== boxes.length) {

                    e.preventDefault();

                    var emptyBox = boxes.find(function(b) {
                        return !b.value;
                    });

                    if (emptyBox) {
                        emptyBox.focus();
                    }

                    return;
                }

                isSubmitting = true;

                verifyBtn.disabled = true;

                document.getElementById('verify-loader')
                    .classList.remove('d-none');

                document.getElementById('verify-text')
                    .textContent = 'Verifying...';

                document.getElementById('resend-btn').disabled = true;
            });

            // Resend countdown
            var btn = document.getElementById('resend-btn');
            var timer = document.getElementById('resend-timer');
            var s = {{ (int) $cooldown }};

            btn.disabled = true;

            var t = setInterval(function() {

                s--;

                timer.textContent = s > 0 ? '(' + s + 's)' : '';

                if (s <= 0) {
                    clearInterval(t);

                    if (!isSubmitting) {
                        btn.disabled = false;
                    }
                }

            }, 1000);

            timer.textContent = '(' + s + 's)';

        })();
    </script>
@endpush
