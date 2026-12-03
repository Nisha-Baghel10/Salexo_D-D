<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Verification Code</title>
</head>

<body style="margin:0;padding:0;background:#f3f6f9;font-family:Arial,Helvetica,sans-serif;color:#243B56;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f9;padding:30px 0;">
        <tr>
            <td align="center">
                <table width="520" cellpadding="0" cellspacing="0"
                    style="background:#ffffff;border-radius:8px;border:1px solid #e5edf5;">
                    <tr>
                        <td style="padding:24px 30px;border-bottom:1px solid #e5edf5;">
                            <h2 style="margin:0;color:#203D69;font-size:20px;">{{ config('app.name') }}</h2>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 30px;font-size:14px;line-height:22px;">
                            <p style="margin:0 0 14px;">Dear {{ $clinic->doctor ?: $clinic->name }},</p>
                            <p style="margin:0 0 14px;">
                                Thank you for registering <strong>{{ $clinic->name }}</strong>.
                                Use the code below to verify your email address.
                            </p>
                            <p style="margin:24px 0;text-align:center;">
                                <span
                                    style="display:inline-block;padding:12px 28px;font-size:28px;letter-spacing:8px;font-weight:bold;color:#203D69;background:#EEF5FA;border-radius:6px;">
                                    {{ $otp }}
                                </span>
                            </p>
                            <p style="margin:0 0 14px;">This code is valid for {{ $expiryMinutes }} minutes.</p>
                            <p style="margin:0;color:#70859C;font-size:12px;">
                                If you did not register, please ignore this email. Never share this code with anyone.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
