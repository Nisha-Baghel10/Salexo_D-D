<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicSubscription extends Model
{
    use HasFactory;

    // Stored statuses
    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_PAYMENT_FAILED = 'payment_failed';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_CANCELLED = 'cancelled';

    // Types
    public const TYPE_TRIAL = 'trial';
    public const TYPE_NEW = 'new';
    public const TYPE_RENEWAL = 'renewal';
    public const TYPE_MANUAL = 'manual';
    public const TYPE_LEGACY = 'legacy';

    public $table = 'clinic_subscriptions';
    protected $primaryKey = 'subscription_id';

    protected $fillable = [
        'clinic_id',
        'plan_id',
        'plan_name',
        'type',
        'amount',
        'start_date',
        'end_date',
        'duration_days',
        'status',
        'clinic_payment_id',
        'created_by',
        'remarks',
        'activated_at',
        'cancelled_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
        'duration_days' => 'integer',
        'activated_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class, 'clinic_id', 'clinic_id');
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class, 'plan_id', 'plan_id');
    }

    public function payment()
    {
        return $this->belongsTo(ClinicPayment::class, 'clinic_payment_id', 'clinic_payment_id');
    }

    /** Only rows that give (or gave) access to the system. */
    public function scopeActivated($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->whereNotNull('start_date')
            ->whereNotNull('end_date');
    }

    /**
     * Status shown on screen for a single history row:
     * Active / Expiring Soon / Expired / Upcoming / Pending Payment / Payment Failed / Cancelled.
     */
    public function getDisplayStatusAttribute(): string
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            return [
                self::STATUS_PENDING_PAYMENT => 'Pending Payment',
                self::STATUS_PAYMENT_FAILED => 'Payment Failed',
                self::STATUS_CANCELLED => 'Cancelled',
            ][$this->status] ?? ucfirst($this->status);
        }

        $today = today();

        if ($this->start_date && $this->start_date->gt($today)) {
            return 'Upcoming';
        }
        if ($this->end_date && $this->end_date->lt($today)) {
            return 'Expired';
        }
        if ($this->end_date && $today->diffInDays($this->end_date) <= app(\App\Services\SettingsService::class)->expiringSoonDays()) {
            return 'Expiring Soon';
        }

        return 'Active';
    }

    public function getTypeLabelAttribute(): string
    {
        return [
            self::TYPE_TRIAL => 'Free Trial',
            self::TYPE_NEW => 'New',
            self::TYPE_RENEWAL => 'Renewal',
            self::TYPE_MANUAL => 'Manual (Admin)',
            self::TYPE_LEGACY => 'Imported',
        ][$this->type] ?? ucfirst($this->type);
    }
}
