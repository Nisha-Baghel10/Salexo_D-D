<?php

/*
|--------------------------------------------------------------------------
| Clinic Subscription Settings
|--------------------------------------------------------------------------
| All values can be changed from .env without touching the code.
*/

return [

    // Free trial given to every new clinic. Start = today, End = today + N days.
    'trial_days' => (int) env('SUBSCRIPTION_TRIAL_DAYS', 14),

    // A subscription is shown as "Expiring Soon" when this many days or fewer remain.
    'expiring_soon_days' => (int) env('SUBSCRIPTION_EXPIRING_SOON_DAYS', 7),

    'currency' => env('SUBSCRIPTION_CURRENCY', 'INR'),

    'otp' => [
        // Channel used to deliver the registration OTP. Only "email" is implemented.
        // To add WhatsApp later: create a class implementing App\Services\Otp\OtpChannel
        // and register it in App\Services\Otp\OtpService::channel().
        'channel' => env('OTP_CHANNEL', 'email'),
        'length' => 6,
        'expiry_minutes' => (int) env('OTP_EXPIRY_MINUTES', 10),
        'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),
        'resend_cooldown_seconds' => (int) env('OTP_RESEND_COOLDOWN_SECONDS', 60),
    ],
];
