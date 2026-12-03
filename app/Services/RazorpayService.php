<?php

namespace App\Services;

use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;
use RuntimeException;

/**
 * Thin wrapper around the official Razorpay PHP SDK (razorpay/razorpay).
 * Keys are read from config/services.php, which reads them from .env.
 */
class RazorpayService
{
    private ?Api $api = null;

    public function keyId(): string
    {
        return (string) config('services.razorpay.key');
    }

    public function isConfigured(): bool
    {
        return config('services.razorpay.key') && config('services.razorpay.secret');
    }

    private function api(): Api
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Razorpay is not configured. Set RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET in .env.');
        }

        return $this->api ??= new Api(config('services.razorpay.key'), config('services.razorpay.secret'));
    }

    /**
     * Create a Razorpay order. Returns the order id (order_XXXX).
     */
    public function createOrder(int $amountInPaise, string $currency, string $receipt, array $notes = []): string
    {
        $order = $this->api()->order->create([
            'amount' => $amountInPaise,
            'currency' => $currency,
            'receipt' => $receipt,
            'payment_capture' => 1, // capture automatically
            'notes' => $notes,
        ]);

        return $order['id'];
    }

    /**
     * Checks the signature Razorpay Checkout returns to the browser.
     * The signature is an HMAC-SHA256 of "order_id|payment_id" with the key secret,
     * so it cannot be faked from the frontend.
     */
    public function isValidPaymentSignature(string $orderId, string $paymentId, string $signature): bool
    {
        try {
            $this->api()->utility->verifyPaymentSignature([
                'razorpay_order_id' => $orderId,
                'razorpay_payment_id' => $paymentId,
                'razorpay_signature' => $signature,
            ]);

            return true;
        } catch (SignatureVerificationError $e) {
            return false;
        }
    }

    /**
     * Fetch the payment from Razorpay (server to server) as an array:
     * id, order_id, amount, currency, status, method, error_description ...
     */
    public function fetchPayment(string $paymentId): array
    {
        return $this->api()->payment->fetch($paymentId)->toArray();
    }

    /** Capture an "authorized" payment (only needed if auto-capture is off on the account). */
    public function capturePayment(string $paymentId, int $amountInPaise, string $currency): array
    {
        return $this->api()->payment->fetch($paymentId)
            ->capture(['amount' => $amountInPaise, 'currency' => $currency])
            ->toArray();
    }

    /** Validate the X-Razorpay-Signature header of a webhook call. */
    public function isValidWebhookSignature(string $payload, string $signature): bool
    {
        $secret = (string) config('services.razorpay.webhook_secret');

        if ($secret === '' || $signature === '') {
            return false;
        }

        // Same algorithm as $api->utility->verifyWebhookSignature(), without needing API keys.
        return hash_equals(hash_hmac('sha256', $payload, $secret), $signature);
    }
}
