<?php

namespace App\Services;

/**
 * Works out GST on a subscription amount.
 *
 * Rules (all configurable in Super Admin → Settings → GST):
 * - GST disabled              -> no tax.
 * - Mode "intra"              -> always CGST + SGST.
 * - Mode "auto" (default)     -> place of supply = customer GSTIN state code, or the billing state.
 *                                Same state as the company -> CGST + SGST, other state -> IGST.
 *                                If the customer state is unknown, CGST + SGST is used.
 * GST is added on top of the plan price: ₹10,000 + 9% SGST + 9% CGST = ₹11,800.
 */
class GstCalculator
{
    public const TYPE_INTRA = 'intra';
    public const TYPE_INTER = 'inter';
    public const TYPE_NONE = 'none';

    private SettingsService $settings;

    public function __construct(SettingsService $settings)
    {
        $this->settings = $settings;
    }

    /**
     * @param string|int|float $amount taxable value (plan price)
     * @return array<string,string> amounts as "0.00" strings, ready to be saved in decimal columns
     */
    public function calculate($amount, ?string $billingState = null, ?string $gstin = null): array
    {
        $base = Money::toPaise($amount);
        $customerCode = IndianStates::codeFromGstin($gstin) ?: IndianStates::codeFor($billingState);
        $placeOfSupply = $customerCode ? IndianStates::nameFor($customerCode) : ($billingState ?: null);

        $result = [
            'tax_type' => self::TYPE_NONE,
            'place_of_supply' => $placeOfSupply,
            'plan_amount' => Money::fromPaise($base),
            'sgst_percent' => '0.00', 'sgst_amount' => '0.00',
            'cgst_percent' => '0.00', 'cgst_amount' => '0.00',
            'igst_percent' => '0.00', 'igst_amount' => '0.00',
            'total_gst' => '0.00',
            'total_amount' => Money::fromPaise($base),
        ];

        if (!$this->settings->gstEnabled()) {
            return $result;
        }

        $companyCode = $this->settings->companyStateCode();
        $isInter = $this->settings->get('gst_mode') === 'auto'
            && $customerCode && $companyCode && $customerCode !== $companyCode;

        if ($isInter) {
            $igstBp = Money::toBasisPoints($this->settings->get('igst_percent'));
            $igst = Money::percentOf($base, $igstBp);

            return array_merge($result, [
                'tax_type' => self::TYPE_INTER,
                'igst_percent' => Money::fromPaise($igstBp),
                'igst_amount' => Money::fromPaise($igst),
                'total_gst' => Money::fromPaise($igst),
                'total_amount' => Money::fromPaise($base + $igst),
            ]);
        }

        $sgstBp = Money::toBasisPoints($this->settings->get('sgst_percent'));
        $cgstBp = Money::toBasisPoints($this->settings->get('cgst_percent'));
        $sgst = Money::percentOf($base, $sgstBp);
        $cgst = Money::percentOf($base, $cgstBp);

        return array_merge($result, [
            'tax_type' => self::TYPE_INTRA,
            'place_of_supply' => $placeOfSupply ?: IndianStates::nameFor($companyCode),
            'sgst_percent' => Money::fromPaise($sgstBp),
            'sgst_amount' => Money::fromPaise($sgst),
            'cgst_percent' => Money::fromPaise($cgstBp),
            'cgst_amount' => Money::fromPaise($cgst),
            'total_gst' => Money::fromPaise($sgst + $cgst),
            'total_amount' => Money::fromPaise($base + $sgst + $cgst),
        ]);
    }
}
