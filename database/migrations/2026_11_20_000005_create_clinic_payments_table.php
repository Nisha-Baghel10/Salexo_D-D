<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Razorpay transactions for clinic subscriptions.
 * The unique keys on razorpay_order_id and razorpay_payment_id are the
 * database-level guard against processing the same payment twice.
 *
 * Note: the existing `payments` table belongs to patient payments,
 * so a separate table is used here.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('clinic_payments', function (Blueprint $table) {
            $table->id('clinic_payment_id');
            $table->unsignedBigInteger('clinic_id');
            $table->unsignedBigInteger('plan_id');
            $table->unsignedBigInteger('subscription_id')->nullable();
            $table->boolean('is_renewal')->default(false);
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('INR');
            $table->string('razorpay_order_id', 50)->unique();
            $table->string('razorpay_payment_id', 50)->nullable()->unique();
            $table->string('razorpay_signature', 255)->nullable();
            $table->string('payment_method', 30)->nullable();
            $table->string('status', 20)->default('created')->comment('created / paid / failed');
            $table->string('failure_reason', 255)->nullable();

            // Billing details collected on the payment page
            $table->string('billing_name', 100);
            $table->string('billing_email', 150);
            $table->string('billing_mobile', 15);
            $table->string('billing_clinic_name', 150);
            $table->string('billing_address', 255);
            $table->string('billing_city', 100)->nullable();
            $table->string('billing_state', 100)->nullable();
            $table->string('billing_pincode', 10)->nullable();
            $table->string('gst_number', 20)->nullable();

            $table->unsignedBigInteger('created_by')->nullable()->comment('users.id who started the payment');
            $table->timestamp('paid_at')->nullable();
            $table->string('strIP', 45)->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'status']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('clinic_payments');
    }
};
