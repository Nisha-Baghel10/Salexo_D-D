<?php

namespace App\Http\View\Composers;

use App\Models\DemoFormField;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Shared data for every website page (resources/views/website/*):
 * trial length, company contact details, logged-in state and the
 * "Request a Demo" popup configuration.
 */
class WebsiteComposer
{
    private SettingsService $settings;

    public function __construct(SettingsService $settings)
    {
        $this->settings = $settings;
    }

    public function compose(View $view): void
    {
        $view->with($this->data());
    }

    private function data(): array
    {
        // The layout and its partials all match "website.*"; build the data once per request.
        $cached = request()->attributes->get('website_view_data');
        if ($cached !== null) {
            return $cached;
        }

        $trialDays = $this->settings->trialDays();
        $user = Auth::user();

        $data = [
            'trialDays' => $trialDays,
            'site' => [
                'company_name' => $this->settings->get('company_name'),
                'company_email' => $this->settings->get('company_email'),
                'company_phone' => $this->settings->get('company_phone'),
                'support_hours' => $this->settings->get('support_hours'),
            ],
            'websiteUser' => $user ? [
                'name' => $user->name,
                'dashboard' => route('home'), // existing dashboard for Super Admin and clinics
            ] : null,
            'websiteConfig' => [
                'trialDays' => $trialDays,
                'routes' => [
                    'register' => route('clinic.register'),
                    'blog' => route('website.blog'),
                ],
            ],
            'demoConfig' => [
                'sendOtpUrl' => route('website.demo.send'),
                'verifyOtpUrl' => route('website.demo.verify'),
                'otpChannel' => 'email',
                'otpLength' => 6,
                'resendSeconds' => (int) config('subscription.otp.resend_cooldown_seconds', 60),
                'contactWithin' => $this->settings->get('demo_contact_within'),
                'trialDays' => $trialDays,
                'fields' => $this->demoFields(),
            ],
        ];

        request()->attributes->set('website_view_data', $data);

        return $data;
    }

    private function demoFields(): array
    {
        try {
            if (!Schema::hasTable('demo_form_fields')) {
                return [];
            }

            return DemoFormField::active()->get()->map->toWebsiteArray()->values()->all();
        } catch (\Throwable $e) {
            return [];
        }
    }
}
