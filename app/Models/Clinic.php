<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class Clinic extends Authenticatable implements JWTSubject
{
    use HasFactory;

    public $table = 'clinic';
    protected $primaryKey = 'clinic_id';

    protected $fillable = [
        'clinic_id',
        'name',
        'doctor',
        'mobile_no',
        'password',
        'state',
        'city',
        'start_date',
        'end_date',
        'iorder_id',
        'logo',
        'user_id',
        'email',
        'address',
        'casePrefix',
        'casePostfix',
        'iStatus',
        'isDelete',
        'strIP',
        'is_verified',
        'email_verified_at',
        'registration_source',
        'registration_plan_type',
        'registration_plan_id',
        'terms_accepted_at',
        'terms_version',
        'created_at',
        'updated_at'
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'terms_accepted_at' => 'datetime',
    ];

    public function caseCounters()
    {
        return $this->hasMany(ClinicCaseCounters::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function subscriptions()
    {
        return $this->hasMany(ClinicSubscription::class, 'clinic_id', 'clinic_id');
    }

    public function termsAcceptances()
    {
        return $this->hasMany(ClinicTermsAcceptance::class, 'clinic_id', 'clinic_id');
    }

    public function registrationPlan()
    {
        return $this->belongsTo(Plan::class, 'registration_plan_id', 'plan_id');
    }

    public function clinicPayments()
    {
        return $this->hasMany(ClinicPayment::class, 'clinic_id', 'clinic_id');
    }

    /**
     * Tell Laravel that 'mobile_no' is the login field.
     */
    public function getAuthIdentifierName()
    {
        return 'mobile_no';
    }

    /**
     * Get the identifier that will be stored in the JWT token.
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key-value array containing any custom JWT claims.
     */
    public function getJWTCustomClaims()
    {
        return [];
    }
}
