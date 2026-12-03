<?php

namespace Tests\Feature\Integration;

use App\Models\Plan;
use App\Models\User;
use App\Services\RazorpayService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Runs against a copy of the real database (SQL dump + migrations, see .env.testing).
 * Every test is rolled back.
 */
abstract class IntegrationTestCase extends TestCase
{
    use DatabaseTransactions;

    protected FakeRazorpay $razorpay;

    protected function setUp(): void
    {
        parent::setUp();
        $this->razorpay = new FakeRazorpay();
        $this->app->instance(RazorpayService::class, $this->razorpay);
        app(SettingsService::class)->flush();
    }

    protected function superAdmin(): User
    {
        return User::where('role_id', 1)->orderBy('id')->firstOrFail();
    }

    /** Clinic admin of "Mignesh Clinic" (clinic 18) from the dump: active until 27-12-2026. */
    protected function clinicAdmin(): User
    {
        return User::findOrFail(38);
    }

    protected function setting(array $values): void
    {
        app(SettingsService::class)->setMany($values);
    }

    protected function makePlan(array $attributes = []): Plan
    {
        return Plan::create($attributes + [
            'name' => 'Annual Test ' . uniqid(),
            'price' => '10000.00',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(729)->toDateString(),
            'duration_days' => 730,
            'iStatus' => 1,
            'isDelete' => 0,
            'show_on_website' => 1,
        ]);
    }
}

/** Razorpay double: no network calls; signatures use the same HMAC rule as Razorpay. */
class FakeRazorpay extends RazorpayService
{
    public const SECRET = 'test_secret';
    public array $orders = [];
    public array $payments = [];

    public function isConfigured(): bool
    {
        return true;
    }

    public function keyId(): string
    {
        return 'rzp_test_fake';
    }

    public function createOrder(int $amountInPaise, string $currency, string $receipt, array $notes = []): string
    {
        $id = 'order_' . substr(md5(uniqid('', true)), 0, 14);
        $this->orders[$id] = compact('amountInPaise', 'currency', 'receipt', 'notes');

        return $id;
    }

    public function sign(string $orderId, string $paymentId): string
    {
        return hash_hmac('sha256', $orderId . '|' . $paymentId, self::SECRET);
    }

    public function isValidPaymentSignature(string $orderId, string $paymentId, string $signature): bool
    {
        return hash_equals($this->sign($orderId, $paymentId), $signature);
    }

    /** Simulate a captured payment for an order. */
    public function capture(string $orderId, ?int $amount = null): string
    {
        $paymentId = 'pay_' . substr(md5(uniqid('', true)), 0, 14);
        $this->payments[$paymentId] = [
            'id' => $paymentId, 'order_id' => $orderId, 'amount' => $amount ?? $this->orders[$orderId]['amountInPaise'],
            'currency' => 'INR', 'status' => 'captured', 'method' => 'upi', 'vpa' => 'success@razorpay',
        ];

        return $paymentId;
    }

    public function fetchPayment(string $paymentId): array
    {
        return $this->payments[$paymentId] ?? ['id' => $paymentId, 'status' => 'failed'];
    }

    public function capturePayment(string $paymentId, int $amountInPaise, string $currency): array
    {
        return $this->payments[$paymentId];
    }
}
