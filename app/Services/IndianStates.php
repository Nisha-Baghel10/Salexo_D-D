<?php

namespace App\Services;

/**
 * Indian states / union territories with their GST state codes
 * (the first two digits of a GSTIN). Used to decide the place of supply.
 */
class IndianStates
{
    public const STATES = [
        '35' => 'Andaman and Nicobar Islands',
        '37' => 'Andhra Pradesh',
        '12' => 'Arunachal Pradesh',
        '18' => 'Assam',
        '10' => 'Bihar',
        '04' => 'Chandigarh',
        '22' => 'Chhattisgarh',
        '26' => 'Dadra and Nagar Haveli and Daman and Diu',
        '07' => 'Delhi',
        '30' => 'Goa',
        '24' => 'Gujarat',
        '06' => 'Haryana',
        '02' => 'Himachal Pradesh',
        '01' => 'Jammu and Kashmir',
        '20' => 'Jharkhand',
        '29' => 'Karnataka',
        '32' => 'Kerala',
        '38' => 'Ladakh',
        '31' => 'Lakshadweep',
        '23' => 'Madhya Pradesh',
        '27' => 'Maharashtra',
        '14' => 'Manipur',
        '17' => 'Meghalaya',
        '15' => 'Mizoram',
        '13' => 'Nagaland',
        '21' => 'Odisha',
        '34' => 'Puducherry',
        '03' => 'Punjab',
        '08' => 'Rajasthan',
        '11' => 'Sikkim',
        '33' => 'Tamil Nadu',
        '36' => 'Telangana',
        '16' => 'Tripura',
        '09' => 'Uttar Pradesh',
        '05' => 'Uttarakhand',
        '19' => 'West Bengal',
    ];

    /** Common alternative spellings typed into the free-text state field. */
    private const ALIASES = [
        'new delhi' => '07', 'nct of delhi' => '07', 'orissa' => '21', 'pondicherry' => '34',
        'uttaranchal' => '05', 'daman and diu' => '26', 'dadra and nagar haveli' => '26',
        'j&k' => '01', 'jammu & kashmir' => '01', 'andaman & nicobar islands' => '35', 'up' => '09',
        'mp' => '23', 'tn' => '33', 'ap' => '37', 'wb' => '19',
    ];

    public static function names(): array
    {
        $names = array_values(self::STATES);
        sort($names);

        return $names;
    }

    public static function codeFor(?string $state): ?string
    {
        $needle = strtolower(trim(preg_replace('/\s+/', ' ', (string) $state)));
        if ($needle === '') {
            return null;
        }

        foreach (self::STATES as $code => $name) {
            if (strtolower($name) === $needle) {
                return (string) $code;
            }
        }

        return self::ALIASES[$needle] ?? null;
    }

    public static function nameFor(?string $code): ?string
    {
        return self::STATES[(string) $code] ?? null;
    }

    public static function codeFromGstin(?string $gstin): ?string
    {
        $gstin = strtoupper(trim((string) $gstin));

        if (!preg_match('/^[0-9]{2}[A-Z0-9]{13}$/', $gstin)) {
            return null;
        }

        $code = substr($gstin, 0, 2);

        return isset(self::STATES[$code]) ? $code : null;
    }
}
