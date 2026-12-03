<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>{{ $invoice->invoice_number }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1f2f46; }
        table { border-collapse: collapse; }
        .inv-company { font-size: 16px; font-weight: bold; color: #203D69; }
        .inv-company.small { font-size: 12px; }
        .inv-title { font-size: 20px; font-weight: bold; color: #203D69; letter-spacing: 1px; margin-bottom: 6px; }
        .inv-meta td { padding: 2px 0 2px 12px; }
        .inv-head { border-bottom: 2px solid #203D69; padding-bottom: 10px; margin-bottom: 12px; }
        .inv-head td { padding-bottom: 10px; }
        .lbl { font-size: 9px; text-transform: uppercase; letter-spacing: 1px; color: #70859C; margin-bottom: 2px; }
        .inv-parties td { padding: 8px 10px; border: 1px solid #dfe7f1; }
        .inv-lines { margin-top: 14px; }
        .inv-lines th { background: #203D69; color: #fff; padding: 7px 8px; font-size: 10px; }
        .inv-lines td { padding: 8px; border-bottom: 1px solid #dfe7f1; vertical-align: top; }
        .inv-totals { margin-top: 10px; width: 46%; }
        .inv-totals td { padding: 5px 8px; border-bottom: 1px solid #eef2f7; }
        .inv-totals .grand td { font-weight: bold; font-size: 12px; background: #EEF5FA; color: #203D69; border-bottom: 2px solid #203D69; }
        .words { margin-top: 14px; }
        .inv-pay td { padding: 8px 10px; border: 1px solid #dfe7f1; }
        .muted { color: #70859C; }
        .paid { color: #17a673; }
        .foot { margin-top: 16px; font-size: 9px; text-align: center; }
    </style>
</head>

<body>
    @include('invoices._body')
</body>

</html>
