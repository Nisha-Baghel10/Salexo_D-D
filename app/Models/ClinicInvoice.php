<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClinicInvoice extends Model
{
    protected $table = 'clinic_invoices';
    protected $primaryKey = 'invoice_id';

    protected $fillable = [
        'invoice_number', 'invoice_prefix', 'sequence_number', 'invoice_date',
        'clinic_payment_id', 'clinic_id', 'subscription_id', 'plan_id',
        'company_details', 'customer_details',
        'plan_name', 'period_start', 'period_end', 'sac_code',
        'tax_type', 'place_of_supply', 'plan_amount',
        'sgst_percent', 'sgst_amount', 'cgst_percent', 'cgst_amount', 'igst_percent', 'igst_amount',
        'total_gst', 'total_amount', 'currency',
        'order_reference', 'razorpay_order_id', 'razorpay_payment_id', 'payment_method',
        'payment_status', 'paid_at', 'emailed_at',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'period_start' => 'date',
        'period_end' => 'date',
        'paid_at' => 'datetime',
        'emailed_at' => 'datetime',
        'company_details' => 'array',
        'customer_details' => 'array',
        'plan_amount' => 'decimal:2',
        'sgst_percent' => 'decimal:2',
        'sgst_amount' => 'decimal:2',
        'cgst_percent' => 'decimal:2',
        'cgst_amount' => 'decimal:2',
        'igst_percent' => 'decimal:2',
        'igst_amount' => 'decimal:2',
        'total_gst' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'sequence_number' => 'integer',
    ];

    public function payment()
    {
        return $this->belongsTo(ClinicPayment::class, 'clinic_payment_id', 'clinic_payment_id');
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class, 'clinic_id', 'clinic_id');
    }

    public function subscription()
    {
        return $this->belongsTo(ClinicSubscription::class, 'subscription_id', 'subscription_id');
    }

    public function getFileNameAttribute(): string
    {
        return 'Invoice-' . preg_replace('/[^A-Za-z0-9\-]+/', '-', $this->invoice_number) . '.pdf';
    }
}
