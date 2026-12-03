<?php

namespace App\Http\Middleware;

use App\Services\SubscriptionService;
use Closure;
use Illuminate\Http\Request;

/**
 * Blocks API calls for clinics without a valid subscription (HTTP 402).
 *
 * Registered in the "api" middleware group. The clinic is identified by:
 *   1. the JWT bearer token (user's clinic_id), when one is sent, otherwise
 *   2. the "clinic_id" request parameter that the existing APIs already use.
 * Requests that carry neither are passed through unchanged.
 */
class CheckClinicSubscriptionApi
{
    /** API paths (relative to /api) that never need a subscription. */
    private const ALLOWED_PATHS = [
        'api/Cliniclogin',
        'api/clear-cache',
    ];

    private SubscriptionService $subscriptions;

    public function __construct(SubscriptionService $subscriptions)
    {
        $this->subscriptions = $subscriptions;
    }

    public function handle(Request $request, Closure $next)
    {
        if ($request->is(...self::ALLOWED_PATHS)) {
            return $next($request);
        }

        $clinicId = $this->resolveClinicId($request);

        if (!$clinicId) {
            return $next($request);
        }

        $summary = $this->subscriptions->summary($clinicId);

        if ($summary['has_access']) {
            return $next($request);
        }

        return response()->json([
            'success' => false,
            'message' => $summary['status'] === SubscriptionService::STATUS_EXPIRED
                ? 'Your subscription has expired. Please renew your plan to continue.'
                : 'Your clinic does not have an active subscription.',
            'subscription_status' => $summary['status'],
        ], 402);
    }

    private function resolveClinicId(Request $request): ?int
    {
        if ($request->bearerToken()) {
            try {
                $user = auth('api')->user();
                if ($user && !empty($user->clinic_id)) {
                    return (int) $user->clinic_id;
                }
            } catch (\Throwable $e) {
                // Invalid / expired token: fall back to clinic_id below.
            }
        }

        $clinicId = $request->input('clinic_id');

        return is_numeric($clinicId) && (int) $clinicId > 0 ? (int) $clinicId : null;
    }
}
