<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data migration: every existing clinic already has clinic.start_date and
 * clinic.end_date (14-day trial or a Super Admin "Order Create").
 * Those periods are copied into clinic_subscriptions as type "legacy" so
 * that subscription validation keeps working for existing clinics from
 * the first request after deployment.
 *
 * Safe to run more than once: clinics that already have a legacy row
 * are skipped.
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('clinic', 'start_date') || !Schema::hasColumn('clinic', 'end_date')) {
            return;
        }

        $hasOrderTable = Schema::hasTable('Clinic_order');
        $now = now();

        DB::table('clinic')
            ->whereNotNull('start_date')
            ->whereNotNull('end_date')
            ->orderBy('clinic_id')
            ->chunk(200, function ($clinics) use ($hasOrderTable, $now) {
                foreach ($clinics as $clinic) {
                    $exists = DB::table('clinic_subscriptions')
                        ->where('clinic_id', $clinic->clinic_id)
                        ->where('type', 'legacy')
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    $amount = 0;
                    if ($hasOrderTable && !empty($clinic->iorder_id)) {
                        $amount = (float) DB::table('Clinic_order')
                            ->where('Clinic_order_id', $clinic->iorder_id)
                            ->value('amount');
                    }

                    $start = Carbon::parse($clinic->start_date)->startOfDay();
                    $end = Carbon::parse($clinic->end_date)->startOfDay();

                    DB::table('clinic_subscriptions')->insert([
                        'clinic_id' => $clinic->clinic_id,
                        'plan_id' => null,
                        'plan_name' => $amount > 0 ? 'Existing Plan' : 'Free Trial',
                        'type' => 'legacy',
                        'amount' => $amount,
                        'start_date' => $start->toDateString(),
                        'end_date' => $end->toDateString(),
                        'duration_days' => $start->diffInDays($end) + 1,
                        'status' => 'active',
                        'remarks' => 'Imported from existing clinic start/end date',
                        'activated_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            });
    }

    public function down()
    {
        DB::table('clinic_subscriptions')->where('type', 'legacy')->delete();
    }
};
