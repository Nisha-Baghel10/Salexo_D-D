<?php

namespace App\Http\Controllers;

use App\Models\ClinicInvoice;
use App\Services\InvoiceMailer;
use App\Services\InvoiceService;
use Illuminate\Support\Facades\Auth;

/**
 * Invoice view (printable HTML) and PDF download.
 * Super Admin routes are protected by the "superadmin" middleware;
 * clinic routes only return invoices of the logged-in user's own clinic.
 */
class InvoiceController extends Controller
{
    private InvoiceService $invoices;

    public function __construct(InvoiceService $invoices)
    {
        $this->invoices = $invoices;
    }

    public function adminShow(ClinicInvoice $invoice)
    {
        return view('invoices.show', $this->invoices->viewData($invoice) + [
            'downloadUrl' => route('payment_management.invoice.download', $invoice->invoice_id),
            'backUrl' => route('payment_management.show', $invoice->clinic_payment_id),
            'emailUrl' => route('payment_management.invoice.email', $invoice->invoice_id),
        ]);
    }

    public function adminDownload(ClinicInvoice $invoice)
    {
        return $this->invoices->pdf($invoice)->download($invoice->file_name);
    }

    public function adminEmail(ClinicInvoice $invoice, InvoiceMailer $mailer)
    {
        return back()->with(...($mailer->send($invoice)
            ? ['success', 'Invoice emailed to ' . ($invoice->customer_details['email'] ?? 'the customer') . '.']
            : ['error', 'The invoice email could not be sent. Please check the mail settings.']));
    }

    public function clinicShow(ClinicInvoice $invoice)
    {
        $this->authorizeClinic($invoice);

        return view('invoices.show', $this->invoices->viewData($invoice) + [
            'downloadUrl' => route('subscription.invoice.download', $invoice->invoice_id),
            'backUrl' => route('subscription.index'),
            'emailUrl' => null,
        ]);
    }

    public function clinicDownload(ClinicInvoice $invoice)
    {
        $this->authorizeClinic($invoice);

        return $this->invoices->pdf($invoice)->download($invoice->file_name);
    }

    private function authorizeClinic(ClinicInvoice $invoice): void
    {
        $user = Auth::user();

        abort_unless($user && in_array((int) $user->role_id, [2, 3], true) && (int) $user->clinic_id === (int) $invoice->clinic_id, 404);
    }
}
