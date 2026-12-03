<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Registration confirmed</title>
</head>

<body style="margin:0;padding:0;background:#f3f6f9;font-family:Arial,Helvetica,sans-serif;color:#243B56;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f9;padding:30px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:8px;border:1px solid #e5edf5;">
                    <tr>
                        <td style="padding:24px 30px;border-bottom:1px solid #e5edf5;">
                            <h2 style="margin:0;color:#203D69;font-size:20px;">{{ $company }}</h2>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 30px;font-size:14px;line-height:22px;">
                            <p style="margin:0 0 14px;">Dear {{ $clinic->doctor ?: $clinic->name }},</p>
                            <p style="margin:0 0 14px;">Your clinic <strong>{{ $clinic->name }}</strong> is registered and your email address is verified.</p>

                            <table width="100%" cellpadding="6" cellspacing="0" style="border:1px solid #e5edf5;border-radius:6px;font-size:13px;margin:0 0 18px;">
                                <tr><td style="color:#70859C;width:40%;">Login mobile number</td><td><strong>{{ $clinic->mobile_no }}</strong></td></tr>
                                <tr><td style="color:#70859C;">Email</td><td>{{ $clinic->email }}</td></tr>
                                @if ($subscription)
                                    <tr><td style="color:#70859C;">Plan</td><td>{{ $subscription->plan_name }}</td></tr>
                                    <tr><td style="color:#70859C;">Valid from</td><td>{{ $subscription->start_date->format('d-m-Y') }}</td></tr>
                                    <tr><td style="color:#70859C;">Valid until</td><td>{{ $subscription->end_date->format('d-m-Y') }}</td></tr>
                                @elseif ($plan)
                                    <tr><td style="color:#70859C;">Selected plan</td><td>{{ $plan->name }} (₹{{ number_format($plan->price, 2) }} + GST as applicable)</td></tr>
                                    <tr><td style="color:#70859C;">Next step</td><td>Log in and complete the payment to activate your plan.</td></tr>
                                @endif
                            </table>

                            <p style="margin:0 0 20px;text-align:center;">
                                <a href="{{ $loginUrl }}" style="display:inline-block;padding:12px 26px;background:#203D69;color:#fff;border-radius:6px;text-decoration:none;font-weight:bold;">Log in to your clinic</a>
                            </p>

                            @if ($acceptance)
                                <h3 style="margin:24px 0 8px;color:#203D69;font-size:16px;">Terms &amp; Conditions you accepted</h3>
                                <p style="margin:0 0 10px;font-size:13px;color:#70859C;">
                                    {{ $acceptance->title }} · Version {{ $acceptance->version }} ·
                                    Accepted on {{ $acceptance->accepted_at->timezone(config('app.timezone'))->format('d-m-Y h:i A') }}
                                    @if ($acceptance->ip_address) from IP {{ $acceptance->ip_address }} @endif
                                    <br>Reference: {{ substr($acceptance->content_hash, 0, 16) }}
                                </p>
                                <div style="border:1px solid #e5edf5;border-radius:6px;padding:14px 16px;font-size:13px;line-height:20px;color:#3a4a68;">
                                    {!! \App\Services\LegalContent::forDisplay($acceptance->content_snapshot) !!}
                                </div>
                                <p style="margin:10px 0 0;font-size:12px;color:#70859C;">A PDF copy of this version is attached for your records.</p>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
