<?php

namespace App\Services\Otp;

use App\Models\Clinic;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class WhatsappOtpChannel implements OtpChannel
{
    public function name(): string
    {
        return 'whatsapp';
    }

    public function destination(Clinic $clinic): string
    {
        $mobile = preg_replace(
            '/\D/',
            '',
            (string) $clinic->mobile_no
        );

        if (strlen($mobile) === 10) {
            $mobile = '91' . $mobile;
        }

        if (!preg_match('/^91[6-9][0-9]{9}$/', $mobile)) {
            throw new RuntimeException(
                'Invalid WhatsApp mobile number.'
            );
        }

        return $mobile;
    }

    public function send(
        Clinic $clinic,
        string $otp,
        int $expiryMinutes
    ): void {

        $whatsappToken = config('services.whatsapp.token');

        $phoneNumberId = config(
            'services.whatsapp.phone_number_id',
            '658603253999245'
        );

        $apiVersion = 'v24.0';

        $recipient = $this->destination($clinic);

        if (empty($whatsappToken)) {
            throw new RuntimeException(
                'WHATSAPP_TOKEN is missing.'
            );
        }

        if (empty($phoneNumberId)) {
            throw new RuntimeException(
                'WHATSAPP_PHONE_NUMBER_ID is missing.'
            );
        }

        $response = Http::withToken($whatsappToken)
            ->timeout(30)
            ->post(
                "https://graph.facebook.com/{$apiVersion}/{$phoneNumberId}/messages",
                [
                    "messaging_product" => "whatsapp",

                    "to" => $recipient,

                    "type" => "template",

                    "template" => [

                        "name" => "otp_sending1",

                        "language" => [
                            "code" => "en_US"
                        ],

                        "components" => [

                            [
                                "type" => "body",

                                "parameters" => [
                                    [
                                        "type" => "text",
                                        "text" => $otp
                                    ]
                                ]
                            ],

                            [
                                "type" => "button",

                                "sub_type" => "url",

                                "index" => "0",

                                "parameters" => [
                                    [
                                        "type" => "text",
                                        "text" => $otp
                                    ]
                                ]
                            ]

                        ]

                    ]

                ]
            );

        if ($response->successful()) {

            Log::info('WhatsApp Registration OTP Accepted', [
                'clinic_id' => $clinic->clinic_id,
                'message_id' => $response->json('messages.0.id')
            ]);
        } else {

            Log::error('WhatsApp Registration OTP Failed', [
                'clinic_id' => $clinic->clinic_id,
                'status' => $response->status(),
                'error_code' => $response->json('error.code'),
                'error_message' => $response->json('error.message')
            ]);

            throw new RuntimeException(
                $response->json('error.message')
                    ?? 'WhatsApp OTP sending failed.'
            );
        }
    }
}
