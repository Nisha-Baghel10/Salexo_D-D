<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegalDocument extends Model
{
    public const TYPE_TERMS = 'terms';
    public const TYPE_PRIVACY = 'privacy';

    public const TYPES = [
        self::TYPE_TERMS => 'Terms & Conditions',
        self::TYPE_PRIVACY => 'Privacy Policy',
    ];

    protected $table = 'legal_documents';
    protected $primaryKey = 'legal_document_id';

    protected $fillable = [
        'type', 'title', 'version', 'summary', 'content', 'is_published', 'published_at',
        'effective_date', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'is_published' => 'integer',
        'published_at' => 'datetime',
        'effective_date' => 'date',
    ];

    public static function current(string $type): ?self
    {
        return static::where('type', $type)->where('is_published', 1)->latest('published_at')->first();
    }

    public function acceptances()
    {
        return $this->hasMany(ClinicTermsAcceptance::class, 'legal_document_id', 'legal_document_id');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    public function contentHash(): string
    {
        return hash('sha256', $this->title . "\n" . $this->version . "\n" . $this->content);
    }
}
