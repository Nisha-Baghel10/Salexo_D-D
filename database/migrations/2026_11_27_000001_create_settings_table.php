<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Key / value settings managed by the Super Admin (Settings menu):
 * company & invoice details, GST rates, invoice prefix, trial days, etc.
 * Defaults live in App\Services\SettingsService::DEFAULTS, so a missing row
 * simply means "use the default".
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->longText('value')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable()->comment('users.id');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('settings');
    }
};
