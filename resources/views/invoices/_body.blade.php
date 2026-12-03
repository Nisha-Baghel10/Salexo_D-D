{{-- Invoice body, shared by the HTML view (print) and the PDF. Uses only the snapshot stored on the invoice. --}}
@php
    $m = fn ($v) => \App\Services\Money::format($v ?? 0);
    $pct = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    $addr = fn ($a) => collect([$a['address'] ?? null, $a['city'] ?? null, trim(($a['state'] ?? '') . ' ' . ($a['pincode'] ?? ''))])->filter()->implode(', ');
@endphp
<table class="inv-head" width="100%">
    <tr>
        <td valign="top">
            <div class="inv-company">{{ ($company['legal_name'] ?? '') ?: ($company['name'] ?? '') }}</div>
            @if (!empty($company['legal_name']) && $company['legal_name'] !== ($company['name'] ?? ''))<div>{{ $company['name'] }}</div>@endif
            <div>{{ $addr($company) }}</div>
            @if (!empty($company['gstin']))<div><b>GSTIN:</b> {{ $company['gstin'] }}</div>@endif
            @if (!empty($company['pan']))<div><b>PAN:</b> {{ $company['pan'] }}</div>@endif
            @if (!empty($company['state']))<div><b>State:</b> {{ $company['state'] }}{{ !empty($company['state_code']) ? ' (' . $company['state_code'] . ')' : '' }}</div>@endif
            <div>{{ collect([$company['email'] ?? null, $company['phone'] ?? null, $company['website'] ?? null])->filter()->implode(' · ') }}</div>
        </td>
        <td valign="top" align="right">
            <div class="inv-title">TAX INVOICE</div>
            <table class="inv-meta">
                <tr><td>Invoice No.</td><td><b>{{ $invoice->invoice_number }}</b></td></tr>
                <tr><td>Invoice Date</td><td>{{ $invoice->invoice_date->format('d-m-Y') }}</td></tr>
                <tr><td>Payment Ref.</td><td>{{ $invoice->order_reference }}</td></tr>
                <tr><td>Status</td><td><b class="paid">{{ strtoupper($invoice->payment_status) }}</b></td></tr>
            </table>
        </td>
    </tr>
</table>

<table class="inv-parties" width="100%">
    <tr>
        <td valign="top" width="55%">
            <div class="lbl">Billed to</div>
            <div class="inv-company small">{{ $customer['clinic_name'] ?? '' }}</div>
            <div>{{ $customer['name'] ?? '' }}</div>
            <div>{{ $addr($customer) }}</div>
            @if (!empty($customer['gstin']))<div><b>GSTIN:</b> {{ $customer['gstin'] }}</div>@endif
            <div>{{ collect([$customer['email'] ?? null, $customer['mobile'] ?? null])->filter()->implode(' · ') }}</div>
        </td>
        <td valign="top">
            <div class="lbl">Place of supply</div>
            <div>{{ $invoice->place_of_supply ?: '-' }}{{ !empty($customer['state_code']) ? ' (' . $customer['state_code'] . ')' : '' }}</div>
            <div class="lbl" style="margin-top:8px">Tax type</div>
            <div>{{ ['intra' => 'Intra-state (CGST + SGST)', 'inter' => 'Inter-state (IGST)'][$invoice->tax_type] ?? 'No GST' }}</div>
        </td>
    </tr>
</table>

<table class="inv-lines" width="100%">
    <thead>
        <tr><th align="left">#</th><th align="left">Description</th><th align="left">SAC</th><th align="left">Period</th><th align="right">Amount (₹)</th></tr>
    </thead>
    <tbody>
        <tr>
            <td>1</td>
            <td><b>{{ $invoice->plan_name }}</b><br><span class="muted">Dental clinic management software subscription</span></td>
            <td>{{ $invoice->sac_code ?: '-' }}</td>
            <td>{{ optional($invoice->period_start)->format('d-m-Y') }}{{ $invoice->period_end ? ' to ' . $invoice->period_end->format('d-m-Y') : '' }}</td>
            <td align="right">{{ $m($invoice->plan_amount) }}</td>
        </tr>
    </tbody>
</table>

<table class="inv-totals" align="right">
    <tr><td>Taxable value</td><td align="right">{{ $m($invoice->plan_amount) }}</td></tr>
    @if ($invoice->tax_type === 'inter')
        <tr><td>IGST @ {{ $pct($invoice->igst_percent) }}%</td><td align="right">{{ $m($invoice->igst_amount) }}</td></tr>
    @else
        <tr><td>SGST @ {{ $pct($invoice->sgst_percent) }}%</td><td align="right">{{ $m($invoice->sgst_amount) }}</td></tr>
        <tr><td>CGST @ {{ $pct($invoice->cgst_percent) }}%</td><td align="right">{{ $m($invoice->cgst_amount) }}</td></tr>
    @endif
    <tr><td>Total GST</td><td align="right">{{ $m($invoice->total_gst) }}</td></tr>
    <tr class="grand"><td>Total ({{ $invoice->currency }})</td><td align="right">₹ {{ $m($invoice->total_amount) }}</td></tr>
</table>
<div style="clear:both"></div>

<p class="words"><b>Amount in words:</b> {{ $amountInWords }}</p>

<table class="inv-pay" width="100%">
    <tr>
        <td><div class="lbl">Payment</div>
            Razorpay · {{ $invoice->payment_method ? ucfirst($invoice->payment_method) : 'Online' }}<br>
            Payment ID: {{ $invoice->razorpay_payment_id ?: '-' }}<br>
            Order ID: {{ $invoice->razorpay_order_id }}<br>
            Paid on: {{ optional($invoice->paid_at)->format('d-m-Y h:i A') }}
        </td>
    </tr>
</table>

@if ($terms)<p class="muted foot">{{ $terms }}</p>@endif
