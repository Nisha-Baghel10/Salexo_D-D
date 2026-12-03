<?php

namespace App\Services;

use App\Models\ClinicInvoice;
use App\Models\ClinicPayment;
use App\Models\DocumentSequence;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Creates tax invoices for verified clinic payments.
 *
 * Invoice number = {prefix}-{sequence padded}, e.g. App-Dent-2627-01.
 * - The prefix comes from Settings (invoice_prefix).
 * - Every prefix has its own counter in document_sequences, so a new prefix
 *   starts again from the configured starting number (default 01).
 * - Numbers already issued are never changed.
 * - The counter row is locked inside the same transaction that marks the
 *   payment as paid, so simultaneous payments cannot share a number, and a
 *   number is only consumed when the payment is really completed.
 */
class InvoiceService
{
    private SettingsService $settings;
    private SequenceService $sequences;

    public function __construct(SettingsService $settings, SequenceService $sequences)
    {
        $this->settings = $settings;
        $this->sequences = $sequences;
    }

    public function formatNumber(string $prefix, int $sequence): string
    {
        $padding = max(1, min(8, (int) $this->settings->get('invoice_number_padding')));

        return $prefix . '-' . str_pad((string) $sequence, $padding, '0', STR_PAD_LEFT);
    }

    public function currentPrefix(): string
    {
        return trim((string) $this->settings->get('invoice_prefix')) ?: 'INV';
    }

    public function previewNextNumber(): string
    {
        $prefix = $this->currentPrefix();

        return $this->formatNumber($prefix, $this->sequences->peek(
            DocumentSequence::TYPE_INVOICE,
            $prefix,
            (int) $this->settings->get('invoice_start_sequence')
        ));
    }

    /**
     * Create the invoice of a paid payment. Safe to call more than once:
     * an existing invoice is returned unchanged.
     */
    /** Create the counter row of the current prefix before any payment transaction starts (see SequenceService). */
    public function prepareSequence(): void
    {
        $this->sequences->ensure(DocumentSequence::TYPE_INVOICE, $this->currentPrefix(), (int) $this->settings->get('invoice_start_sequence'));
    }

    public function createForPayment(ClinicPayment $payment): ClinicInvoice
    {
        if (DB::transactionLevel() === 0) {
            $this->prepareSequence();
        }

        return DB::transaction(function () use ($payment) {
            $payment = ClinicPayment::whereKey($payment->clinic_payment_id)->lockForUpdate()->firstOrFail();

            if ($payment->status !== ClinicPayment::STATUS_PAID) {
                throw new RuntimeException('Invoices are created only for successful payments.');
            }

            $existing = ClinicInvoice::where('clinic_payment_id', $payment->clinic_payment_id)->first();
            if ($existing) {
                return $existing;
            }

            $prefix = $this->currentPrefix();
            $sequence = $this->sequences->next(
                DocumentSequence::TYPE_INVOICE,
                $prefix,
                (int) $this->settings->get('invoice_start_sequence')
            );

            $subscription = $payment->subscription;
            $company = $this->settings->company();

            return ClinicInvoice::create([
                'invoice_number' => $this->formatNumber($prefix, $sequence),
                'invoice_prefix' => $prefix,
                'sequence_number' => $sequence,
                'invoice_date' => ($payment->paid_at ?: now())->toDateString(),
                'clinic_payment_id' => $payment->clinic_payment_id,
                'clinic_id' => $payment->clinic_id,
                'subscription_id' => $payment->subscription_id,
                'plan_id' => $payment->plan_id,
                'company_details' => $company,
                'customer_details' => [
                    'name' => $payment->billing_name,
                    'clinic_name' => $payment->billing_clinic_name,
                    'email' => $payment->billing_email,
                    'mobile' => $payment->billing_mobile,
                    'address' => $payment->billing_address,
                    'city' => $payment->billing_city,
                    'state' => $payment->billing_state,
                    'state_code' => IndianStates::codeFromGstin($payment->gst_number) ?: IndianStates::codeFor($payment->billing_state),
                    'pincode' => $payment->billing_pincode,
                    'gstin' => $payment->gst_number,
                ],
                'plan_name' => $payment->plan_name ?: (optional($payment->plan)->name ?? 'Subscription'),
                'period_start' => optional(optional($subscription)->start_date)->toDateString(),
                'period_end' => optional(optional($subscription)->end_date)->toDateString(),
                'sac_code' => $this->settings->get('invoice_sac_code') ?: null,
                'tax_type' => $payment->tax_type ?: GstCalculator::TYPE_NONE,
                'place_of_supply' => $payment->place_of_supply,
                'plan_amount' => $payment->amount,
                'sgst_percent' => $payment->sgst_percent,
                'sgst_amount' => $payment->sgst_amount,
                'cgst_percent' => $payment->cgst_percent,
                'cgst_amount' => $payment->cgst_amount,
                'igst_percent' => $payment->igst_percent,
                'igst_amount' => $payment->igst_amount,
                'total_gst' => $payment->total_gst,
                'total_amount' => $payment->payable_amount,
                'currency' => $payment->currency,
                'order_reference' => $payment->order_reference,
                'razorpay_order_id' => $payment->razorpay_order_id,
                'razorpay_payment_id' => $payment->razorpay_payment_id,
                'payment_method' => $payment->payment_method,
                'payment_status' => 'paid',
                'paid_at' => $payment->paid_at,
            ]);
        });
    }

    public function pdf(ClinicInvoice $invoice)
    {
        return Pdf::loadView('invoices.pdf', $this->viewData($invoice))->setPaper('a4');
    }

    public function viewData(ClinicInvoice $invoice): array
    {
        return [
            'invoice' => $invoice,
            'company' => $invoice->company_details ?: [],
            'customer' => $invoice->customer_details ?: [],
            'terms' => $this->settings->get('invoice_terms'),
            'amountInWords' => AmountInWords::rupees($invoice->total_amount),
        ];
    }
}
