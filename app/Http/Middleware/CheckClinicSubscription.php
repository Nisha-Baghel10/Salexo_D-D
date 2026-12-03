<?php

namespace App\Http\Middleware;

use App\Services\SubscriptionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Blocks the clinic panel for clinics without a valid subscription.
 *
 * Registered in the "web" middleware group (app/Http/Kernel.php) so it protects
 * every clinic page, including existing routes that have no "auth" middleware.
 * It only acts on logged-in clinic users (role_id 2 = clinic admin,
 * role_id 3 = clinic employee). The Super Admin (role_id 1) and guests are never affected.
 */
class CheckClinicSubscription
{
    /** Clinic users can always reach these routes (to pay, renew or log out). */
    private const ALLOWED_ROUTES = [
        'subscription.*',
        'logout',
        'cliniclogout',
        'ClinicLogin',
        'Loginstore',
        'clinic.register*',
        'razorpay.webhook',
        'website.*', // public website pages stay reachable
    ];

    private const CLINIC_ROLES = [2, 3];

    private SubscriptionService $subscriptions;

    public function __construct(SubscriptionService $subscriptions)
    {
        $this->subscriptions = $subscriptions;
    }

    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        if (!$user || !in_array((int) $user->role_id, self::CLINIC_ROLES, true) || empty($user->clinic_id)) {
            return $next($request);
        }

        if ($request->routeIs(...self::ALLOWED_ROUTES)) {
            return $next($request);
        }

        $summary = $this->subscriptions->summary((int) $user->clinic_id);

        if ($summary['has_access']) {
            return $next($request);
        }

        $message = $summary['status'] === SubscriptionService::STATUS_EXPIRED
            ? 'Your subscription has expired. Please renew your plan to continue.'
            : 'Your clinic does not have an active subscription. Please choose a plan to continue.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
                'subscription_status' => $summary['status'],
                'redirect' => route('subscription.index'),
            ], 402);
        }

        return redirect()->route('subscription.index')->with('error', $message);
    }
}
