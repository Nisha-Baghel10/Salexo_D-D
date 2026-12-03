<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClinicOtpVerification extends Model
{
    public $table = 'clinic_otp_verifications';

    protected $fillable = [
        'clinic_id',
        'channel',
        'destination',
        'purpose',
        'otp_hash',
        'attempts',
        'expires_at',
        'verified_at',
        'strIP',
    ];

    protected $hidden = [
        'otp_hash',
    ];

    protected $casts = [
        'attempts' => 'integer',
        'expires_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class, 'clinic_id', 'clinic_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
