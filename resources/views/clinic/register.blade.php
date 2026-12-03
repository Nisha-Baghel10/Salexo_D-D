@extends('auth.layouts.app')

@section('title', 'Clinic Registration')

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
                        <div class="col-md-10 col-lg-8 col-xl-7">
                            <div class="card mt-4">
                                <div class="card-body p-4">
                                    <div class="text-center mt-2">
                                        <h5 class="text-primary">Register Your Clinic</h5>
                                        <p class="text-muted mb-0">
                                            Start with a {{ config('subscription.trial_days') }}-day free trial.
                                            We will email you a code to verify your account.
                                        </p>
                                    </div>

                                    @if (session('error'))
                                        <div class="alert alert-danger mt-3 mb-0">{{ session('error') }}</div>
                                    @endif

                                    <div class="p-2 mt-4">
                                        <form method="POST" action="{{ route('clinic.register.store') }}" autocomplete="off">
                                            @csrf
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label" for="name">Clinic Name <span class="text-danger">*</span></label>
                                                    <input type="text" id="name" name="name" maxlength="100"
                                                        class="form-control @error('name') is-invalid @enderror"
                                                        value="{{ old('name') }}" placeholder="Enter Clinic Name" required>
                                                    @error('name')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>

                                                <div class="col-md-6">
                                                    <label class="form-label" for="doctor_name">Owner / Doctor Name <span class="text-danger">*</span></label>
                                                    <input type="text" id="doctor_name" name="doctor_name" maxlength="100"
                                                        class="form-control @error('doctor_name') is-invalid @enderror"
                                                        value="{{ old('doctor_name') }}" placeholder="Enter Doctor Name" required>
                                                    @error('doctor_name')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>

                                                <div class="col-md-6">
                                                    <label class="form-label" for="mobile_no">Mobile Number <span class="text-danger">*</span></label>
                                                    <input type="text" id="mobile_no" name="mobile_no" maxlength="10" minlength="10"
                                                        inputmode="numeric" oninput="this.value = this.value.replace(/\D/g, '')"
                                                        class="form-control @error('mobile_no') is-invalid @enderror"
                                                        value="{{ old('mobile_no') }}" placeholder="10-digit mobile number" required>
                                                    <small class="text-muted">You will use this number to login.</small>
                                                    @error('mobile_no')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>

                                                <div class="col-md-6">
                                                    <label class="form-label" for="email">Email Address <span class="text-danger">*</span></label>
                                                    <input type="email" id="email" name="email" maxlength="150"
                                                        class="form-control @error('email') is-invalid @enderror"
                                                        value="{{ old('email') }}" placeholder="name@example.com" required>
                                                    <small class="text-muted">The verification code is sent here.</small>
                                                    @error('email')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>

                                                <div class="col-12">
                                                    <label class="form-label" for="address">Address <span class="text-danger">*</span></label>
                                                    <textarea id="address" name="address" rows="2" maxlength="255"
                                                        class="form-control @error('address') is-invalid @enderror"
                                                        placeholder="Clinic Address" required>{{ old('address') }}</textarea>
                                                    @error('address')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>

                                                <div class="col-md-6">
                                                    <label class="form-label" for="state">State <span class="text-danger">*</span></label>
                                                    <input type="text" id="state" name="state" maxlength="100"
                                                        class="form-control @error('state') is-invalid @enderror"
                                                        value="{{ old('state') }}" placeholder="State" required>
                                                    @error('state')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>

                                                <div class="col-md-6">
                                                    <label class="form-label" for="city">City <span class="text-danger">*</span></label>
                                                    <input type="text" id="city" name="city" maxlength="100"
                                                        class="form-control @error('city') is-invalid @enderror"
                                                        value="{{ old('city') }}" placeholder="City" required>
                                                    @error('city')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>

                                                <div class="col-md-6">
                                                    <label class="form-label" for="password">Password <span class="text-danger">*</span></label>
                                                    <input type="password" id="password" name="password" minlength="8" maxlength="50"
                                                        class="form-control @error('password') is-invalid @enderror"
                                                        placeholder="Minimum 8 characters" required autocomplete="new-password">
                                                    @error('password')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>

                                                <div class="col-md-6">
                                                    <label class="form-label" for="password_confirmation">Confirm Password <span class="text-danger">*</span></label>
                                                    <input type="password" id="password_confirmation" name="password_confirmation"
                                                        minlength="8" maxlength="50" class="form-control"
                                                        placeholder="Re-enter password" required autocomplete="new-password">
                                                </div>

                                                <div class="col-12">
                                                    <div class="form-check">
                                                        <input class="form-check-input @error('terms') is-invalid @enderror"
                                                            type="checkbox" value="1" id="terms" name="terms"
                                                            {{ old('terms') ? 'checked' : '' }} required>
                                                        <label class="form-check-label" for="terms">
                                                            I confirm the details above are correct and agree to the terms of use.
                                                        </label>
                                                        @error('terms')
                                                            <div class="invalid-feedback">{{ $message }}</div>
                                                        @enderror
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="mt-4">
                                                <button class="btn btn-primary w-100" type="submit">Register &amp; Send OTP</button>
                                            </div>
                                        </form>
                                    </div>

                                    <div class="mt-3 text-center">
                                        <p class="mb-0">Already registered?
                                            <a href="{{ route('ClinicLogin') }}" class="fw-semibold text-primary text-decoration-underline">Login</a>
                                        </p>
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
@endsection
