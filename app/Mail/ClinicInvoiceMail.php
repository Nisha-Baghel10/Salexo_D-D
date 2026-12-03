<?php

namespace App\Mail;

use App\Models\ClinicInvoice;
use App\Services\InvoiceService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ClinicInvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public ClinicInvoice $invoice;

    public function __construct(ClinicInvoice $invoice)
    {
        $this->invoice = $invoice;
    }

    public function build()
    {
        $service = app(InvoiceService::class);
        $data = $service->viewData($this->invoice);

        return $this->subject('Payment received - Invoice ' . $this->invoice->invoice_number)
            ->view('emails.clinic_invoice', $data)
            ->attachData($service->pdf($this->invoice)->output(), $this->invoice->file_name, ['mime' => 'application/pdf']);
    }
}
