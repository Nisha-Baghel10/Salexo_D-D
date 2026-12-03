<?php

namespace App\Services\Otp;

use App\Models\Clinic;
use App\Models\ClinicOtpVerification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;

/**
 * Generates, delivers and verifies one-time passwords for clinics.
 *
 * - Only a hash of the OTP is stored.
 * - Each OTP expires after config('subscription.otp.expiry_minutes').
 * - Each OTP allows config('subscription.otp.max_attempts') wrong tries.
 * - A new OTP cannot be requested within the resend cooldown.
 * - Sending a new OTP invalidates every earlier unused OTP.
 */
class OtpService
{
    public const PURPOSE_REGISTRATION = 'registration';

    /**
     * Resolve the delivery channel configured in .env (OTP_CHANNEL).
     */
    public function channel(?string $name = null): OtpChannel
    {
        $name = $name ?: config('subscription.otp.channel', 'email');

        switch ($name) {
            case 'email':
                return new EmailOtpChannel();

            case 'whatsapp':
                return new WhatsappOtpChannel();

            default:
                throw new InvalidArgumentException(
                    "OTP channel [{$name}] is not supported."
                );
        }
    }

    /**
     * Create a new OTP and deliver it. Returns the channel's destination
     * (e.g. the email address) so it can be shown to the user.
     *
     * @throws OtpException when a resend is requested too early
     */
    public function send(Clinic $clinic, string $purpose = self::PURPOSE_REGISTRATION): string
    {
        $channel = $this->channel();
        $cooldown = (int) config('subscription.otp.resend_cooldown_seconds', 60);
        $expiryMinutes = (int) config('subscription.otp.expiry_minutes', 10);

        $last = ClinicOtpVerification::where('clinic_id', $clinic->clinic_id)
            ->where('purpose', $purpose)
            ->latest('id')
            ->first();

        if ($last && $last->created_at->diffInSeconds(now()) < $cooldown) {
            $wait = $cooldown - $last->created_at->diffInSeconds(now());
            throw new OtpException("Please wait {$wait} seconds before requesting a new OTP.");
        }

        $otp = $this->generateCode();

        $record = DB::transaction(function () use ($clinic, $purpose, $channel, $otp, $expiryMinutes) {
            // Older unused OTPs can no longer be used.
            ClinicOtpVerification::where('clinic_id', $clinic->clinic_id)
                ->where('purpose', $purpose)
                ->whereNull('verified_at')
                ->where('expires_at', '>', now())
                ->update(['expires_at' => now()]);

            return ClinicOtpVerification::create([
                'clinic_id' => $clinic->clinic_id,
                'channel' => $channel->name(),
                'destination' => $channel->destination($clinic),
                'purpose' => $purpose,
                'otp_hash' => Hash::make($otp),
                'attempts' => 0,
                'expires_at' => now()->addMinutes($expiryMinutes),
                'strIP' => request()->ip(),
            ]);
        });

        try {
            $channel->send($clinic, $otp, $expiryMinutes);
        } catch (\Throwable $e) {
            // Delivery failed: remove the record so the cooldown does not block a retry.
            $record->delete();
            throw $e;
        }

        return $record->destination;
    }

    /**
     * Check the OTP entered by the user. Returns true on success.
     *
     * @throws OtpException with a user-friendly message on failure
     */
    public function verify(Clinic $clinic, string $code, string $purpose = self::PURPOSE_REGISTRATION): bool
    {
        $maxAttempts = (int) config('subscription.otp.max_attempts', 5);

        // The result is returned from the transaction (instead of throwing inside it)
        // so the attempt counter is saved even when the code is wrong.
        $error = DB::transaction(function () use ($clinic, $code, $purpose, $maxAttempts) {
            $record = ClinicOtpVerification::where('clinic_id', $clinic->clinic_id)
                ->where('purpose', $purpose)
                ->whereNull('verified_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (!$record) {
                return 'No OTP found. Please request a new OTP.';
            }
            if ($record->isExpired()) {
                return 'This OTP has expired. Please request a new OTP.';
            }
            if ($record->attempts >= $maxAttempts) {
                return 'Too many wrong attempts. Please request a new OTP.';
            }

            $record->increment('attempts');

            if (!Hash::check($code, $record->otp_hash)) {
                $left = $maxAttempts - $record->attempts;
                return $left > 0
                    ? "Invalid OTP. {$left} attempt(s) left."
                    : 'Too many wrong attempts. Please request a new OTP.';
            }

            $record->update(['verified_at' => now()]);

            return null;
        });

        if ($error !== null) {
            throw new OtpException($error);
        }

        return true;
    }

    private function generateCode(): string
    {
        $length = (int) config('subscription.otp.length', 6);

        return str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);
    }
}
