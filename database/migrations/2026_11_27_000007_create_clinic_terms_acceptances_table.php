<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Proof of which Terms & Conditions a clinic accepted, and when.
 * A full copy of the accepted text and its SHA-256 hash are stored, so the
 * record stays valid even if the Super Admin edits the document later.
 * Registration fields are also added to the existing `clinic` table.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('clinic_terms_acceptances', function (Blueprint $table) {
            $table->id();
            $table->integer('clinic_id')->comment('clinic.clinic_id (INT in the existing table)');
            $table->unsignedBigInteger('legal_document_id')->nullable();
            $table->string('document_type', 20)->default('terms');
            $table->string('version', 20);
            $table->string('title', 150);
            $table->longText('content_snapshot');
            $table->char('content_hash', 64);
            $table->timestamp('accepted_at');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('emailed_at')->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'document_type']);
            $table->foreign('clinic_id')->references('clinic_id')->on('clinic')->cascadeOnDelete();
            $table->foreign('legal_document_id')->references('legal_document_id')->on('legal_documents')->nullOnDelete();
        });

        Schema::table('clinic', function (Blueprint $table) {
            if (!Schema::hasColumn('clinic', 'registration_plan_type')) {
                $table->string('registration_plan_type', 10)->nullable()->comment('trial / paid: plan chosen on the registration form');
            }
            if (!Schema::hasColumn('clinic', 'registration_plan_id')) {
                $table->unsignedBigInteger('registration_plan_id')->nullable()->comment('plans.plan_id when a paid plan was chosen');
            }
            if (!Schema::hasColumn('clinic', 'terms_accepted_at')) {
                $table->timestamp('terms_accepted_at')->nullable();
            }
            if (!Schema::hasColumn('clinic', 'terms_version')) {
                $table->string('terms_version', 20)->nullable();
            }
        });
    }

    public function down()
    {
        Schema::table('clinic', function (Blueprint $table) {
            foreach (['registration_plan_type', 'registration_plan_id', 'terms_accepted_at', 'terms_version'] as $column) {
                if (Schema::hasColumn('clinic', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::dropIfExists('clinic_terms_acceptances');
    }
};
