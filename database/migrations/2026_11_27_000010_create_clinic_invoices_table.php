<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tax invoices for clinic subscription payments.
 * Created only after a payment is verified. Company and customer details are
 * stored as a snapshot, so changing the settings later never changes an
 * invoice that was already issued.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('clinic_invoices', function (Blueprint $table) {
            $table->id('invoice_id');
            $table->string('invoice_number', 60)->unique();
            $table->string('invoice_prefix', 50);
            $table->unsignedInteger('sequence_number');
            $table->date('invoice_date');

            $table->unsignedBigInteger('clinic_payment_id')->unique();
            $table->integer('clinic_id')->comment('No FK on purpose: invoices are tax records and must survive the existing "Delete Clinic" action');
            $table->unsignedBigInteger('subscription_id')->nullable();
            $table->unsignedBigInteger('plan_id')->nullable();

            $table->json('company_details')->comment('Snapshot: name, GSTIN, address, state, contact');
            $table->json('customer_details')->comment('Snapshot: billing name, clinic, address, GSTIN, contact');

            $table->string('plan_name', 100);
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->string('sac_code', 20)->nullable();

            $table->string('tax_type', 10)->default('none');
            $table->string('place_of_supply', 100)->nullable();
            $table->decimal('plan_amount', 10, 2);
            $table->decimal('sgst_percent', 5, 2)->default(0);
            $table->decimal('sgst_amount', 10, 2)->default(0);
            $table->decimal('cgst_percent', 5, 2)->default(0);
            $table->decimal('cgst_amount', 10, 2)->default(0);
            $table->decimal('igst_percent', 5, 2)->default(0);
            $table->decimal('igst_amount', 10, 2)->default(0);
            $table->decimal('total_gst', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2);
            $table->string('currency', 3)->default('INR');

            $table->string('order_reference', 40)->nullable();
            $table->string('razorpay_order_id', 50)->nullable();
            $table->string('razorpay_payment_id', 50)->nullable();
            $table->string('payment_method', 30)->nullable();
            $table->string('payment_status', 20)->default('paid');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('emailed_at')->nullable();
            $table->timestamps();

            $table->unique(['invoice_prefix', 'sequence_number']);
            $table->index(['clinic_id', 'invoice_date']);
            $table->foreign('clinic_payment_id')->references('clinic_payment_id')->on('clinic_payments')->restrictOnDelete();
        });
    }

    public function down()
    {
        Schema::dropIfExists('clinic_invoices');
    }
};
