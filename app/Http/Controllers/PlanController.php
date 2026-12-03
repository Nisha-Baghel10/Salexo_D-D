<?php

namespace App\Http\Controllers;

use App\Models\ClinicSubscription;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Super Admin: subscription plan management.
 * Routes are protected by the "superadmin" middleware (role_id = 1).
 */
class PlanController extends Controller
{
    public function index()
    {
        $plans = Plan::where('isDelete', 0)
            ->withCount(['subscriptions as active_subscriptions_count' => function ($query) {
                $query->where('status', ClinicSubscription::STATUS_ACTIVE);
            }])
            ->orderByDesc('plan_id')
            ->paginate(config('app.per_page') ?: 20);

        return view('plans.index', compact('plans'));
    }

    public function create()
    {
        return view('plans.form', ['plan' => new Plan(['iStatus' => 1])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data, $request) {
            Plan::create($data + ['strIP' => $request->ip()]);
        });

        return redirect()->route('plans.index')->with('success', 'Plan created successfully.');
    }

    public function edit(Plan $plan)
    {
        abort_if($plan->isDelete, 404);

        return view('plans.form', compact('plan'));
    }

    public function update(Request $request, Plan $plan)
    {
        abort_if($plan->isDelete, 404);

        $data = $this->validated($request, $plan);

        DB::transaction(function () use ($plan, $data, $request) {
            // Existing subscriptions keep the name, price and dates they were bought with.
            $plan->update($data + ['strIP' => $request->ip()]);
        });

        return redirect()->route('plans.index')->with('success', 'Plan updated successfully.');
    }

    public function toggleStatus(Plan $plan)
    {
        abort_if($plan->isDelete, 404);

        $plan->update(['iStatus' => $plan->iStatus ? 0 : 1]);

        return redirect()->route('plans.index')->with(
            'success',
            $plan->iStatus ? 'Plan activated. Clinics can now buy it.' : 'Plan deactivated. Clinics can no longer buy it.'
        );
    }

    /**
     * Delete = hide everywhere (isDelete = 1). The row is kept because existing subscriptions,
     * payments and invoices refer to it.
     */
    public function destroy(Plan $plan)
    {
        abort_if($plan->isDelete, 404);

        $hasOpenOrders = \App\Models\ClinicPayment::where('plan_id', $plan->plan_id)
            ->where('status', \App\Models\ClinicPayment::STATUS_CREATED)
            ->where('created_at', '>=', now()->subHour())
            ->exists();

        if ($hasOpenOrders) {
            return back()->with('error', 'A clinic is paying for this plan right now. Deactivate it first and try again in an hour.');
        }

        $plan->update(['isDelete' => 1, 'iStatus' => 0]);

        return redirect()->route('plans.index')->with('success', 'Plan "' . $plan->name . '" deleted. Existing subscriptions are not affected.');
    }

    private function validated(Request $request, ?Plan $plan = null): array
    {
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('plans', 'name')->where('isDelete', 0)->ignore(optional($plan)->plan_id, 'plan_id'),
            ],
            'description' => 'nullable|string|max:500',
            'price' => 'required|numeric|min:1|max:9999999',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'iStatus' => 'required|in:0,1',
            'tagline' => 'nullable|string|max:100',
            'features' => 'nullable|string|max:3000',
            'is_featured' => 'nullable|boolean',
            'show_on_website' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ], [
            'name.unique' => 'A plan with this name already exists.',
            'price.min' => 'Price must be at least 1 (Razorpay does not accept zero amounts).',
            'end_date.after_or_equal' => 'End date must be on or after the start date.',
        ]);

        $data['is_featured'] = $request->boolean('is_featured') ? 1 : 0;
        $data['show_on_website'] = $request->boolean('show_on_website') ? 1 : 0;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        // Total days are always calculated on the server (start and end dates included).
        $data['duration_days'] = Plan::daysBetween($data['start_date'], $data['end_date']);

        return $data;
    }
}
