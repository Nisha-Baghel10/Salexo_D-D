<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Mail\DemoRequestMail;
use App\Models\DemoFormField;
use App\Models\DemoRequest;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * "Request a Demo" popup (public/website/js/demo-request.js), on every website page.
 *
 * Step 1  sendOtp(): validate the visitor's details against the fields configured in
 *         Super Admin → Request a Demo → Form Fields, store the request (unverified)
 *         and email a 6-digit OTP. Returns a random token the popup sends back.
 * Step 2  verify():  check the OTP. Only now is the request marked verified/submitted
 *         and shown as a real lead in the Super Admin list.
 *
 * Protection: only the OTP hash is stored, 10-minute expiry, 5 wrong tries,
 * 60-second resend cooldown, max 5 OTPs per request, and route throttling.
 */
class DemoRequestController extends Controller
{
    private const MAX_SENDS = 5;
    /** Codes one email address can receive per hour, across all requests (stops inbox flooding). */
    private const MAX_PER_EMAIL_PER_HOUR = 5;

    public function sendOtp(Request $request)
    {
        $fields = DemoFormField::active()->get();

        $rules = ['token' => 'nullable|string|alpha_num|size:64', 'source_page' => 'nullable|string|max:255'];
        $attributes = [];
        foreach ($fields as $field) {
            $rules[$field->field_key] = $field->rules();
            $attributes[$field->field_key] = strtolower($field->label);
        }
        // name / email / mobile are always required, even if a field row was edited by mistake
        $rules['name'] = $rules['name'] ?? ['required', 'string', 'min:2', 'max:100'];
        $rules['email'] = $rules['email'] ?? ['required', 'email:rfc', 'max:150'];
        $rules['mobile'] = $rules['mobile'] ?? ['required', 'regex:/^[6-9][0-9]{9}$/'];

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'mobile' => preg_replace('/\D/', '', (string) $request->input('mobile')),
        ]);

        $data = $request->validate($rules, [
            'mobile.regex' => 'Please enter a valid 10-digit mobile number.',
            'name.min' => 'Please enter your full name.',
        ], $attributes);

        $demo = $request->filled('token')
            ? DemoRequest::where('request_token', $data['token'])->where('is_email_verified', 0)->first()
            : null;

        if ($demo && $demo->otp_sent_at) {
            $cooldown = (int) config('subscription.otp.resend_cooldown_seconds', 60);
            $elapsed = $demo->otp_sent_at->diffInSeconds(now());
            if ($elapsed < $cooldown) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please wait ' . ($cooldown - $elapsed) . ' seconds before requesting a new code.',
                ], 429);
            }
            if ($demo->otp_send_count >= self::MAX_SENDS) {
                return response()->json([
                    'success' => false,
                    'message' => 'Too many codes requested. Please close the form and start again.',
                ], 429);
            }
        }

        $recentForEmail = DemoRequest::where('email', $data['email'])
            ->where('otp_sent_at', '>=', now()->subHour())
            ->sum('otp_send_count');
        if ($recentForEmail >= self::MAX_PER_EMAIL_PER_HOUR) {
            return response()->json([
                'success' => false,
                'message' => 'Too many verification codes were sent to this email. Please try again in an hour.',
            ], 429);
        }

        $extra = [];
        foreach ($fields as $field) {
            if (!in_array($field->field_key, DemoFormField::SYSTEM_FIELDS, true) && isset($data[$field->field_key])) {
                $extra[$field->field_key] = ['label' => $field->label, 'value' => (string) $data[$field->field_key]];
            }
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiry = (int) config('subscription.otp.expiry_minutes', 10);

        $demo = DB::transaction(function () use ($demo, $data, $extra, $otp, $expiry, $request) {
            $demo = $demo ?: new DemoRequest(['request_token' => Str::random(64), 'status' => 'pending']);
            $demo->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'mobile' => $data['mobile'],
                'clinic_name' => $data['clinic_name'] ?? null,
                'message' => $data['message'] ?? null,
                'extra_fields' => $extra ?: null,
                'otp_hash' => Hash::make($otp),
                'otp_sent_at' => now(),
                'otp_expires_at' => now()->addMinutes($expiry),
                'otp_attempts' => 0,
                'otp_send_count' => (int) $demo->otp_send_count + 1,
                'source_page' => $data['source_page'] ?? null,
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            ]);
            $demo->save();

            return $demo;
        });

        try {
            Mail::to($demo->email)->send(new DemoRequestMail('otp', $demo, ['otp' => $otp, 'expiryMinutes' => $expiry]));
        } catch (\Throwable $e) {
            Log::error('Demo request OTP email failed', ['demo_request_id' => $demo->demo_request_id, 'error' => $e->getMessage()]);
            // Let the visitor retry straight away.
            $demo->forceFill(['otp_sent_at' => null, 'otp_hash' => null])->save();

            return response()->json([
                'success' => false,
                'token' => $demo->request_token,
                'message' => 'We could not send the verification email right now. Please try again in a minute.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'token' => $demo->request_token,
            'message' => 'We have sent a 6-digit code to your email.',
        ]);
    }

    public function verify(Request $request)
    {
        $data = $request->validate([
            'token' => 'required|string|alpha_num|size:64',
            'otp' => 'required|digits:6',
        ], ['otp.digits' => 'Please enter the 6-digit code.']);

        $maxAttempts = (int) config('subscription.otp.max_attempts', 5);

        $result = DB::transaction(function () use ($data, $maxAttempts) {
            $demo = DemoRequest::where('request_token', $data['token'])->lockForUpdate()->first();

            if (!$demo) {
                return ['error' => 'This request was not found. Please fill in the form again.', 'status' => 404];
            }
            if ($demo->is_email_verified) {
                return ['demo' => $demo, 'already' => true];
            }
            if (!$demo->otp_hash || !$demo->otp_expires_at || $demo->otp_expires_at->isPast()) {
                return ['error' => 'This code has expired. Please click "Resend code".', 'status' => 422];
            }
            if ($demo->otp_attempts >= $maxAttempts) {
                return ['error' => 'Too many wrong attempts. Please click "Resend code".', 'status' => 422];
            }

            $demo->increment('otp_attempts');

            if (!Hash::check($data['otp'], $demo->otp_hash)) {
                $left = $maxAttempts - $demo->otp_attempts;

                return ['error' => $left > 0 ? "Invalid code. {$left} attempt(s) left." : 'Too many wrong attempts. Please click "Resend code".', 'status' => 422];
            }

            $demo->forceFill([
                'is_email_verified' => 1,
                'email_verified_at' => now(),
                'submitted_at' => now(),
                'otp_hash' => null,
            ])->save();

            return ['demo' => $demo, 'already' => false];
        });

        if (isset($result['error'])) {
            return response()->json(['success' => false, 'message' => $result['error']], $result['status']);
        }

        if (!$result['already']) {
            $this->notify($result['demo']);
        }

        return response()->json(['success' => true, 'message' => 'Your demo request is confirmed.']);
    }

    private function notify(DemoRequest $demo): void
    {
        $settings = app(SettingsService::class);

        try {
            Mail::to($demo->email)->send(new DemoRequestMail('confirmation', $demo, ['contactWithin' => $settings->get('demo_contact_within')]));
        } catch (\Throwable $e) {
            Log::warning('Demo request confirmation email failed', ['demo_request_id' => $demo->demo_request_id, 'error' => $e->getMessage()]);
        }

        $adminEmail = $settings->get('demo_notify_email') ?: $settings->get('company_email');
        if ($adminEmail) {
            try {
                Mail::to($adminEmail)->send(new DemoRequestMail('admin', $demo));
            } catch (\Throwable $e) {
                Log::warning('Demo request admin notification failed', ['demo_request_id' => $demo->demo_request_id, 'error' => $e->getMessage()]);
            }
        }
    }
}
