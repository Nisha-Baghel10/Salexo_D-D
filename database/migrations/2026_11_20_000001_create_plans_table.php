<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Subscription plans managed by the Super Admin.
 *
 * A plan covers a fixed calendar period (start_date .. end_date).
 * duration_days is calculated from those dates (inclusive) and stored
 * so it can be listed and reported without recalculating.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id('plan_id');
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('duration_days');
            $table->tinyInteger('iStatus')->default(1)->comment('1=Active, 0=Inactive');
            $table->tinyInteger('isDelete')->default(0);
            $table->string('strIP', 45)->nullable();
            $table->timestamps();

            $table->index(['iStatus', 'isDelete', 'end_date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('plans');
    }
};
