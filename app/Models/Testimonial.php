<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    public const UPLOAD_DIR = 'upload/testimonials';

    protected $table = 'testimonials';
    protected $primaryKey = 'testimonial_id';

    protected $fillable = [
        'customer_name', 'designation', 'tag', 'description', 'image', 'rating',
        'sort_order', 'iStatus', 'isDelete', 'created_by', 'strIP',
    ];

    protected $casts = [
        'rating' => 'integer',
        'sort_order' => 'integer',
        'iStatus' => 'integer',
        'isDelete' => 'integer',
    ];

    public function scopeNotDeleted($query)
    {
        return $query->where('isDelete', 0);
    }

    public function scopeActive($query)
    {
        return $query->notDeleted()->where('iStatus', 1);
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset(self::UPLOAD_DIR . '/' . $this->image) : null;
    }

    /** Shape used by the website testimonials widget (js/main.js). */
    public function toWebsiteArray(): array
    {
        return [
            'n' => $this->customer_name,
            'r' => (string) $this->designation,
            'tag' => (string) $this->tag,
            'q' => $this->description,
            'img' => $this->image_url,
            'rating' => max(1, min(5, (int) $this->rating)),
        ];
    }
}
