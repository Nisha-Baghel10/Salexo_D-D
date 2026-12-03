<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>{{ $company }}</title>
</head>

<body style="margin:0;padding:0;background:#f3f6f9;font-family:Arial,Helvetica,sans-serif;color:#243B56;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f9;padding:30px 0;">
        <tr>
            <td align="center">
                <table width="540" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:8px;border:1px solid #e5edf5;">
                    <tr>
                        <td style="padding:24px 30px;border-bottom:1px solid #e5edf5;">
                            <h2 style="margin:0;color:#203D69;font-size:20px;">{{ $company }}</h2>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 30px;font-size:14px;line-height:22px;">
                            @if ($kind === 'otp')
                                <p style="margin:0 0 14px;">Hi {{ $demo->name }},</p>
                                <p style="margin:0 0 14px;">Use this code to confirm your demo request:</p>
                                <p style="margin:24px 0;text-align:center;">
                                    <span style="display:inline-block;padding:12px 28px;font-size:28px;letter-spacing:8px;font-weight:bold;color:#203D69;background:#EEF5FA;border-radius:6px;">{{ $otp }}</span>
                                </p>
                                <p style="margin:0 0 14px;">This code is valid for {{ $expiryMinutes }} minutes.</p>
                                <p style="margin:0;color:#70859C;font-size:12px;">If you did not request a demo, please ignore this email. Never share this code with anyone.</p>
                            @elseif ($kind === 'confirmation')
                                <p style="margin:0 0 14px;">Hi {{ $demo->name }},</p>
                                <p style="margin:0 0 14px;">Thank you! Your demo request is confirmed. Our team will contact you within <strong>{{ $contactWithin }}</strong> on <strong>+91 {{ $demo->mobile }}</strong> to schedule a time that suits you.</p>
                                <p style="margin:0;color:#70859C;font-size:12px;">Request reference: DEMO-{{ $demo->demo_request_id }}</p>
                            @else
                                <p style="margin:0 0 14px;">A new <strong>verified</strong> demo request was submitted on the website.</p>
                                <table width="100%" cellpadding="6" cellspacing="0" style="border:1px solid #e5edf5;font-size:13px;">
                                    <tr><td style="color:#70859C;width:35%;">Name</td><td>{{ $demo->name }}</td></tr>
                                    <tr><td style="color:#70859C;">Email</td><td>{{ $demo->email }} (verified)</td></tr>
                                    <tr><td style="color:#70859C;">Mobile</td><td>+91 {{ $demo->mobile }}</td></tr>
                                    @if ($demo->clinic_name)<tr><td style="color:#70859C;">Clinic</td><td>{{ $demo->clinic_name }}</td></tr>@endif
                                    @if ($demo->message)<tr><td style="color:#70859C;">Message</td><td>{{ $demo->message }}</td></tr>@endif
                                    @foreach ((array) $demo->extra_fields as $field)
                                        <tr><td style="color:#70859C;">{{ $field['label'] ?? '' }}</td><td>{{ $field['value'] ?? '' }}</td></tr>
                                    @endforeach
                                    <tr><td style="color:#70859C;">Submitted</td><td>{{ optional($demo->submitted_at)->format('d-m-Y h:i A') }}</td></tr>
                                </table>
                                <p style="margin:16px 0 0;"><a href="{{ route('demo_requests.show', $demo->demo_request_id) }}">Open in Super Admin</a></p>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
