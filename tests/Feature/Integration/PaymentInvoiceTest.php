<?php

namespace Tests\Feature\Integration;

use App\Mail\ClinicInvoiceMail;
use App\Models\ClinicInvoice;
use App\Models\ClinicPayment;
use App\Models\DocumentSequence;
use App\Services\GstCalculator;
use App\Services\InvoiceService;
use App\Services\Money;
use App\Services\SequenceService;
use Illuminate\Support\Facades\Mail;

class PaymentInvoiceTest extends IntegrationTestCase
{
    private function billing(array $o = []): array
    {
        return $o + ['billing_name' => 'Mignesh', 'billing_email' => 'mignesh@gmail.com', 'billing_mobile' => '7043447511',
            'billing_clinic_name' => 'Mignesh Clinic', 'billing_address' => 'Isanpur Narol', 'billing_city' => 'Ahmedabad',
            'billing_state' => 'Gujarat', 'billing_pincode' => '382405'];
    }

    private int $planOffset = 0;

    /** Each purchase extends access, so every next plan must end later than the previous one. */
    private function nextPlan(): \App\Models\Plan
    {
        $this->planOffset += 800;

        return $this->makePlan(['end_date' => today()->addDays($this->planOffset)->toDateString(), 'duration_days' => $this->planOffset + 1]);
    }

    /** Create order + pay + verify, like the browser does. */
    private function pay(int $planId, array $billing = []): ClinicPayment
    {
        $order = $this->postJson(route('subscription.order'), ['plan_id' => $planId] + $this->billing($billing))->assertOk()->json();
        $paymentId = $this->razorpay->capture($order['order_id']);
        $this->postJson(route('subscription.verify'), [
            'razorpay_order_id' => $order['order_id'], 'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $this->razorpay->sign($order['order_id'], $paymentId),
        ])->assertOk()->assertJson(['success' => true]);

        return ClinicPayment::where('razorpay_order_id', $order['order_id'])->firstOrFail();
    }

    public function test_gst_calculation_examples(): void
    {
        $gst = app(GstCalculator::class); // company state default: Gujarat, 9% + 9%, IGST 18%

        $same = $gst->calculate('10000', 'Gujarat');
        $this->assertSame(['intra', '900.00', '900.00', '0.00', '1800.00', '11800.00'],
            [$same['tax_type'], $same['sgst_amount'], $same['cgst_amount'], $same['igst_amount'], $same['total_gst'], $same['total_amount']]);

        $other = $gst->calculate('10000', 'Maharashtra');
        $this->assertSame(['inter', '0.00', '1800.00', '11800.00'], [$other['tax_type'], $other['sgst_amount'], $other['igst_amount'], $other['total_amount']]);

        // GSTIN state code wins over the typed state (27 = Maharashtra)
        $this->assertSame('inter', $gst->calculate('10000', 'Gujarat', '27AAAAA0000A1Z5')['tax_type']);

        // exact rounding in paise: 999.99 * 9% = 89.9991 -> 90.00
        $odd = $gst->calculate('999.99', 'Gujarat');
        $this->assertSame(['90.00', '90.00', '1179.99'], [$odd['sgst_amount'], $odd['cgst_amount'], $odd['total_amount']]);

        $this->setting(['gst_mode' => 'intra']);
        $this->assertSame('intra', $gst->calculate('10000', 'Kerala')['tax_type']);

        $this->setting(['sgst_percent' => '6.00', 'cgst_percent' => '6.00']);
        $this->assertSame('11200.00', $gst->calculate('10000', 'Gujarat')['total_amount']);

        $this->setting(['gst_enabled' => '0']);
        $none = $gst->calculate('10000', 'Gujarat');
        $this->assertSame(['none', '0.00', '10000.00'], [$none['tax_type'], $none['total_gst'], $none['total_amount']]);

        $this->assertSame('11,80,000.50', Money::format('1180000.5'));
    }

    public function test_full_payment_flow_with_gst_order_reference_and_invoice(): void
    {
        Mail::fake();
        $plan = $this->makePlan(['price' => '10000.00']);
        $this->actingAs($this->clinicAdmin());

        $this->get(route('subscription.index'))->assertOk()->assertSee($plan->name)->assertSee('Total payable');
        $this->postJson(route('subscription.tax_preview'), ['plan_id' => $plan->plan_id, 'billing_state' => 'Gujarat'])
            ->assertJson(['total_amount' => '11800.00', 'sgst_amount' => '900.00']);

        $order = $this->postJson(route('subscription.order'), ['plan_id' => $plan->plan_id] + $this->billing())->assertOk()->json();
        // Razorpay is charged the GST-inclusive amount; our reference is sent as the receipt
        $this->assertSame(1180000, $order['amount']);
        $this->assertSame('SALEXO-DENT-2', $order['order_reference']); // SALEXO-DENT-1 = existing payment from the dump
        $this->assertSame('SALEXO-DENT-2', $this->razorpay->orders[$order['order_id']]['receipt']);

        $payment = ClinicPayment::where('razorpay_order_id', $order['order_id'])->firstOrFail();
        $this->assertSame(['10000.00', '9.00', '900.00', '9.00', '900.00', '1800.00', '11800.00', 'created'],
            [$payment->amount, $payment->sgst_percent, $payment->sgst_amount, $payment->cgst_percent, $payment->cgst_amount, $payment->total_gst, $payment->total_amount, $payment->status]);
        $this->assertSame(0, ClinicInvoice::where('clinic_payment_id', $payment->clinic_payment_id)->count(), 'no invoice before payment');

        // clicking again reuses the same order (no duplicate order / reference)
        $again = $this->postJson(route('subscription.order'), ['plan_id' => $plan->plan_id] + $this->billing())->json();
        $this->assertSame($order['order_id'], $again['order_id']);

        // forged signature is rejected, nothing is activated
        $paymentId = $this->razorpay->capture($order['order_id']);
        $this->postJson(route('subscription.verify'), ['razorpay_order_id' => $order['order_id'], 'razorpay_payment_id' => $paymentId, 'razorpay_signature' => 'forged'])->assertStatus(422);
        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame(0, ClinicInvoice::count() - ClinicInvoice::where('clinic_payment_id', '!=', $payment->clinic_payment_id)->count());

        // a new attempt succeeds
        $paid = $this->pay($plan->plan_id);
        $this->assertSame('paid', $paid->status);
        $this->assertSame('SALEXO-DENT-3', $paid->order_reference);
        $this->assertSame('upi', $paid->gateway_response['method']);
        $invoice = $paid->invoice;
        $this->assertSame('App-Dent-2627-01', $invoice->invoice_number);
        $this->assertSame('11800.00', $invoice->total_amount);
        $this->assertSame('Gujarat', $invoice->company_details['state']);
        $this->assertSame($plan->end_date->toDateString(), $paid->subscription->end_date->toDateString());
        $this->assertSame('2026-12-28', $paid->subscription->start_date->toDateString(), 'renewal starts the day after the current plan ends');
        Mail::assertSent(ClinicInvoiceMail::class, fn ($m) => $m->hasTo('mignesh@gmail.com'));

        // verifying the same payment again (double click / webhook) does not create anything new
        $this->postJson(route('subscription.verify'), ['razorpay_order_id' => $paid->razorpay_order_id, 'razorpay_payment_id' => $paid->razorpay_payment_id,
            'razorpay_signature' => $this->razorpay->sign($paid->razorpay_order_id, $paid->razorpay_payment_id)])->assertOk();
        $this->assertSame(1, ClinicInvoice::where('clinic_payment_id', $paid->clinic_payment_id)->count());
        $this->assertSame(1, (int) DocumentSequence::where('sequence_type', 'invoice')->where('prefix', 'App-Dent-2627')->value('last_number'));

        // the clinic can view and download its own invoice
        $this->get(route('subscription.invoice', $invoice->invoice_id))->assertOk()->assertSee('App-Dent-2627-01')->assertSee('900.00');
        $pdf = $this->get(route('subscription.invoice.download', $invoice->invoice_id))->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $pdf->assertHeader('content-type', 'application/pdf');
    }

    public function test_inter_state_payment_uses_igst(): void
    {
        Mail::fake();
        $plan = $this->makePlan(['price' => '5000.00']);
        $this->actingAs($this->clinicAdmin());
        $paid = $this->pay($plan->plan_id, ['billing_state' => 'Karnataka']);
        $this->assertSame(['inter', '900.00', '0.00', '5900.00', 'Karnataka'], [$paid->tax_type, $paid->igst_amount, $paid->sgst_amount, $paid->total_amount, $paid->place_of_supply]);
        $this->assertSame('5900.00', $paid->invoice->total_amount);
    }

    public function test_invoice_numbering_restarts_per_prefix_and_never_changes_old_numbers(): void
    {
        Mail::fake();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class); // many orders in one minute
        $this->actingAs($this->clinicAdmin());
        $numbers = [];
        foreach ([1, 2] as $i) {
            $numbers[] = $this->pay($this->nextPlan()->plan_id)->invoice->invoice_number;
        }
        $this->assertSame(['App-Dent-2627-01', 'App-Dent-2627-02'], $numbers);

        // Super Admin changes the prefix -> new series from 01
        $this->actingAs($this->superAdmin())->post(route('settings.update'), $this->settingsForm(['invoice_prefix' => 'App-Dent-2728']))->assertSessionHas('success');
        $this->actingAs($this->clinicAdmin());
        $this->assertSame('App-Dent-2728-01', $this->pay($this->nextPlan()->plan_id)->invoice->invoice_number);
        $this->assertSame('App-Dent-2728-02', $this->pay($this->nextPlan()->plan_id)->invoice->invoice_number);
        $this->assertSame(2, ClinicInvoice::where('invoice_prefix', 'App-Dent-2627')->count(), 'old invoices untouched');

        // back to the old prefix continues that series (no duplicates)
        $this->setting(['invoice_prefix' => 'App-Dent-2627']);
        $this->assertSame('App-Dent-2627-03', $this->pay($this->nextPlan()->plan_id)->invoice->invoice_number);

        // a higher starting number moves the series forward
        $this->setting(['invoice_prefix' => 'App-Dent-2829', 'invoice_start_sequence' => 50]);
        $this->assertSame('App-Dent-2829-50', $this->pay($this->nextPlan()->plan_id)->invoice->invoice_number);
    }

    public function test_failed_payments_get_no_invoice(): void
    {
        $plan = $this->makePlan();
        $this->actingAs($this->clinicAdmin());
        $order = $this->postJson(route('subscription.order'), ['plan_id' => $plan->plan_id] + $this->billing())->json();
        $this->postJson(route('subscription.failed'), ['razorpay_order_id' => $order['order_id'], 'reason' => 'Card declined'])->assertOk();
        $payment = ClinicPayment::where('razorpay_order_id', $order['order_id'])->first();
        $this->assertSame('failed', $payment->status);
        $this->assertNull($payment->invoice);
        $this->expectException(\RuntimeException::class);
        app(InvoiceService::class)->createForPayment($payment);
    }

    public function test_sequence_service_numbers_are_unique_and_sequential(): void
    {
        $seq = app(SequenceService::class);
        $got = [];
        for ($i = 0; $i < 25; $i++) {
            $got[] = $seq->next('test', 'P1');
        }
        $this->assertSame(range(1, 25), $got);
        $this->assertSame(1, $seq->next('test', 'P2'));
    }

    public function settingsForm(array $o = []): array
    {
        return $o + [
            'company_name' => 'Salexo', 'company_state' => 'Gujarat', 'company_email' => 'hello@salexo.com',
            'invoice_prefix' => 'App-Dent-2627', 'invoice_start_sequence' => 1, 'invoice_number_padding' => 2, 'order_reference_prefix' => 'SALEXO-DENT',
            'gst_enabled' => 1, 'gst_mode' => 'auto', 'sgst_percent' => '9', 'cgst_percent' => '9', 'igst_percent' => '18',
            'trial_days' => 14, 'expiring_soon_days' => 7, 'allow_paid_plan_at_registration' => 1, 'demo_contact_within' => '24 hours',
        ];
    }
}
