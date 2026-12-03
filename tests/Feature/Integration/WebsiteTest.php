<?php

namespace Tests\Feature\Integration;

use App\Models\Blog;
use App\Models\ClinicSubscription;
use App\Models\LegalDocument;
use App\Models\Testimonial;

class WebsiteTest extends IntegrationTestCase
{
    public function test_public_pages_render_dynamic_content(): void
    {
        $plan = $this->makePlan(['name' => 'Website Yearly', 'features' => "All features\nPriority support", 'is_featured' => 1]);
        $hidden = $this->makePlan(['name' => 'Hidden Plan', 'show_on_website' => 0]);
        Testimonial::create(['customer_name' => 'Dr. Test Person', 'description' => 'Great software for clinics.', 'rating' => 4, 'iStatus' => 1]);
        Testimonial::create(['customer_name' => 'Dr. Inactive Person', 'description' => 'Hidden.', 'rating' => 5, 'iStatus' => 0]);
        Blog::create(['title' => 'Draft Secret Post', 'slug' => 'draft-secret-post', 'content' => '<p>x</p>', 'is_published' => 0]);

        $this->get('/')->assertOk()->assertSee('Dr. Test Person')->assertDontSee('Dr. Inactive Person')
            ->assertSee('Going paperless', false)->assertDontSee('Draft Secret Post')
            ->assertSee('window.SALEXO_DEMO', false)->assertSee('demo-request.js', false);

        $this->get('/plans')->assertOk()->assertSee('Website Yearly')->assertSee('Priority support')
            ->assertSee('Best value')->assertDontSee('Hidden Plan')->assertSee('exclusive of GST')
            ->assertSee(route('clinic.register', ['plan' => $plan->plan_id]), false);

        $this->get('/blog')->assertOk()->assertSee('paperless-clinic-guide');
        $this->get('/blog/paperless-clinic-guide')->assertOk()->assertSee('Why most clinics stall')
            ->assertSee('<meta name="description"', false)->assertSee('BlogPosting', false);
        $this->get('/blog/draft-secret-post')->assertNotFound();
        $this->get('/blog/does-not-exist')->assertNotFound();
    }

    public function test_every_page_has_the_request_demo_popup_and_csrf_token(): void
    {
        foreach (['/', '/plans', '/blog', '/blog/cut-no-shows', '/terms-and-conditions', '/privacy-policy', '/sign-in', '/clinic/register'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('website/js/demo-request.js', false)
                ->assertSee('name="csrf-token"', false);
        }
    }

    public function test_legal_pages_show_only_the_published_version(): void
    {
        $this->get('/terms-and-conditions')->assertOk()->assertSee('Acceptance of terms')->assertSee('Version');

        LegalDocument::where('type', 'terms')->update(['is_published' => 0]);
        LegalDocument::create(['type' => 'terms', 'title' => 'Terms & Conditions', 'version' => '2.0', 'content' => '<h2>New rules</h2><p>v2 text</p>', 'is_published' => 1, 'published_at' => now()]);
        $this->get('/terms-and-conditions')->assertOk()->assertSee('New rules')->assertDontSee('Acceptance of terms');

        LegalDocument::where('type', 'privacy')->update(['is_published' => 0]);
        $this->get('/privacy-policy')->assertOk()->assertSee('This page is being updated');
    }

    public function test_admin_html_is_sanitized_on_display(): void
    {
        LegalDocument::where('type', 'privacy')->update(['content' => '<h2>Ok</h2><script>alert(1)</script><p onclick="x()">Text</p>']);
        $this->get('/privacy-policy')->assertOk()->assertSee('Ok')->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('onclick', false);
    }

    public function test_trial_days_setting_is_used_across_the_website(): void
    {
        $this->setting(['trial_days' => 21]);
        $this->get('/')->assertOk()->assertSee('21-day free trial', false)->assertSee('"trialDays":21', false);
        $this->get('/plans')->assertOk()->assertSee('data-count="21"', false);
    }

    public function test_old_html_links_redirect(): void
    {
        $this->get('/index.html')->assertRedirect(route('website.home'));
        $this->get('/blog-detail.html?post=cut-no-shows')->assertRedirect(route('website.blog.show', 'cut-no-shows'));
        $this->get('/register.html')->assertRedirect(route('clinic.register'));
    }

    public function test_expired_clinic_can_still_open_the_website_but_not_the_panel(): void
    {
        $user = $this->clinicAdmin();
        ClinicSubscription::where('clinic_id', $user->clinic_id)->update(['status' => 'cancelled']);

        $this->actingAs($user)->get('/plans')->assertOk()->assertSee('Dashboard');
        $this->actingAs($user)->get('/home')->assertRedirect(route('subscription.index'));
    }

    public function test_existing_logins_are_unchanged(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/ClinicLogin')->assertOk();
        $this->get('/sign-in')->assertOk()->assertSee(route('Loginstore'), false);
    }

    public function test_website_login_uses_the_existing_clinic_login(): void
    {
        $user = $this->clinicAdmin();
        $user->forceFill(['password' => bcrypt('secret-pass-1')])->save();

        $this->from('/sign-in')->post(route('Loginstore'), ['mobile_no' => $user->mobile_number, 'password' => 'wrong'])
            ->assertRedirect('/sign-in')->assertSessionHas('error');
        $this->assertGuest();

        $this->from('/sign-in')->post(route('Loginstore'), ['mobile_no' => $user->mobile_number, 'password' => 'secret-pass-1'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }
}
