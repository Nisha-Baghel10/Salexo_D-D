<?php

namespace Tests\Feature\Integration;

use App\Mail\DemoRequestMail;
use App\Models\DemoFormField;
use App\Models\DemoRequest;
use Illuminate\Support\Facades\Mail;

class DemoRequestTest extends IntegrationTestCase
{
    private function details(array $o = []): array
    {
        return $o + ['name' => 'Dr. Kiran', 'email' => 'kiran' . uniqid() . '@example.com', 'mobile' => '9876543210',
            'clinic_name' => 'Kiran Dental', 'message' => 'Two chairs', 'source_page' => '/plans'];
    }

    private function sentOtp(): string
    {
        $otp = null;
        Mail::assertSent(DemoRequestMail::class, function ($m) use (&$otp) {
            if ($m->kind === 'otp') { $otp = $m->extra['otp']; }
            return true;
        });

        return $otp;
    }

    public function test_request_is_only_submitted_after_otp_verification(): void
    {
        Mail::fake();
        $res = $this->postJson(route('website.demo.send'), $this->details())->assertOk()->assertJson(['success' => true]);
        $token = $res->json('token');
        $this->assertSame(64, strlen($token));

        $demo = DemoRequest::where('request_token', $token)->firstOrFail();
        $this->assertSame(0, $demo->is_email_verified);
        $this->assertNull($demo->submitted_at);
        $this->assertNotSame($this->sentOtp(), $demo->otp_hash, 'OTP stored hashed');

        // not listed for the admin yet
        $this->actingAs($this->superAdmin())->get(route('demo_requests.index'))->assertDontSee($demo->email);

        $this->postJson(route('website.demo.verify'), ['token' => $token, 'otp' => '000000'] )->assertStatus(422)->assertJsonFragment(['success' => false]);
        $this->postJson(route('website.demo.verify'), ['token' => $token, 'otp' => $this->sentOtp()])->assertOk()->assertJson(['success' => true]);

        $demo->refresh();
        $this->assertSame(1, $demo->is_email_verified);
        $this->assertNotNull($demo->submitted_at);
        $this->assertSame('pending', $demo->status);
        $this->assertSame('Kiran Dental', $demo->clinic_name);
        Mail::assertSent(DemoRequestMail::class, fn ($m) => $m->kind === 'confirmation' && $m->hasTo($demo->email));
        Mail::assertSent(DemoRequestMail::class, fn ($m) => $m->kind === 'admin');

        $this->get(route('demo_requests.index'))->assertSee($demo->email);
        $this->get(route('demo_requests.show', $demo->demo_request_id))->assertOk()->assertSee('Verified by OTP');

        $this->post(route('demo_requests.status', $demo->demo_request_id), ['status' => 'demo_scheduled'])->assertSessionHasErrors('demo_scheduled_at');
        $this->post(route('demo_requests.status', $demo->demo_request_id), ['status' => 'demo_scheduled', 'demo_scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'), 'admin_remarks' => 'Zoom'])
            ->assertSessionHas('success');
        $this->assertSame('demo_scheduled', $demo->fresh()->status);
        $this->assertSame($this->superAdmin()->id, (int) $demo->fresh()->status_updated_by);
    }

    public function test_validation_resend_cooldown_and_attempt_limit(): void
    {
        Mail::fake();
        $this->postJson(route('website.demo.send'), $this->details(['email' => 'bad', 'mobile' => '123']))
            ->assertStatus(422)->assertJsonValidationErrors(['email', 'mobile']);

        $token = $this->postJson(route('website.demo.send'), $this->details())->json('token');
        $this->postJson(route('website.demo.send'), $this->details(['token' => $token]))->assertStatus(429);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('website.demo.verify'), ['token' => $token, 'otp' => '111111']);
        }
        $this->postJson(route('website.demo.verify'), ['token' => $token, 'otp' => $this->sentOtp()])
            ->assertStatus(422)->assertJsonFragment(['message' => 'Too many wrong attempts. Please click "Resend code".']);
    }

    public function test_one_email_cannot_be_flooded_with_codes(): void
    {
        Mail::fake();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $details = $this->details(['email' => 'victim@example.com']);
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('website.demo.send'), $details)->assertOk(); // 5 separate new requests
        }
        $this->postJson(route('website.demo.send'), $details)->assertStatus(429);
        Mail::assertSent(DemoRequestMail::class, 5);
    }

    public function test_fields_are_managed_by_the_super_admin(): void
    {
        Mail::fake();
        $admin = $this->superAdmin();
        $this->actingAs($admin)->post(route('demo_requests.fields.store'), [
            'label' => 'Number of chairs', 'type' => 'select', 'options' => "1\n2-3\n4+", 'is_required' => 1, 'is_active' => 1,
        ])->assertSessionHas('success');
        $field = DemoFormField::where('label', 'Number of chairs')->firstOrFail();
        $this->assertSame('custom_number_of_chairs', $field->field_key);

        DemoFormField::where('field_key', 'clinic_name')->update(['is_required' => 1]);
        // the popup config on the website contains the new field
        $this->get('/')->assertSee('custom_number_of_chairs', false);

        $this->postJson(route('website.demo.send'), $this->details(['clinic_name' => '']))->assertJsonValidationErrors(['clinic_name', 'custom_number_of_chairs']);
        $token = $this->postJson(route('website.demo.send'), $this->details(['custom_number_of_chairs' => '2-3']))->assertOk()->json('token');
        $this->assertSame('2-3', DemoRequest::where('request_token', $token)->first()->extra_fields['custom_number_of_chairs']['value']);

        // core fields cannot be deleted or switched off
        $email = DemoFormField::where('field_key', 'email')->first();
        $this->delete(route('demo_requests.fields.destroy', $email->id))->assertSessionHas('error');
        $this->put(route('demo_requests.fields.update', $email->id), ['label' => 'Work email', 'type' => 'email', 'is_active' => 0])->assertSessionHas('success');
        $this->assertSame(1, $email->fresh()->is_active);
        $this->assertSame('Work email', $email->fresh()->label);
    }
}
