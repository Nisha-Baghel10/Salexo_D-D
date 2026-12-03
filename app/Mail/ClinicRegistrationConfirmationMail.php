<?php

namespace App\Mail;

use App\Models\Clinic;
use App\Models\ClinicSubscription;
use App\Models\ClinicTermsAcceptance;
use App\Services\SettingsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Sent after the registration OTP is verified. Contains the account details,
 * the selected plan / trial dates and the exact Terms & Conditions version the
 * clinic accepted (in the email and as a PDF attachment).
 */
class ClinicRegistrationConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public Clinic $clinic;
    public ?ClinicSubscription $subscription;
    public ?ClinicTermsAcceptance $acceptance;

    public function __construct(Clinic $clinic, ?ClinicSubscription $subscription, ?ClinicTermsAcceptance $acceptance)
    {
        $this->clinic = $clinic;
        $this->subscription = $subscription;
        $this->acceptance = $acceptance;
    }

    public function build()
    {
        $company = app(SettingsService::class)->get('company_name') ?: config('app.name');
        $data = [
            'clinic' => $this->clinic,
            'subscription' => $this->subscription,
            'acceptance' => $this->acceptance,
            'plan' => $this->clinic->registrationPlan,
            'company' => $company,
            'loginUrl' => route('website.login'),
        ];

        $mail = $this->subject('Welcome to ' . $company . ' - registration confirmed')
            ->view('emails.registration_confirmation', $data);

        if ($this->acceptance && $this->acceptance->content_snapshot !== '') {
            $pdf = Pdf::loadView('pdf.accepted_terms', $data)->setPaper('a4')->output();
            $mail->attachData($pdf, 'Accepted-Terms-v' . preg_replace('/[^A-Za-z0-9.]+/', '-', $this->acceptance->version) . '.pdf', [
                'mime' => 'application/pdf',
            ]);
        }

        return $mail;
    }
}
