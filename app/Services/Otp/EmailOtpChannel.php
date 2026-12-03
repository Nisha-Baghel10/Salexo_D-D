<?php

namespace App\Services\Otp;

use App\Mail\ClinicOtpMail;
use App\Models\Clinic;
use Illuminate\Support\Facades\Mail;

class EmailOtpChannel implements OtpChannel
{
    public function name(): string
    {
        return 'email';
    }

    public function destination(Clinic $clinic): string
    {
        return (string) $clinic->email;
    }

    public function send(Clinic $clinic, string $otp, int $expiryMinutes): void
    {
        // Sent immediately (not queued) so the clinic can enter the OTP straight away
        // and any SMTP error is reported on the registration screen.
        Mail::to($this->destination($clinic))->send(new ClinicOtpMail($clinic, $otp, $expiryMinutes));
    }
}
