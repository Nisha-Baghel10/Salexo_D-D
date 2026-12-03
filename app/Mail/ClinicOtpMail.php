<?php

namespace App\Mail;

use App\Models\Clinic;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ClinicOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public $clinic;
    public $otp;
    public $expiryMinutes;

    public function __construct(Clinic $clinic, string $otp, int $expiryMinutes)
    {
        $this->clinic = $clinic;
        $this->otp = $otp;
        $this->expiryMinutes = $expiryMinutes;
    }

    public function build()
    {
        // The sender comes from MAIL_FROM_ADDRESS / MAIL_FROM_NAME in .env
        return $this->subject('Your verification code - ' . config('app.name'))
            ->view('emails.clinic_otp');
    }
}
