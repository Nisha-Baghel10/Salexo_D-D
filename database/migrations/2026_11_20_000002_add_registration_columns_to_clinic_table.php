<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds self-registration support to the existing `clinic` table.
 *
 * - is_verified defaults to 1 so every clinic that already exists
 *   (created by the Super Admin) keeps logging in exactly as before.
 *   Self-registered clinics are inserted with is_verified = 0 until
 *   they confirm the email OTP.
 * - registration_source tells the Super Admin where a clinic came from.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('clinic', function (Blueprint $table) {
            if (!Schema::hasColumn('clinic', 'is_verified')) {
                $table->tinyInteger('is_verified')->default(1)->comment('1=Verified, 0=OTP pending');
            }
            if (!Schema::hasColumn('clinic', 'email_verified_at')) {
                $table->timestamp('email_verified_at')->nullable();
            }
            if (!Schema::hasColumn('clinic', 'registration_source')) {
                $table->string('registration_source', 20)->default('admin')->comment('admin / self');
            }
        });
    }

    public function down()
    {
        Schema::table('clinic', function (Blueprint $table) {
            foreach (['is_verified', 'email_verified_at', 'registration_source'] as $column) {
                if (Schema::hasColumn('clinic', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
