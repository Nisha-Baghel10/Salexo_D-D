<?php

namespace App\Services;

use App\Mail\ClinicInvoiceMail;
use App\Models\ClinicInvoice;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Emails the invoice PDF to the billing email. A mail failure never affects the payment. */
class InvoiceMailer
{
    public function send(ClinicInvoice $invoice): bool
    {
        $to = $invoice->customer_details['email'] ?? null;

        if (!$to) {
            return false;
        }

        try {
            Mail::to($to)->send(new ClinicInvoiceMail($invoice));
            $invoice->forceFill(['emailed_at' => now()])->save();

            return true;
        } catch (\Throwable $e) {
            Log::warning('Invoice email failed', ['invoice' => $invoice->invoice_number, 'error' => $e->getMessage()]);

            return false;
        }
    }
}
