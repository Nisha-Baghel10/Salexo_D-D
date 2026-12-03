<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per OTP sent. The OTP itself is never stored - only its hash.
 * `channel` is "email" today; "whatsapp" can be added later without
 * changing this table.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('clinic_otp_verifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id');
            $table->string('channel', 20)->default('email');
            $table->string('destination', 150)->comment('Email address or phone number the OTP was sent to');
            $table->string('purpose', 30)->default('registration');
            $table->string('otp_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('expires_at'); // dateTime (not timestamp) so MySQL never auto-updates it
            $table->timestamp('verified_at')->nullable();
            $table->string('strIP', 45)->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'purpose']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('clinic_otp_verifications');
    }
};
