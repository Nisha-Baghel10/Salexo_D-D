<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Versioned Terms & Conditions and Privacy Policy.
 * Only one version per type is published at a time; that one is shown on the
 * website and accepted during registration. Older versions are kept so that
 * an accepted version can always be identified later.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('legal_documents', function (Blueprint $table) {
            $table->id('legal_document_id');
            $table->string('type', 20)->comment('terms / privacy');
            $table->string('title', 150);
            $table->string('version', 20);
            $table->string('summary', 255)->nullable()->comment('Short intro shown under the page title');
            $table->longText('content');
            $table->tinyInteger('is_published')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->date('effective_date')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique(['type', 'version']);
            $table->index(['type', 'is_published']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('legal_documents');
    }
};
