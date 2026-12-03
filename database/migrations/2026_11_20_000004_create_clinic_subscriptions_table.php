<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Complete subscription history of every clinic (trial, paid, renewal,
 * manual and imported legacy periods).
 *
 * Stored `status`:
 *   pending_payment - Razorpay order created, payment not confirmed yet
 *   payment_failed  - Razorpay reported failure
 *   active          - Period is valid (it may be current, upcoming or already over)
 *   cancelled       - Deactivated by the Super Admin
 *
 * Display statuses (Active / Expiring Soon / Expired) are calculated
 * from the dates in App\Services\SubscriptionService.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('clinic_subscriptions', function (Blueprint $table) {
            $table->id('subscription_id');
            $table->unsignedBigInteger('clinic_id');
            $table->unsignedBigInteger('plan_id')->nullable();
            $table->string('plan_name', 100)->comment('Snapshot of the plan name at purchase time');
            $table->string('type', 20)->comment('trial / new / renewal / manual / legacy');
            $table->decimal('amount', 10, 2)->default(0);
            $table->date('start_date')->nullable()->comment('Filled when the subscription is activated');
            $table->date('end_date')->nullable();
            $table->unsignedInteger('duration_days')->default(0);
            $table->string('status', 20)->default('pending_payment');
            $table->unsignedBigInteger('clinic_payment_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable()->comment('users.id of the Super Admin for manual entries');
            $table->string('remarks', 255)->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'status', 'start_date', 'end_date'], 'clinic_subscriptions_lookup_index');
        });
    }

    public function down()
    {
        Schema::dropIfExists('clinic_subscriptions');
    }
};
