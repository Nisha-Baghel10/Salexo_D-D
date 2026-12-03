<?php

namespace App\Http\Controllers;

use App\Models\ClinicPayment;
use App\Services\RazorpayService;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Razorpay webhook (server-to-server backup for the browser verification).
 * Activates the subscription even if the clinic closed the browser right after paying.
 *
 * Razorpay Dashboard -> Settings -> Webhooks:
 *   URL:    https://your-domain/razorpay/webhook
 *   Secret: same value as RAZORPAY_WEBHOOK_SECRET in .env
 *   Events: payment.captured, payment.failed, order.paid
 */
class RazorpayWebhookController extends Controller
{
    public function handle(Request $request, RazorpayService $razorpay, SubscriptionService $subscriptions)
    {
        $payload = $request->getContent();
        $signature = (string) $request->header('X-Razorpay-Signature');

        if (!$razorpay->isValidWebhookSignature($payload, $signature)) {
            Log::warning('Razorpay webhook: invalid signature');

            return response()->json(['status' => 'invalid signature'], 400);
        }

        $event = $request->input('event');
        $entity = $request->input('payload.payment.entity', []);
        $orderId = $entity['order_id'] ?? $request->input('payload.order.entity.id');

        if (!$orderId) {
            return response()->json(['status' => 'ignored']);
        }

        $payment = ClinicPayment::where('razorpay_order_id', $orderId)->first();

        if (!$payment) {
            // Not a clinic subscription order (or created elsewhere) - acknowledge and ignore.
            return response()->json(['status' => 'ignored']);
        }

        try {
            if (in_array($event, ['payment.captured', 'order.paid'], true)) {
                $paymentId = $entity['id'] ?? null;
                $amount = (int) ($entity['amount'] ?? 0);

                if ($paymentId && $amount === $payment->amount_in_paise) {
                    $subscriptions->activateFromPayment($payment->clinic_payment_id, $paymentId, null, $entity['method'] ?? null);
                } else {
                    Log::warning('Razorpay webhook: amount mismatch', ['clinic_payment_id' => $payment->clinic_payment_id]);
                }
            } elseif ($event === 'payment.failed') {
                $subscriptions->markPaymentFailed(
                    $payment->clinic_payment_id,
                    $entity['error_description'] ?? 'Payment failed',
                    $entity['id'] ?? null
                );
            }
        } catch (\Throwable $th) {
            Log::error('Razorpay webhook processing failed', ['order_id' => $orderId, 'error' => $th->getMessage()]);

            // Non-2xx makes Razorpay retry the webhook later.
            return response()->json(['status' => 'error'], 500);
        }

        return response()->json(['status' => 'ok']);
    }
}
