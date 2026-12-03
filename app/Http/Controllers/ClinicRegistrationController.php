<?php

namespace App\Http\Controllers;

use App\Mail\ClinicRegistrationConfirmationMail;
use App\Models\Clinic;
use App\Models\ClinicCaseCounters;
use App\Models\ClinicSubscription;
use App\Models\ClinicTermsAcceptance;
use App\Models\LegalDocument;
use App\Models\Plan;
use App\Models\User;
use App\Services\IndianStates;
use App\Services\SettingsService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use App\Services\Otp\OtpException;
use App\Services\Otp\OtpService;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class ClinicRegistrationController extends Controller
{
    private const SESSION_KEY = 'registration_clinic_id';

    private OtpService $otp;
    private SubscriptionService $subscriptions;

    public function __construct(OtpService $otp, SubscriptionService $subscriptions)
    {
        $this->otp = $otp;
        $this->subscriptions = $subscriptions;
    }

    /**
     * Registration form, shown in the website design. Visitors arrive here from
     * "Days Free Trial" and from the "Choose plan" buttons on /plans (?plan=ID).
     */
    public function create(Request $request)
    {
        $plans = $this->registrationPlans();
        $selected = (string) $request->query('plan', 'trial');
        if ($selected !== 'trial' && !$plans->firstWhere('plan_id', (int) $selected)) {
            $selected = 'trial';
        }

        return view('website.auth.register', [
            'plans' => $plans,
            'selectedPlan' => $selected,
            'terms' => LegalDocument::current(LegalDocument::TYPE_TERMS),
            'states' => IndianStates::names(),
            'gstEnabled' => app(SettingsService::class)->gstEnabled(),
        ]);
    }

    /**
     * Paid plans a new clinic can choose on the registration form: active, not yet ended,
     * and (setting) paid plans allowed at registration. ->period = dates the clinic would get.
     */
    private function registrationPlans(): Collection
    {
        if ((string) app(SettingsService::class)->get('allow_paid_plan_at_registration') !== '1') {
            return collect();
        }

        return Plan::purchasable()->orderBy('sort_order')->orderBy('price')->get()
            ->map(function (Plan $plan) {
                $plan->period = $this->subscriptions->periodFor(0, $plan); // 0 = clinic without history
                return $plan;
            })
            ->filter(fn(Plan $plan) => $plan->period !== null)
            ->values();
    }

    public function store(Request $request)
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->email)),
            'mobile_no' => preg_replace('/\D/', '', (string) $request->mobile_no),
        ]);

        // A registration that was started but never verified can be submitted again
        // (e.g. wrong email typed). It is updated instead of creating a duplicate.
        $pending = Clinic::where('is_verified', 0)
            ->where('registration_source', 'self')
            ->where(function ($query) use ($request) {
                $query->where('mobile_no', $request->mobile_no)->orWhere('email', $request->email);
            })
            ->first();

        $pendingClinicId = optional($pending)->clinic_id;
        $pendingUserId = optional($pending)->user_id;

        $request->validate([
            'name' => 'required|string|max:100',
            'doctor_name' => 'required|string|max:100',
            'mobile_no' => [
                'required',
                'digits:10',
                Rule::unique('clinic', 'mobile_no')->ignore($pendingClinicId, 'clinic_id'),
                Rule::unique('users', 'mobile_number')->ignore($pendingUserId),
            ],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('clinic', 'email')->ignore($pendingClinicId, 'clinic_id'),
                Rule::unique('users', 'email')->ignore($pendingUserId),
            ],
            'address' => 'required|string|max:255',
            'state' => 'required|string|max:100',
            'city' => 'required|string|max:100',
            'password' => 'required|string|min:8|max:50|confirmed',
            'terms' => 'accepted',
            'plan_choice' => ['nullable', function ($attribute, $value, $fail) {
                if ($value === null || $value === '' || $value === 'trial') {
                    return;
                }
                if (!$this->registrationPlans()->firstWhere('plan_id', (int) $value)) {
                    $fail('The selected plan is no longer available. Please choose another plan.');
                }
            }],
        ], [
            'mobile_no.unique' => 'This mobile number is already registered. Please login instead.',
            'mobile_no.digits' => 'Mobile number must be 10 digits.',
            'email.unique' => 'This email address is already registered. Please login instead.',
            'terms.accepted' => 'Please accept the Terms & Conditions to continue.',
        ]);

        $planChoice = (string) $request->input('plan_choice', 'trial');
        $isPaid = $planChoice !== '' && $planChoice !== 'trial';
        $terms = LegalDocument::current(LegalDocument::TYPE_TERMS);

        try {
            $clinic = DB::transaction(function () use ($request, $pending, $isPaid, $planChoice, $terms) {
                $password = Hash::make($request->password);

                $userData = [
                    'name' => $request->name,
                    'email' => $request->email,
                    'address' => $request->address,
                    'mobile_number' => $request->mobile_no,
                    'password' => $password,
                    'role_id' => 2,      // clinic admin, same as clinics created by the Super Admin
                    'status' => 0,       // enabled after OTP verification
                ];

                $clinicData = [
                    'name' => $request->name,
                    'doctor' => $request->doctor_name,
                    'mobile_no' => $request->mobile_no,
                    'email' => $request->email,
                    'address' => $request->address,
                    'state' => $request->state,
                    'city' => $request->city,
                    'password' => $password,
                    'iStatus' => 0,      // enabled after OTP verification
                    'is_verified' => 0,
                    'registration_source' => 'self',
                    'strIP' => $request->ip(),
                    // Plan chosen on the form. Trial: activated after OTP. Paid: paid after the first login.
                    'registration_plan_type' => $isPaid ? 'paid' : 'trial',
                    'registration_plan_id' => $isPaid ? (int) $planChoice : null,
                    'terms_accepted_at' => now(),
                    'terms_version' => optional($terms)->version,
                ];

                if ($pending) {
                    $pending->update($clinicData);
                    User::where('id', $pending->user_id)->update($userData);
                    $this->recordTermsAcceptance($pending, $terms, $request);
                    return $pending->fresh();
                }

                // Same steps as ClinicController@store (admin "Add Clinic").
                $user = User::create($userData);
                $clinic = Clinic::create($clinicData + ['user_id' => $user->id]);
                $user->clinic_id = $clinic->clinic_id;
                $user->save();

                ClinicCaseCounters::create([
                    'clinic_id' => $clinic->clinic_id,
                    'last_number' => 1,
                ]);

                $this->recordTermsAcceptance($clinic, $terms, $request);

                return $clinic;
            });
        } catch (\Throwable $th) {
            Log::error('Clinic registration failed', ['error' => $th->getMessage()]);

            return back()->withInput($request->except('password', 'password_confirmation'))
                ->with('error', 'Registration could not be completed. Please try again.');
        }

        // Regenerate session ID for new registration
        $request->session()->regenerate();

        // Store current registration clinic ID
        $request->session()->put(
            self::SESSION_KEY,
            $clinic->clinic_id
        );

        // Send OTP and redirect
        return $this->sendOtpAndRedirect($clinic);
    }

    public function showVerify(Request $request)
    {
        $clinic = $this->pendingClinic($request);

        if (!$clinic) {
            return redirect()
                ->route('clinic.register')
                ->with('error', 'Please register first.');
        }

        $mobile = preg_replace('/\D/', '', (string) $clinic->mobile_no);

        $maskedMobile = '+91 ' . substr($mobile, -10, 2)
            . '******' . substr($mobile, -2);

        return view('website.auth.verify', [
            'clinic' => $clinic,
            'maskedEmail' => $this->maskEmail($clinic->email),
            'maskedMobile' => $maskedMobile,
            'expiryMinutes' => config('subscription.otp.expiry_minutes'),
            'cooldown' => config('subscription.otp.resend_cooldown_seconds'),
            'otpLength' => (int) config('subscription.otp.length', 6),
        ]);
    }

    public function verify(Request $request)
    {
        $clinic = $this->pendingClinic($request);

        if (!$clinic) {
            return redirect()->route('clinic.register')->with('error', 'Your session has expired. Please register again.');
        }

        $request->validate([
            'otp' => 'required|digits:' . config('subscription.otp.length', 6),
        ], [
            'otp.digits' => 'Please enter the ' . config('subscription.otp.length', 6) . '-digit OTP.',
        ]);

        try {
            $this->otp->verify($clinic, $request->otp);
        } catch (OtpException $e) {
            return back()->with('error', $e->getMessage());
        }

        $subscription = DB::transaction(function () use ($clinic) {
            $clinic->update([
                'is_verified' => 1,
                'email_verified_at' => now(),
                'iStatus' => 1,
            ]);

            User::where('id', $clinic->user_id)->update(['status' => 1]);

            // Paid plan chosen: no trial; after login the clinic is taken to the payment page
            // with that plan selected (CheckClinicSubscription middleware).
            if ($clinic->registration_plan_type === 'paid' && $clinic->registration_plan_id) {
                return null;
            }

            return $this->subscriptions->startTrial($clinic);
        });

        $request->session()->forget(self::SESSION_KEY);
        $clinic->refresh();

        $this->sendConfirmationEmail($clinic, $subscription);

        $message = $subscription
            ? 'Email verified successfully. Your ' . $subscription->duration_days . '-day free trial is active until '
            . $subscription->end_date->format('d-m-Y') . '. Please login to continue.'
            : 'Email verified successfully. Please login to complete the payment for '
            . (optional($clinic->registrationPlan)->name ?: 'your plan') . '.';

        return redirect()->route('website.login')->withInput(['mobile_no' => $clinic->mobile_no])
            ->with('success', $message);
    }

    /**
     * Store exactly which Terms & Conditions the clinic accepted: version, date/time,
     * IP and a full copy of the text (plus its SHA-256 hash).
     */
    private function recordTermsAcceptance(Clinic $clinic, ?LegalDocument $terms, Request $request): void
    {
        ClinicTermsAcceptance::create([
            'clinic_id' => $clinic->clinic_id,
            'legal_document_id' => optional($terms)->legal_document_id,
            'document_type' => LegalDocument::TYPE_TERMS,
            'version' => $terms ? $terms->version : 'n/a',
            'title' => $terms ? $terms->title : 'Terms & Conditions',
            'content_snapshot' => $terms ? $terms->content : '',
            'content_hash' => $terms ? $terms->contentHash() : hash('sha256', ''),
            'accepted_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
        ]);
    }

    /** Registration confirmation with the accepted Terms & Conditions (in the body and as a PDF). */
    private function sendConfirmationEmail(Clinic $clinic, ?ClinicSubscription $subscription): void
    {
        $acceptance = ClinicTermsAcceptance::where('clinic_id', $clinic->clinic_id)
            ->where('document_type', LegalDocument::TYPE_TERMS)
            ->latest('id')
            ->first();

        try {
            Mail::to($clinic->email)->send(new ClinicRegistrationConfirmationMail($clinic, $subscription, $acceptance));
            if ($acceptance) {
                $acceptance->update(['emailed_at' => now()]);
            }
        } catch (\Throwable $e) {
            Log::warning('Registration confirmation email failed', ['clinic_id' => $clinic->clinic_id, 'error' => $e->getMessage()]);
        }
    }

    public function resend(Request $request)
    {
        $clinic = $this->pendingClinic($request);

        if (!$clinic) {
            return redirect()->route('clinic.register')->with('error', 'Your session has expired. Please register again.');
        }

        return $this->sendOtpAndRedirect($clinic);
    }

    /**
     * Used by the clinic login when an unverified clinic tries to sign in.
     */
    public static function startVerificationFor(Request $request, Clinic $clinic)
    {
        $request->session()->put(self::SESSION_KEY, $clinic->clinic_id);

        return app(self::class)->sendOtpAndRedirect($clinic);
    }

    private function sendOtpAndRedirect(Clinic $clinic)
    {
        try {
            $destination = $this->otp->send($clinic);

            $message = 'We have sent a verification code to your WhatsApp number.';

            return redirect()
                ->route('clinic.register.verify')
                ->with('success', $message);
        } catch (OtpException $e) {

            return redirect()
                ->route('clinic.register.verify')
                ->with('error', $e->getMessage());
        } catch (\Throwable $e) {

            Log::error('Clinic WhatsApp OTP failed', [
                'clinic_id' => $clinic->clinic_id,
                'error' => $e->getMessage()
            ]);

            return redirect()
                ->route('clinic.register.verify')
                ->with(
                    'error',
                    'We could not send the WhatsApp OTP. Please click Resend code.'
                );
        }
    }

    private function pendingClinic(Request $request): ?Clinic
    {
        $clinicId = $request->session()->get(self::SESSION_KEY);

        if (!$clinicId) {
            return null;
        }

        return Clinic::where('clinic_id', $clinicId)->where('is_verified', 0)->first();
    }

    private function maskEmail(?string $email): string
    {
        if (!$email || strpos($email, '@') === false) {
            return (string) $email;
        }

        [$name, $domain] = explode('@', $email, 2);
        $visible = mb_substr($name, 0, min(2, mb_strlen($name)));

        return $visible . str_repeat('*', max(mb_strlen($name) - 2, 1)) . '@' . $domain;
    }
}
