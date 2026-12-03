<?php

namespace Tests\Feature\Integration;

use App\Mail\ClinicOtpMail;
use App\Mail\ClinicRegistrationConfirmationMail;
use App\Models\Clinic;
use App\Models\ClinicSubscription;
use App\Models\ClinicTermsAcceptance;
use App\Models\LegalDocument;
use Illuminate\Support\Facades\Mail;

class RegistrationTest extends IntegrationTestCase
{
    private function form(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Bright Smile Dental',
            'doctor_name' => 'Dr. Asha Rao',
            'mobile_no' => '9' . random_int(100000000, 999999999),
            'email' => 'asha' . uniqid() . '@example.com',
            'address' => '12 MG Road',
            'state' => 'Gujarat',
            'city' => 'Ahmedabad',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
            'plan_choice' => 'trial',
            'terms' => '1',
        ];
    }

    private function registerAndGetOtp(array $data): array
    {
        $this->post(route('clinic.register.store'), $data)->assertRedirect(route('clinic.register.verify'));
        $otp = null;
        Mail::assertSent(ClinicOtpMail::class, function ($mail) use (&$otp) { $otp = $mail->otp; return true; });
        $clinic = Clinic::where('email', $data['email'])->firstOrFail();

        return [$clinic, $otp];
    }

    public function test_registration_form_shows_plans_trial_and_terms(): void
    {
        $plan = $this->makePlan(['name' => 'Registration Plan']);

        $this->get(route('clinic.register', ['plan' => $plan->plan_id]))->assertOk()
            ->assertSee('Free Trial')->assertSee('Registration Plan')
            ->assertSee('value="' . $plan->plan_id . '" checked', false)
            ->assertSee('Terms version 1.0')->assertSee('name="terms"', false);
    }

    public function test_terms_must_be_accepted(): void
    {
        Mail::fake();
        $this->post(route('clinic.register.store'), $this->form(['terms' => null]))->assertSessionHasErrors('terms');
        Mail::assertNothingSent();
    }

    public function test_free_trial_registration_end_to_end(): void
    {
        Mail::fake();
        $this->setting(['trial_days' => 10]);
        $data = $this->form();

        [$clinic, $otp] = $this->registerAndGetOtp($data);
        $this->assertSame(0, (int) $clinic->is_verified);
        $this->assertSame('trial', $clinic->registration_plan_type);
        $this->assertSame('1.0', $clinic->terms_version);
        $this->assertNotNull($clinic->terms_accepted_at);

        // T&C snapshot stored with hash
        $terms = LegalDocument::current('terms');
        $acceptance = ClinicTermsAcceptance::where('clinic_id', $clinic->clinic_id)->firstOrFail();
        $this->assertSame($terms->legal_document_id, $acceptance->legal_document_id);
        $this->assertSame($terms->content, $acceptance->content_snapshot);
        $this->assertSame($terms->contentHash(), $acceptance->content_hash);

        $this->get(route('clinic.register.verify'))->assertOk()->assertSee('Verify your email');
        $this->post(route('clinic.register.verify.submit'), ['otp' => $otp])->assertRedirect(route('website.login'));

        $clinic->refresh();
        $this->assertSame(1, (int) $clinic->is_verified);
        $trial = ClinicSubscription::where('clinic_id', $clinic->clinic_id)->firstOrFail();
        $this->assertSame('trial', $trial->type);
        $this->assertSame(10, $trial->duration_days);
        $this->assertSame(today()->toDateString(), $trial->start_date->toDateString());
        $this->assertSame(today()->addDays(10)->toDateString(), $trial->end_date->toDateString());
        $this->assertSame($trial->end_date->toDateString(), $clinic->end_date);

        // confirmation email with the accepted terms (+ PDF attachment)
        Mail::assertSent(ClinicRegistrationConfirmationMail::class, function ($mail) use ($data, $acceptance) {
            $mail->build();
            $html = view($mail->view, $mail->buildViewData())->render();
            $this->assertCount(1, $mail->rawAttachments, 'accepted terms PDF attached');
            return $mail->hasTo($data['email']) && $mail->acceptance->id === $acceptance->id
                && str_contains($html, 'Version 1.0') && str_contains($html, 'Acceptance of terms');
        });
        $this->assertNotNull($acceptance->fresh()->emailed_at);

        // Existing login works for the new clinic and lands on the dashboard
        $this->post(route('Loginstore'), ['mobile_no' => $data['mobile_no'], 'password' => $data['password']])->assertRedirect(route('home'));
        $this->get('/home')->assertOk();
    }

    public function test_paid_plan_registration_goes_to_payment_with_plan_selected(): void
    {
        Mail::fake();
        $plan = $this->makePlan(['name' => 'Paid At Signup']);
        $data = $this->form(['plan_choice' => (string) $plan->plan_id]);

        [$clinic, $otp] = $this->registerAndGetOtp($data);
        $this->assertSame('paid', $clinic->registration_plan_type);
        $this->assertSame($plan->plan_id, (int) $clinic->registration_plan_id);

        $this->post(route('clinic.register.verify.submit'), ['otp' => $otp])->assertSessionHas('success');
        $this->assertSame(0, ClinicSubscription::where('clinic_id', $clinic->clinic_id)->count(), 'No trial for a paid-plan registration');

        $this->post(route('Loginstore'), ['mobile_no' => $data['mobile_no'], 'password' => $data['password']]);
        $this->get('/home')->assertRedirect(route('subscription.index'));
        $this->get(route('subscription.index'))->assertOk()
            ->assertSee('value="' . $plan->plan_id . '" checked', false)
            ->assertSee('Start ' . app(\App\Services\SettingsService::class)->trialDays() . '-day free trial');

        // ... and may still switch to the free trial once
        $this->post(route('subscription.start_trial'))->assertRedirect(route('home'));
        $this->assertSame(1, ClinicSubscription::where('clinic_id', $clinic->clinic_id)->where('type', 'trial')->count());
        $this->post(route('subscription.start_trial'))->assertSessionHas('error');
    }

    public function test_unavailable_plan_is_rejected(): void
    {
        Mail::fake();
        $plan = $this->makePlan(['iStatus' => 0]);
        $this->post(route('clinic.register.store'), $this->form(['plan_choice' => (string) $plan->plan_id]))->assertSessionHasErrors('plan_choice');
    }

    public function test_paid_plans_can_be_hidden_from_registration(): void
    {
        $plan = $this->makePlan(['name' => 'Should Not Show']);
        $this->setting(['allow_paid_plan_at_registration' => '0']);
        $this->get(route('clinic.register'))->assertOk()->assertDontSee('Should Not Show');
    }
}
