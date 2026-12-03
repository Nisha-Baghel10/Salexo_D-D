<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClinicTermsAcceptance extends Model
{
    protected $table = 'clinic_terms_acceptances';

    protected $fillable = [
        'clinic_id', 'legal_document_id', 'document_type', 'version', 'title',
        'content_snapshot', 'content_hash', 'accepted_at', 'ip_address', 'user_agent', 'emailed_at',
    ];

    protected $casts = [
        'accepted_at' => 'datetime',
        'emailed_at' => 'datetime',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class, 'clinic_id', 'clinic_id');
    }

    public function document()
    {
        return $this->belongsTo(LegalDocument::class, 'legal_document_id', 'legal_document_id');
    }
}
