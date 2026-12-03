<?php

namespace Tests\Feature\Integration;

use App\Models\Blog;
use App\Models\ClinicInvoice;
use App\Models\ClinicPayment;
use App\Models\ClinicTermsAcceptance;
use App\Models\LegalDocument;
use App\Models\Plan;
use App\Models\Testimonial;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Facades\Excel;

class AdminTest extends IntegrationTestCase
{
    private function adminPages(): array
    {
        $doc = LegalDocument::first();
        $payment = ClinicPayment::first();

        return [
            route('testimonials.index'), route('testimonials.create'),
            route('blogs.index'), route('blogs.create'), route('blogs.edit', Blog::first()->blog_id),
            route('legal.index', 'terms'), route('legal.index', 'privacy'), route('legal.create', 'terms'), route('legal.show', $doc->legal_document_id),
            route('legal.acceptances'),
            route('demo_requests.index'), route('demo_requests.fields.index'),
            route('payment_management.index'), route('payment_management.show', $payment->clinic_payment_id),
            route('settings.edit'),
            route('plans.index'), route('plans.create'),
        ];
    }

    public function test_super_admin_pages_render_and_are_protected(): void
    {
        foreach ($this->adminPages() as $url) {
            $this->actingAs($this->superAdmin())->get($url)->assertOk();
        }
        foreach ($this->adminPages() as $url) {
            // existing "superadmin" middleware: non Super Admins are sent back to their dashboard
            $this->actingAs($this->clinicAdmin())->get($url)->assertRedirect(route('home'));
        }
        auth()->logout();
        $this->get(route('settings.edit'))->assertRedirect();
    }

    public function test_existing_pages_still_work(): void
    {
        $admin = $this->superAdmin();
        foreach (['/home', route('clinic.index'), route('clinic_subscriptions.index'), route('clinic_subscriptions.payments'), route('clinic_subscriptions.show', 18)] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $clinic = $this->clinicAdmin();
        foreach (['/home', route('patient.index'), route('subscription.index'), route('doctors.index'), route('users.index')] as $url) {
            $this->actingAs($clinic)->get($url)->assertOk();
        }
        // sidebar has the new Super Admin menus
        $this->actingAs($admin)->get('/home')->assertSee('Payment Management')->assertSee('Request a Demo')->assertSee('Website Content')->assertSee('Settings');
    }

    public function test_testimonial_crud_with_image(): void
    {
        $this->actingAs($this->superAdmin());
        $this->post(route('testimonials.store'), [
            'customer_name' => 'Dr. Upload', 'designation' => 'Clinic X', 'description' => 'Nice', 'rating' => 4, 'iStatus' => 1,
            'image' => UploadedFile::fake()->image('face.jpg', 200, 200),
        ])->assertRedirect(route('testimonials.index'));
        $t = Testimonial::where('customer_name', 'Dr. Upload')->firstOrFail();
        $this->assertFileExists(public_path(Testimonial::UPLOAD_DIR . '/' . $t->image));
        $this->get('/')->assertSee('Dr. Upload')->assertSee($t->image, false);

        $this->put(route('testimonials.update', $t), ['customer_name' => 'Dr. Upload', 'description' => 'Changed', 'rating' => 5, 'iStatus' => 1, 'remove_image' => 1])->assertRedirect();
        $this->assertNull($t->fresh()->image);
        $this->post(route('testimonials.status', $t));
        $this->get('/')->assertDontSee('Dr. Upload');
        $this->delete(route('testimonials.destroy', $t));
        $this->assertSame(1, $t->fresh()->isDelete);

        $this->post(route('testimonials.store'), ['customer_name' => '', 'description' => '', 'rating' => 9, 'iStatus' => 1])->assertSessionHasErrors(['customer_name', 'description', 'rating']);
    }

    public function test_blog_crud_publish_and_sanitizing(): void
    {
        $this->actingAs($this->superAdmin());
        $this->post(route('blogs.store'), [
            'title' => 'Hello Clinics', 'content' => '<h2>Part</h2><p>Body</p><script>bad()</script>', 'is_published' => 0,
            'meta_title' => 'SEO title', 'meta_description' => 'SEO desc', 'tags' => 'a, b, a',
            'featured_image' => UploadedFile::fake()->image('cover.png', 800, 450),
        ])->assertRedirect(route('blogs.index'));
        $blog = Blog::where('slug', 'hello-clinics')->firstOrFail();
        $this->assertStringNotContainsString('script', $blog->content);
        $this->assertSame('a, b', $blog->tags);
        $this->get('/blog/hello-clinics')->assertNotFound();

        $this->post(route('blogs.publish', $blog->blog_id));
        $this->get('/blog/hello-clinics')->assertOk()->assertSee('<title>SEO title', false)->assertSee('SEO desc')->assertSee($blog->fresh()->featured_image, false);

        $this->post(route('blogs.store'), ['title' => 'Hello Clinics', 'content' => '<p>x</p>', 'is_published' => 1])->assertSessionHasErrors('slug');

        // scheduled in the future = not visible yet
        $this->put(route('blogs.update', $blog->blog_id), ['title' => 'Hello Clinics', 'slug' => 'hello-clinics', 'content' => '<p>x</p>', 'is_published' => 1, 'published_at' => now()->addDays(3)->format('Y-m-d\TH:i')]);
        $this->get('/blog/hello-clinics')->assertNotFound();

        $this->delete(route('blogs.destroy', $blog->blog_id));
        $this->assertSame(1, $blog->fresh()->isDelete);
    }

    public function test_legal_versions_publish_and_lock_after_acceptance(): void
    {
        $this->actingAs($this->superAdmin());
        $v1 = LegalDocument::current('terms');

        $this->post(route('legal.store', 'terms'), ['title' => 'Terms & Conditions', 'version' => '1.0', 'content' => '<p>x</p>'])->assertSessionHasErrors('version');
        $this->post(route('legal.store', 'terms'), ['title' => 'Terms & Conditions', 'version' => '1.1', 'content' => '<h2>Updated</h2><p>New</p>'])->assertRedirect();
        $v11 = LegalDocument::where('type', 'terms')->where('version', '1.1')->firstOrFail();
        $this->assertSame(0, $v11->is_published, 'saved as draft');
        $this->get('/terms-and-conditions')->assertDontSee('Updated');

        $this->post(route('legal.publish', $v11->legal_document_id))->assertSessionHas('success');
        $this->assertSame(0, $v1->fresh()->is_published, 'only one published version');
        $this->get('/terms-and-conditions')->assertSee('Updated');
        $this->get(route('clinic.register'))->assertSee('Terms version 1.1');

        ClinicTermsAcceptance::create(['clinic_id' => 18, 'legal_document_id' => $v11->legal_document_id, 'version' => '1.1', 'title' => $v11->title,
            'content_snapshot' => $v11->content, 'content_hash' => $v11->contentHash(), 'accepted_at' => now()]);
        $this->get(route('legal.edit', $v11->legal_document_id))->assertRedirect()->assertSessionHas('error');
        $this->put(route('legal.update', $v11->legal_document_id), ['title' => 'x', 'version' => '1.1', 'content' => '<p>tamper</p>'])->assertSessionHas('error');
        $this->assertStringContainsString('Updated', $v11->fresh()->content);

        $acc = ClinicTermsAcceptance::latest('id')->first();
        $this->get(route('legal.acceptance', $acc->id))->assertOk()->assertSee('Copy intact');
    }

    public function test_plan_website_fields_and_delete(): void
    {
        $this->actingAs($this->superAdmin());
        $this->post(route('plans.store'), [
            'name' => 'Yearly Web', 'price' => '9999', 'start_date' => today()->toDateString(), 'end_date' => today()->addDays(364)->toDateString(),
            'iStatus' => 1, 'tagline' => '12 months', 'features' => "A\nB", 'is_featured' => 1, 'show_on_website' => 1, 'sort_order' => 2,
        ])->assertRedirect(route('plans.index'));
        $plan = Plan::where('name', 'Yearly Web')->firstOrFail();
        $this->assertSame(['A', 'B'], $plan->feature_list);
        $this->assertSame(365, $plan->duration_days);
        $this->get('/plans')->assertSee('Yearly Web')->assertSee('12 months');

        $this->delete(route('plans.destroy', $plan))->assertRedirect(route('plans.index'));
        $this->assertSame(1, $plan->fresh()->isDelete);
        $this->get('/plans')->assertDontSee('Choose Yearly Web');
    }

    public function test_payment_management_filters_export_and_legacy_invoice(): void
    {
        Mail::fake();
        Excel::fake();
        $this->actingAs($this->superAdmin());
        $legacy = ClinicPayment::firstOrFail(); // paid before invoicing existed

        $this->get(route('payment_management.index', ['search' => 'Mignesh']))->assertOk()->assertSee('SALEXO-DENT-1');
        $this->get(route('payment_management.index', ['search' => 'nobody-xyz']))->assertOk()->assertSee('No payments found');
        $this->get(route('payment_management.index', ['status' => 'failed']))->assertOk()->assertDontSee('SALEXO-DENT-1');
        $this->get(route('payment_management.index', ['from' => '2026-11-20', 'to' => '2026-11-20']))->assertOk()->assertSee('SALEXO-DENT-1');
        $this->get(route('payment_management.index', ['from' => '2026-11-21', 'to' => '2026-11-20']))->assertSessionHasErrors('to');

        $this->post(route('payment_management.generate_invoice', $legacy->clinic_payment_id))->assertRedirect();
        $invoice = ClinicInvoice::where('clinic_payment_id', $legacy->clinic_payment_id)->firstOrFail();
        $this->assertSame('App-Dent-2627-01', $invoice->invoice_number);
        $this->get(route('payment_management.index', ['invoice' => 'App-Dent-2627-01']))->assertSee('SALEXO-DENT-1');
        $this->get(route('payment_management.invoice', $invoice->invoice_id))->assertOk()->assertSee('TAX INVOICE')->assertSee('Rupees One Hundred Only');
        $this->get(route('payment_management.invoice.download', $invoice->invoice_id))->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->get(route('payment_management.export', ['status' => 'paid']))->assertOk();
        Excel::assertDownloaded('clinic-payments-' . now()->format('Ymd-His') . '.xlsx', function ($export) {
            $rows = $export->query()->get();
            $first = $export->map($rows->first());
            return $rows->count() === 1 && $first[0] === 'App-Dent-2627-01' && $first[14] === 'Paid' && count($export->headings()) === count($first);
        });

        // another clinic cannot open this clinic's invoice
        $this->actingAs(\App\Models\User::findOrFail(42))->get(route('subscription.invoice', $invoice->invoice_id))->assertNotFound();
        $this->actingAs($this->clinicAdmin())->get(route('subscription.invoice', $invoice->invoice_id))->assertOk();
    }

    public function test_real_excel_file_is_generated(): void
    {
        $this->actingAs($this->superAdmin());
        $res = $this->get(route('payment_management.export'));
        $res->assertOk();
        $file = $res->baseResponse->getFile()->getPathname();
        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file)->getActiveSheet()->toArray();
        $this->assertSame(['Invoice Number', 'Clinic Name', 'Plan Name', 'Payment Date', 'Plan Amount', 'SGST %', 'SGST Amount', 'CGST %', 'CGST Amount'], array_slice($sheet[0], 0, 9));
        $this->assertSame('Mignesh Clinic', $sheet[1][1]);
    }

    public function test_webhook_activates_and_invoices_when_browser_closed(): void
    {
        Mail::fake();
        config(['services.razorpay.webhook_secret' => 'whsec']);
        $plan = $this->makePlan(['end_date' => today()->addDays(900)->toDateString()]);
        $order = $this->actingAs($this->clinicAdmin())->postJson(route('subscription.order'), ['plan_id' => $plan->plan_id, 'billing_name' => 'M', 'billing_email' => 'm@x.com',
            'billing_mobile' => '7043447511', 'billing_clinic_name' => 'M', 'billing_address' => 'A', 'billing_state' => 'Gujarat'])->json();
        auth()->logout();

        $payload = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => [
            'id' => 'pay_webhook1', 'order_id' => $order['order_id'], 'amount' => $order['amount'], 'method' => 'card']]]]);
        $this->call('POST', route('razorpay.webhook'), [], [], [], ['HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $payload, 'whsec'), 'CONTENT_TYPE' => 'application/json'], $payload)
            ->assertOk();
        $payment = ClinicPayment::where('razorpay_order_id', $order['order_id'])->first();
        $this->assertSame('paid', $payment->status);
        $this->assertNotNull($payment->invoice);
        // replayed webhook: still one invoice
        $this->call('POST', route('razorpay.webhook'), [], [], [], ['HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $payload, 'whsec'), 'CONTENT_TYPE' => 'application/json'], $payload);
        $this->assertSame(1, ClinicInvoice::where('clinic_payment_id', $payment->clinic_payment_id)->count());
    }
}
