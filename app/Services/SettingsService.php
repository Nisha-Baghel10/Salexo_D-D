<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Super Admin settings (Settings menu), stored in the `settings` table.
 *
 * Every key has a default below, so the application keeps working before the
 * Super Admin saves anything (and even before the migration is run).
 * All values are cached together and the cache is cleared on save.
 */
class SettingsService
{
    private const CACHE_KEY = 'app_settings_v1';

    /**
     * Key => [default, group]. Groups decide which tab of the Settings page a key belongs to.
     */
    public const DEFINITIONS = [
        // Company / invoice
        'company_name' => ['Salexo', 'company'],
        'company_legal_name' => ['', 'company'],
        'company_gstin' => ['', 'company'],
        'company_pan' => ['', 'company'],
        'company_address' => ['', 'company'],
        'company_city' => ['', 'company'],
        'company_state' => ['Gujarat', 'company'],
        'company_pincode' => ['', 'company'],
        'company_email' => ['hello@salexo.com', 'company'],
        'company_phone' => ['', 'company'],
        'company_website' => ['', 'company'],
        'support_hours' => ['Mon–Sat, 9am – 8pm', 'company'],

        // Invoice numbering
        'invoice_prefix' => ['App-Dent-2627', 'invoice'],
        'invoice_start_sequence' => ['1', 'invoice'],
        'invoice_number_padding' => ['2', 'invoice'],
        'invoice_sac_code' => ['', 'invoice'],
        'invoice_terms' => ['This is a computer generated invoice and does not require a signature.', 'invoice'],
        'order_reference_prefix' => ['SALEXO-DENT', 'invoice'],

        // GST
        'gst_enabled' => ['1', 'gst'],
        'gst_mode' => ['auto', 'gst'], // auto = CGST+SGST within company state, IGST otherwise; intra = always CGST+SGST
        'sgst_percent' => ['9.00', 'gst'],
        'cgst_percent' => ['9.00', 'gst'],
        'igst_percent' => ['18.00', 'gst'],

        // Subscription
        'trial_days' => [null, 'subscription'],          // null = config('subscription.trial_days')
        'expiring_soon_days' => [null, 'subscription'],  // null = config('subscription.expiring_soon_days')
        'allow_paid_plan_at_registration' => ['1', 'subscription'],

        // Request a demo
        'demo_contact_within' => ['24 hours', 'demo'],
        'demo_notify_email' => ['', 'demo'],
    ];

    private ?array $values = null;

    public function get(string $key, $default = null)
    {
        $values = $this->all();

        if (array_key_exists($key, $values) && $values[$key] !== null && $values[$key] !== '') {
            return $values[$key];
        }

        if ($default !== null) {
            return $default;
        }

        return self::DEFINITIONS[$key][0] ?? null;
    }

    /** All stored values (without defaults). */
    public function all(): array
    {
        if ($this->values !== null) {
            return $this->values;
        }

        try {
            return $this->values = Cache::rememberForever(self::CACHE_KEY, function () {
                if (!Schema::hasTable('settings')) {
                    return [];
                }

                return Setting::pluck('value', 'key')->all();
            });
        } catch (\Throwable $e) {
            return $this->values = [];
        }
    }

    /** Value of every defined key, default applied. */
    public function resolved(): array
    {
        $out = [];
        foreach (array_keys(self::DEFINITIONS) as $key) {
            $out[$key] = $this->get($key);
        }
        $out['trial_days'] = $this->trialDays();
        $out['expiring_soon_days'] = $this->expiringSoonDays();

        return $out;
    }

    public function setMany(array $values, ?int $userId = null): void
    {
        foreach ($values as $key => $value) {
            if (!array_key_exists($key, self::DEFINITIONS)) {
                continue;
            }

            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => is_null($value) ? null : (string) $value, 'updated_by' => $userId]
            );
        }

        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->values = null;
    }

    // ------------------------------------------------------------------
    // Typed helpers
    // ------------------------------------------------------------------

    public function trialDays(): int
    {
        return max(1, (int) $this->get('trial_days', config('subscription.trial_days', 14)));
    }

    public function expiringSoonDays(): int
    {
        return max(0, (int) $this->get('expiring_soon_days', config('subscription.expiring_soon_days', 7)));
    }

    public function gstEnabled(): bool
    {
        return (string) $this->get('gst_enabled') === '1';
    }

    public function companyStateCode(): ?string
    {
        return IndianStates::codeFor($this->get('company_state'))
            ?: IndianStates::codeFromGstin($this->get('company_gstin'));
    }

    public function company(): array
    {
        $keys = [
            'company_name', 'company_legal_name', 'company_gstin', 'company_pan', 'company_address',
            'company_city', 'company_state', 'company_pincode', 'company_email', 'company_phone', 'company_website',
        ];

        $company = [];
        foreach ($keys as $key) {
            $company[substr($key, 8)] = (string) $this->get($key);
        }
        $company['state_code'] = $this->companyStateCode();

        return $company;
    }
}
