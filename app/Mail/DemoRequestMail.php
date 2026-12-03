<?php

namespace App\Mail;

use App\Models\DemoRequest;
use App\Services\SettingsService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Request-a-demo emails: "otp" (code to visitor), "confirmation" (to visitor), "admin" (new lead notification). */
class DemoRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $kind;
    public DemoRequest $demo;
    public array $extra;

    public function __construct(string $kind, DemoRequest $demo, array $extra = [])
    {
        $this->kind = $kind;
        $this->demo = $demo;
        $this->extra = $extra;
    }

    public function build()
    {
        $company = app(SettingsService::class)->get('company_name') ?: config('app.name');
        $subjects = [
            'otp' => 'Your demo request verification code - ' . $company,
            'confirmation' => 'Your ' . $company . ' demo request is confirmed',
            'admin' => 'New demo request: ' . $this->demo->name . ($this->demo->clinic_name ? ' (' . $this->demo->clinic_name . ')' : ''),
        ];

        if ($this->kind === 'admin') {
            $this->replyTo($this->demo->email, $this->demo->name);
        }

        return $this->subject($subjects[$this->kind])
            ->view('emails.demo_request', ['kind' => $this->kind, 'demo' => $this->demo, 'company' => $company] + $this->extra);
    }
}
