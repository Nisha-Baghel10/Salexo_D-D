<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicPayment extends Model
{
    use HasFactory;

    public const STATUS_CREATED = 'created';
    public const STATUS_PAID = 'paid';
    public const STATUS_FAILED = 'failed';

    public $table = 'clinic_payments';
    protected $primaryKey = 'clinic_payment_id';

    protected $fillable = [
        'order_reference',
        'clinic_id',
        'plan_id',
        'plan_name',
        'subscription_id',
        'is_renewal',
        'amount',
        'currency',
        'tax_type',
        'place_of_supply',
        'sgst_percent',
        'sgst_amount',
        'cgst_percent',
        'cgst_amount',
        'igst_percent',
        'igst_amount',
        'total_gst',
        'total_amount',
        'gateway_response',
        'razorpay_order_id',
        'razorpay_payment_id',
        'razorpay_signature',
        'payment_method',
        'status',
        'failure_reason',
        'billing_name',
        'billing_email',
        'billing_mobile',
        'billing_clinic_name',
        'billing_address',
        'billing_city',
        'billing_state',
        'billing_pincode',
        'gst_number',
        'created_by',
        'paid_at',
        'strIP',
    ];

    protected $hidden = [
        'razorpay_signature',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'sgst_percent' => 'decimal:2',
        'sgst_amount' => 'decimal:2',
        'cgst_percent' => 'decimal:2',
        'cgst_amount' => 'decimal:2',
        'igst_percent' => 'decimal:2',
        'igst_amount' => 'decimal:2',
        'total_gst' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'gateway_response' => 'array',
        'is_renewal' => 'boolean',
        'paid_at' => 'datetime',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class, 'clinic_id', 'clinic_id');
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class, 'plan_id', 'plan_id');
    }

    public function subscription()
    {
        return $this->belongsTo(ClinicSubscription::class, 'subscription_id', 'subscription_id');
    }

    public function invoice()
    {
        return $this->hasOne(ClinicInvoice::class, 'clinic_payment_id', 'clinic_payment_id');
    }

    /**
     * Final amount the clinic pays (plan amount + GST).
     * Payments created before GST was added have no total_amount, so the plan amount is used.
     */
    public function getPayableAmountAttribute(): string
    {
        return (string) ($this->total_amount ?? $this->amount);
    }

    /** Payable amount in paise, as Razorpay expects (exact, no float rounding). */
    public function getAmountInPaiseAttribute(): int
    {
        return \App\Services\Money::toPaise($this->payable_amount);
    }

    public function getTaxLabelAttribute(): string
    {
        return [
            'intra' => 'CGST + SGST',
            'inter' => 'IGST',
        ][$this->tax_type] ?? 'No GST';
    }
}
