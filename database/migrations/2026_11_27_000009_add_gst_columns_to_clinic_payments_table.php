<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * GST break-up and the internal order reference (SALEXO-DENT-{n}) on the
 * existing clinic_payments table.
 *
 * - `amount` keeps its meaning: the plan price (taxable value).
 * - `total_amount` is what the clinic actually pays (plan + GST) and is the
 *   amount sent to Razorpay.
 * - The real Razorpay order id stays in `razorpay_order_id`.
 *
 * Existing rows are back-filled: no GST, total = amount, and an order
 * reference in creation order.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('clinic_payments', function (Blueprint $table) {
            $table->string('order_reference', 40)->nullable()->unique()->after('clinic_payment_id')
                ->comment('Internal reference, e.g. SALEXO-DENT-1');
            $table->string('plan_name', 100)->nullable()->after('plan_id')->comment('Snapshot at purchase time');
            $table->string('tax_type', 10)->default('none')->after('currency')->comment('intra (CGST+SGST) / inter (IGST) / none');
            $table->string('place_of_supply', 100)->nullable()->after('tax_type');
            $table->decimal('sgst_percent', 5, 2)->default(0)->after('place_of_supply');
            $table->decimal('sgst_amount', 10, 2)->default(0)->after('sgst_percent');
            $table->decimal('cgst_percent', 5, 2)->default(0)->after('sgst_amount');
            $table->decimal('cgst_amount', 10, 2)->default(0)->after('cgst_percent');
            $table->decimal('igst_percent', 5, 2)->default(0)->after('cgst_amount');
            $table->decimal('igst_amount', 10, 2)->default(0)->after('igst_percent');
            $table->decimal('total_gst', 10, 2)->default(0)->after('igst_amount');
            $table->decimal('total_amount', 10, 2)->nullable()->after('total_gst')->comment('Final payable amount = amount + total_gst');
            $table->json('gateway_response')->nullable()->after('failure_reason')->comment('Payment details returned by Razorpay');

            $table->index('paid_at');
        });

        // Back-fill existing rows
        DB::table('clinic_payments')->whereNull('total_amount')->update(['total_amount' => DB::raw('amount')]);

        DB::table('clinic_payments')
            ->leftJoin('plans', 'plans.plan_id', '=', 'clinic_payments.plan_id')
            ->whereNull('clinic_payments.plan_name')
            ->update(['clinic_payments.plan_name' => DB::raw('plans.name')]);

        $prefix = 'SALEXO-DENT';
        $number = 0;
        foreach (DB::table('clinic_payments')->whereNull('order_reference')->orderBy('clinic_payment_id')->pluck('clinic_payment_id') as $id) {
            $number++;
            DB::table('clinic_payments')->where('clinic_payment_id', $id)->update(['order_reference' => $prefix . '-' . $number]);
        }

        if ($number > 0) {
            DB::table('document_sequences')->updateOrInsert(
                ['sequence_type' => 'order', 'prefix' => $prefix],
                ['last_number' => $number, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    public function down()
    {
        Schema::table('clinic_payments', function (Blueprint $table) {
            $table->dropUnique(['order_reference']);
            $table->dropIndex(['paid_at']);
            $table->dropColumn([
                'order_reference', 'plan_name', 'tax_type', 'place_of_supply',
                'sgst_percent', 'sgst_amount', 'cgst_percent', 'cgst_amount', 'igst_percent', 'igst_amount',
                'total_gst', 'total_amount', 'gateway_response',
            ]);
        });

        DB::table('document_sequences')->where('sequence_type', 'order')->delete();
    }
};
