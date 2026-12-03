<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ClinicPaymentsExport;
use App\Http\Controllers\Controller;
use App\Models\ClinicPayment;
use App\Models\Plan;
use App\Services\InvoiceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Super Admin: Payment Management.
 * Every clinic subscription payment (Razorpay) with GST break-up, invoice,
 * subscription and gateway details. Filters apply to the list, the totals and the Excel export.
 */
class PaymentManagementController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->filtered($request);

        $totals = (clone $query)->reorder()->where('clinic_payments.status', ClinicPayment::STATUS_PAID)
            ->select(DB::raw('count(*) as cnt, coalesce(sum(amount),0) as plan_total, coalesce(sum(sgst_amount),0) as sgst, coalesce(sum(cgst_amount),0) as cgst,
                coalesce(sum(igst_amount),0) as igst, coalesce(sum(total_gst),0) as gst, coalesce(sum(coalesce(total_amount, amount)),0) as final_total'))
            ->toBase()->first();

        return view('admin.payments.index', [
            'payments' => $query->with(['clinic', 'plan', 'invoice'])->paginate(25)->withQueryString(),
            'totals' => $totals,
            'plans' => Plan::where('isDelete', 0)->orderBy('name')->get(['plan_id', 'name']),
        ]);
    }

    public function show(ClinicPayment $payment)
    {
        return view('admin.payments.show', ['payment' => $payment->load(['clinic', 'plan', 'subscription', 'invoice'])]);
    }

    public function export(Request $request)
    {
        $name = 'clinic-payments-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(new ClinicPaymentsExport($this->filtered($request)->with(['clinic', 'plan', 'invoice'])), $name);
    }

    /** For payments that were completed before invoicing was added (e.g. the first test payment). */
    public function generateInvoice(ClinicPayment $payment, InvoiceService $invoices)
    {
        if ($payment->status !== ClinicPayment::STATUS_PAID) {
            return back()->with('error', 'Invoices can only be generated for successful payments.');
        }

        $invoice = $invoices->createForPayment($payment);

        return redirect()->route('payment_management.invoice', $invoice->invoice_id)->with('success', 'Invoice ' . $invoice->invoice_number . ' generated.');
    }

    private function filtered(Request $request): Builder
    {
        $request->validate([
            'search' => 'nullable|string|max:100',
            'invoice' => 'nullable|string|max:60',
            'status' => 'nullable|in:created,paid,failed',
            'plan_id' => 'nullable|integer',
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
        ]);

        $dateColumn = DB::raw('DATE(COALESCE(clinic_payments.paid_at, clinic_payments.created_at))');

        return ClinicPayment::query()
            ->select('clinic_payments.*')
            ->when(trim((string) $request->search), function (Builder $q, $s) {
                $q->where(function (Builder $q) use ($s) {
                    $q->where('billing_clinic_name', 'like', "%{$s}%")
                        ->orWhereHas('clinic', fn ($c) => $c->where('name', 'like', "%{$s}%"))
                        ->orWhere('billing_mobile', 'like', "%{$s}%")
                        ->orWhere('order_reference', 'like', "%{$s}%")
                        ->orWhere('razorpay_order_id', 'like', "%{$s}%")
                        ->orWhere('razorpay_payment_id', 'like', "%{$s}%");
                });
            })
            ->when(trim((string) $request->invoice), fn (Builder $q, $s) => $q->whereHas('invoice', fn ($i) => $i->where('invoice_number', 'like', "%{$s}%")))
            ->when($request->status, fn (Builder $q, $s) => $q->where('clinic_payments.status', $s))
            ->when($request->plan_id, fn (Builder $q, $p) => $q->where('clinic_payments.plan_id', $p))
            ->when($request->from, fn (Builder $q, $d) => $q->where($dateColumn, '>=', $d))
            ->when($request->to, fn (Builder $q, $d) => $q->where($dateColumn, '<=', $d))
            ->orderByDesc('clinic_payments.clinic_payment_id');
    }
}
