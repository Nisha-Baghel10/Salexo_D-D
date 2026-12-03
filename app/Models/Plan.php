<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Plan extends Model
{
    use HasFactory;

    public $table = 'plans';
    protected $primaryKey = 'plan_id';

    protected $fillable = [
        'name',
        'tagline',
        'description',
        'features',
        'is_featured',
        'show_on_website',
        'sort_order',
        'price',
        'start_date',
        'end_date',
        'duration_days',
        'iStatus',
        'isDelete',
        'strIP',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
        'duration_days' => 'integer',
        'iStatus' => 'integer',
        'isDelete' => 'integer',
        'is_featured' => 'integer',
        'show_on_website' => 'integer',
        'sort_order' => 'integer',
    ];

    /**
     * Total days of a fixed calendar period, counting both start and end date.
     */
    public static function daysBetween($startDate, $endDate): int
    {
        return Carbon::parse($startDate)->startOfDay()->diffInDays(Carbon::parse($endDate)->startOfDay()) + 1;
    }

    /** Plans that are switched on and not deleted. */
    public function scopeActive($query)
    {
        return $query->where('iStatus', 1)->where('isDelete', 0);
    }

    /** Active plans whose period has not finished yet (can still be bought). */
    public function scopePurchasable($query)
    {
        return $query->active()->whereDate('end_date', '>=', today());
    }

    /** Active, purchasable plans that the Super Admin chose to show on the website. */
    public function scopeForWebsite($query)
    {
        return $query->purchasable()->where('show_on_website', 1)->orderBy('sort_order')->orderBy('price');
    }

    /** Features as an array (stored one per line). */
    public function getFeatureListAttribute(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $this->features))));
    }

    public function subscriptions()
    {
        return $this->hasMany(ClinicSubscription::class, 'plan_id', 'plan_id');
    }
}
