<!DOCTYPE html>
<html lang="en">

<head><meta charset="UTF-8"><title>Invoice {{ $invoice->invoice_number }}</title></head>

<body style="margin:0;padding:0;background:#f3f6f9;font-family:Arial,Helvetica,sans-serif;color:#243B56;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f9;padding:30px 0;">
        <tr>
            <td align="center">
                <table width="540" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:8px;border:1px solid #e5edf5;">
                    <tr><td style="padding:24px 30px;border-bottom:1px solid #e5edf5;"><h2 style="margin:0;color:#203D69;font-size:20px;">{{ $company['name'] ?? config('app.name') }}</h2></td></tr>
                    <tr>
                        <td style="padding:28px 30px;font-size:14px;line-height:22px;">
                            <p style="margin:0 0 14px;">Dear {{ $customer['name'] ?? 'Customer' }},</p>
                            <p style="margin:0 0 14px;">Thank you for your payment. Your subscription <strong>{{ $invoice->plan_name }}</strong> is active
                                @if ($invoice->period_start) from {{ $invoice->period_start->format('d-m-Y') }} to {{ optional($invoice->period_end)->format('d-m-Y') }}@endif.</p>
                            <table width="100%" cellpadding="6" cellspacing="0" style="border:1px solid #e5edf5;font-size:13px;">
                                <tr><td style="color:#70859C;">Invoice number</td><td align="right"><strong>{{ $invoice->invoice_number }}</strong></td></tr>
                                <tr><td style="color:#70859C;">Plan amount</td><td align="right">₹ {{ \App\Services\Money::format($invoice->plan_amount) }}</td></tr>
                                <tr><td style="color:#70859C;">GST</td><td align="right">₹ {{ \App\Services\Money::format($invoice->total_gst) }}</td></tr>
                                <tr><td style="color:#70859C;"><strong>Total paid</strong></td><td align="right"><strong>₹ {{ \App\Services\Money::format($invoice->total_amount) }}</strong></td></tr>
                                <tr><td style="color:#70859C;">Payment reference</td><td align="right">{{ $invoice->order_reference }} / {{ $invoice->razorpay_payment_id }}</td></tr>
                            </table>
                            <p style="margin:16px 0 0;">The tax invoice is attached as a PDF. You can also download it any time from <em>My Subscription</em> in your clinic panel.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
