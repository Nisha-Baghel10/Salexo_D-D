<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DemoRequest extends Model
{
    public const STATUSES = [
        'pending' => 'Pending',
        'contacted' => 'Contacted',
        'demo_scheduled' => 'Demo Scheduled',
        'completed' => 'Completed',
        'rejected' => 'Rejected',
    ];

    public const STATUS_BADGES = [
        'pending' => 'bg-warning',
        'contacted' => 'bg-info',
        'demo_scheduled' => 'bg-primary',
        'completed' => 'bg-success',
        'rejected' => 'bg-danger',
    ];

    protected $table = 'demo_requests';
    protected $primaryKey = 'demo_request_id';

    protected $fillable = [
        'request_token', 'name', 'email', 'mobile', 'clinic_name', 'message', 'extra_fields',
        'is_email_verified', 'email_verified_at', 'otp_hash', 'otp_sent_at', 'otp_expires_at',
        'otp_attempts', 'otp_send_count', 'status', 'demo_scheduled_at', 'admin_remarks',
        'status_updated_by', 'status_updated_at', 'submitted_at', 'source_page', 'ip_address', 'user_agent',
    ];

    protected $hidden = ['otp_hash', 'request_token'];

    protected $casts = [
        'extra_fields' => 'array',
        'is_email_verified' => 'integer',
        'email_verified_at' => 'datetime',
        'otp_sent_at' => 'datetime',
        'otp_expires_at' => 'datetime',
        'demo_scheduled_at' => 'datetime',
        'status_updated_at' => 'datetime',
        'submitted_at' => 'datetime',
        'otp_attempts' => 'integer',
        'otp_send_count' => 'integer',
    ];

    public function statusUpdater()
    {
        return $this->belongsTo(User::class, 'status_updated_by', 'id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getStatusBadgeAttribute(): string
    {
        return self::STATUS_BADGES[$this->status] ?? 'bg-secondary';
    }
}
