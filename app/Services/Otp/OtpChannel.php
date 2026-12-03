<?php

namespace App\Services\Otp;

use App\Models\Clinic;

/**
 * A way of delivering an OTP to a clinic (email today, WhatsApp later).
 *
 * To add WhatsApp:
 *   1. Create App\Services\Otp\WhatsappOtpChannel implementing this interface
 *      (name() returns 'whatsapp', destination() returns $clinic->mobile_no,
 *      send() calls your WhatsApp provider).
 *   2. Register it in OtpService::channel().
 *   3. Set OTP_CHANNEL=whatsapp in .env.
 */
interface OtpChannel
{
    /** Short channel name stored in clinic_otp_verifications.channel */
    public function name(): string;

    /** Address the OTP goes to (email, phone number ...) */
    public function destination(Clinic $clinic): string;

    /**
     * Deliver the OTP. Must throw an exception if delivery fails.
     */
    public function send(Clinic $clinic, string $otp, int $expiryMinutes): void;
}
