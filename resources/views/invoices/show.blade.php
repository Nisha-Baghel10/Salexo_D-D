@extends('layouts.app')

@section('title', 'Invoice ' . $invoice->invoice_number)

@section('content')
    <style>
        .invoice-sheet { max-width: 860px; margin: 0 auto; background: #fff; padding: 36px 40px; border: 1px solid #e5edf5; border-radius: 8px; font-size: 13px; color: #1f2f46; }
        .invoice-sheet table { border-collapse: collapse; width: auto; }
        /* the admin theme styles every table globally; reset inside the invoice */
        .invoice-sheet table, .invoice-sheet tr, .invoice-sheet td, .invoice-sheet th { background: transparent !important; text-align: left !important; vertical-align: top; box-shadow: none !important; }
        .invoice-sheet td, .invoice-sheet th { border: 0 !important; }
        .invoice-sheet [align="right"] { text-align: right !important; }
        .invoice-sheet .inv-head, .invoice-sheet .inv-parties, .invoice-sheet .inv-lines, .invoice-sheet .inv-pay { width: 100%; }
        .invoice-sheet .inv-meta td { border: 0 !important; }
        .invoice-sheet .inv-company { font-size: 19px; font-weight: 700; color: #203D69; }
        .invoice-sheet .inv-company.small { font-size: 15px; }
        .invoice-sheet .inv-title { font-size: 22px; font-weight: 800; color: #203D69; letter-spacing: 1px; margin-bottom: 6px; }
        .invoice-sheet .inv-meta td { padding: 2px 0 2px 14px; }
        .invoice-sheet .inv-head { border-bottom: 2px solid #203D69; margin-bottom: 14px; }
        .invoice-sheet .inv-head > tbody > tr > td { padding-bottom: 12px; }
        .invoice-sheet .inv-head > tbody > tr > td[align="right"] > * { margin-left: auto; }
        .invoice-sheet .lbl { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #70859C; margin-bottom: 2px; }
        .invoice-sheet .inv-parties td { padding: 10px 12px; border: 1px solid #dfe7f1 !important; }
        .invoice-sheet .inv-lines { margin-top: 16px; }
        .invoice-sheet .inv-lines th { background: #203D69 !important; color: #fff; padding: 8px 10px; }
        .invoice-sheet .inv-lines td { padding: 10px; border-bottom: 1px solid #dfe7f1 !important; vertical-align: top; }
        .invoice-sheet .inv-totals { margin-top: 12px; min-width: 340px; float: right; }
        .invoice-sheet .inv-totals td { padding: 6px 10px; border-bottom: 1px solid #eef2f7 !important; }
        .invoice-sheet .inv-totals .grand td { font-weight: 800; font-size: 15px; background: #EEF5FA !important; color: #203D69; border-bottom: 2px solid #203D69 !important; }
        .invoice-sheet .words { margin-top: 16px; }
        .invoice-sheet .inv-pay td { padding: 10px 12px; border: 1px solid #dfe7f1 !important; }
        .invoice-sheet .muted { color: #70859C; }
        .invoice-sheet .paid { color: #17a673; }
        .invoice-sheet .foot { margin-top: 18px; text-align: center; font-size: 11px; }
        @media print {
            .app-menu, #page-topbar, .footer, .no-print, .vertical-overlay { display: none !important; }
            .main-content { margin: 0 !important; } .page-content { padding: 0 !important; }
            .invoice-sheet { border: 0; padding: 0; max-width: none; }
        }
    </style>
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                @include('common.alert')
                <div class="d-flex justify-content-between align-items-center mb-3 no-print">
                    <a href="{{ $backUrl }}" class="btn btn-sm btn-light"><i class="ri-arrow-left-line align-middle"></i> Back</a>
                    <div class="d-flex gap-2">
                        <button type="button" onclick="window.print()" class="btn btn-sm btn-soft-primary"><i class="ri-printer-line align-middle"></i> Print</button>
                        <a href="{{ $downloadUrl }}" class="btn btn-sm btn-primary"><i class="ri-download-2-line align-middle"></i> Download PDF</a>
                        @if ($emailUrl)
                            <form method="POST" action="{{ $emailUrl }}" onsubmit="return confirm('Email this invoice to {{ $customer['email'] ?? 'the customer' }}?');">@csrf
                                <button class="btn btn-sm btn-soft-success"><i class="ri-mail-send-line align-middle"></i> Email to clinic</button></form>
                        @endif
                    </div>
                </div>
                <div class="invoice-sheet">
                    @include('invoices._body')
                </div>
            </div>
        </div>
    </div>
@endsection
