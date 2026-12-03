<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\IndianStates;
use App\Services\InvoiceService;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Super Admin → Settings: company & invoice details, GST, invoice numbering, trial and demo settings. */
class SettingsController extends Controller
{
    public function edit(SettingsService $settings, InvoiceService $invoices)
    {
        return view('admin.settings.edit', [
            'values' => $settings->resolved(),
            'states' => IndianStates::names(),
            'nextInvoiceNumber' => $invoices->previewNextNumber(),
            'tab' => session('settings_tab', request('tab', 'company')),
        ]);
    }

    public function update(Request $request, SettingsService $settings)
    {
        $data = $request->validate([
            'company_name' => 'required|string|max:150',
            'company_legal_name' => 'nullable|string|max:150',
            'company_gstin' => ['nullable', 'string', 'size:15', 'regex:/^[0-9]{2}[A-Z0-9]{13}$/i'],
            'company_pan' => ['nullable', 'string', 'size:10', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/i'],
            'company_address' => 'nullable|string|max:255',
            'company_city' => 'nullable|string|max:100',
            'company_state' => 'required|string|in:' . implode(',', IndianStates::names()),
            'company_pincode' => 'nullable|digits:6',
            'company_email' => 'required|email|max:150',
            'company_phone' => 'nullable|string|max:30',
            'company_website' => 'nullable|url|max:150',
            'support_hours' => 'nullable|string|max:100',

            'invoice_prefix' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9][A-Za-z0-9\-\/]*$/'],
            'invoice_start_sequence' => 'required|integer|min:1|max:999999',
            'invoice_number_padding' => 'required|integer|min:1|max:8',
            'invoice_sac_code' => 'nullable|string|max:20',
            'invoice_terms' => 'nullable|string|max:500',
            'order_reference_prefix' => ['required', 'string', 'max:25', 'regex:/^[A-Za-z0-9][A-Za-z0-9\-]*$/'],

            'gst_enabled' => 'required|in:0,1',
            'gst_mode' => 'required|in:auto,intra',
            'sgst_percent' => 'required|numeric|min:0|max:50|regex:/^\d+(\.\d{1,2})?$/',
            'cgst_percent' => 'required|numeric|min:0|max:50|regex:/^\d+(\.\d{1,2})?$/',
            'igst_percent' => 'required|numeric|min:0|max:100|regex:/^\d+(\.\d{1,2})?$/',

            'trial_days' => 'required|integer|min:1|max:365',
            'expiring_soon_days' => 'required|integer|min:0|max:60',
            'allow_paid_plan_at_registration' => 'required|in:0,1',

            'demo_contact_within' => 'required|string|max:50',
            'demo_notify_email' => 'nullable|email|max:150',
            'tab' => 'nullable|string|max:20',
        ], [
            'company_gstin.regex' => 'GSTIN must be 15 characters: 2-digit state code followed by 13 letters/digits.',
            'invoice_prefix.regex' => 'The prefix may contain letters, numbers, "-" and "/" only.',
            'order_reference_prefix.regex' => 'The prefix may contain letters, numbers and "-" only.',
            'sgst_percent.regex' => 'Use at most 2 decimals.', 'cgst_percent.regex' => 'Use at most 2 decimals.', 'igst_percent.regex' => 'Use at most 2 decimals.',
        ]);

        $tab = $data['tab'] ?? 'company';
        unset($data['tab']);

        foreach (['company_gstin', 'company_pan'] as $key) {
            $data[$key] = !empty($data[$key]) ? strtoupper($data[$key]) : null;
        }
        foreach (['sgst_percent', 'cgst_percent', 'igst_percent'] as $key) {
            $data[$key] = number_format((float) $data[$key], 2, '.', '');
        }

        // A new invoice prefix gets its own counter. If the Super Admin changes only the prefix,
        // the new series starts again from 01 (the old prefix's counter is kept untouched).
        $oldPrefix = $settings->get('invoice_prefix');
        $prefixChanged = $data['invoice_prefix'] !== $oldPrefix;
        if ($prefixChanged && (int) $data['invoice_start_sequence'] === (int) $settings->get('invoice_start_sequence')) {
            $data['invoice_start_sequence'] = 1;
        }

        $settings->setMany($data, Auth::id());

        $message = 'Settings saved.';
        if ($prefixChanged) {
            $message .= ' New invoices will be numbered ' . $data['invoice_prefix'] . '-' . str_pad((string) $data['invoice_start_sequence'], (int) $data['invoice_number_padding'], '0', STR_PAD_LEFT)
                . ' onwards. Invoices already issued keep their numbers.';
        }

        return redirect()->route('settings.edit')->with('success', $message)->with('settings_tab', $tab);
    }
}
