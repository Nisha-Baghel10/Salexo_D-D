<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extra fields so plans can be shown on the public website.
 * Existing columns (name, price, start/end date, duration_days, iStatus, isDelete) are unchanged.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('plans', function (Blueprint $table) {
            if (!Schema::hasColumn('plans', 'tagline')) {
                $table->string('tagline', 100)->nullable()->after('name')->comment('Short label, e.g. "12 months"');
            }
            if (!Schema::hasColumn('plans', 'features')) {
                $table->text('features')->nullable()->after('description')->comment('One feature per line');
            }
            if (!Schema::hasColumn('plans', 'is_featured')) {
                $table->tinyInteger('is_featured')->default(0)->after('features')->comment('1 = highlighted as "Best value"');
            }
            if (!Schema::hasColumn('plans', 'show_on_website')) {
                $table->tinyInteger('show_on_website')->default(1)->after('is_featured');
            }
            if (!Schema::hasColumn('plans', 'sort_order')) {
                $table->integer('sort_order')->default(0)->after('show_on_website');
            }
        });
    }

    public function down()
    {
        Schema::table('plans', function (Blueprint $table) {
            foreach (['tagline', 'features', 'is_featured', 'show_on_website', 'sort_order'] as $column) {
                if (Schema::hasColumn('plans', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
