<?php

namespace App\Exports;

use App\Models\ClinicPayment;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Super Admin → Payment Management → Export to Excel (uses the same filters as the list). */
class ClinicPaymentsExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithColumnFormatting, WithStyles
{
    private Builder $query;

    public function __construct(Builder $query)
    {
        $this->query = $query;
    }

    public function query()
    {
        return $this->query;
    }

    public function headings(): array
    {
        return [
            'Invoice Number', 'Clinic Name', 'Plan Name', 'Payment Date', 'Plan Amount',
            'SGST %', 'SGST Amount', 'CGST %', 'CGST Amount', 'IGST %', 'IGST Amount', 'Total GST',
            'Final Amount', 'Razorpay Payment ID', 'Payment Status', 'Order Reference', 'Razorpay Order ID', 'Customer GSTIN', 'Place of Supply',
        ];
    }

    /** @param ClinicPayment $p */
    public function map($p): array
    {
        return [
            optional($p->invoice)->invoice_number ?? '',
            $p->billing_clinic_name ?: optional($p->clinic)->name,
            $p->plan_name ?: optional($p->plan)->name,
            optional($p->paid_at ?: $p->created_at)->format('d-m-Y H:i'),
            (float) $p->amount,
            (float) $p->sgst_percent,
            (float) $p->sgst_amount,
            (float) $p->cgst_percent,
            (float) $p->cgst_amount,
            (float) $p->igst_percent,
            (float) $p->igst_amount,
            (float) $p->total_gst,
            (float) $p->payable_amount,
            $p->razorpay_payment_id ?? '',
            ucfirst($p->status),
            $p->order_reference ?? '',
            $p->razorpay_order_id,
            $p->gst_number ?? '',
            $p->place_of_supply ?? '',
        ];
    }

    public function columnFormats(): array
    {
        $money = '#,##0.00';

        return ['E' => $money, 'F' => '0.00', 'G' => $money, 'H' => '0.00', 'I' => $money, 'J' => '0.00', 'K' => $money, 'L' => $money, 'M' => $money];
    }

    public function styles(Worksheet $sheet)
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
