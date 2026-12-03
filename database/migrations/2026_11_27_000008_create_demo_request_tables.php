<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Request a Demo" popup on every website page.
 *
 * demo_form_fields : fields shown in the popup, managed by the Super Admin.
 *                    The 3 core fields (name, email, mobile) cannot be removed.
 * demo_requests    : one row per visitor request. A request only counts as
 *                    submitted after the email OTP is verified.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('demo_form_fields', function (Blueprint $table) {
            $table->id();
            $table->string('field_key', 50)->unique();
            $table->string('label', 100);
            $table->string('type', 20)->default('text')->comment('text / email / tel / number / textarea / select');
            $table->string('placeholder', 150)->nullable();
            $table->text('options')->nullable()->comment('select: one option per line');
            $table->tinyInteger('is_required')->default(0);
            $table->tinyInteger('is_active')->default(1);
            $table->tinyInteger('is_system')->default(0)->comment('1 = core field stored in its own column; cannot be deleted');
            $table->unsignedSmallInteger('max_length')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('demo_requests', function (Blueprint $table) {
            $table->id('demo_request_id');
            $table->string('request_token', 64)->unique()->comment('Random token the popup uses between steps');
            $table->string('name', 100);
            $table->string('email', 150);
            $table->string('mobile', 15);
            $table->string('clinic_name', 150)->nullable();
            $table->text('message')->nullable();
            $table->json('extra_fields')->nullable()->comment('Values of custom fields added by the Super Admin');

            $table->tinyInteger('is_email_verified')->default(0);
            $table->timestamp('email_verified_at')->nullable();
            $table->string('otp_hash', 255)->nullable();
            $table->timestamp('otp_sent_at')->nullable();
            $table->timestamp('otp_expires_at')->nullable();
            $table->unsignedTinyInteger('otp_attempts')->default(0);
            $table->unsignedTinyInteger('otp_send_count')->default(0);

            $table->string('status', 20)->default('pending')->comment('pending / contacted / demo_scheduled / completed / rejected');
            $table->dateTime('demo_scheduled_at')->nullable();
            $table->text('admin_remarks')->nullable();
            $table->unsignedBigInteger('status_updated_by')->nullable();
            $table->timestamp('status_updated_at')->nullable();
            $table->timestamp('submitted_at')->nullable()->comment('Set when the OTP is verified');

            $table->string('source_page', 255)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();

            $table->index(['is_email_verified', 'status', 'created_at']);
            $table->index('email');
        });
    }

    public function down()
    {
        Schema::dropIfExists('demo_requests');
        Schema::dropIfExists('demo_form_fields');
    }
};
