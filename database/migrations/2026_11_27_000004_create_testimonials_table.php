<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id('testimonial_id');
            $table->string('customer_name', 100);
            $table->string('designation', 150)->nullable()->comment('e.g. "Smile Studio · Bengaluru"');
            $table->string('tag', 40)->nullable()->comment('Small label on the quote, e.g. "3 branches"');
            $table->text('description');
            $table->string('image', 150)->nullable()->comment('File name in public/upload/testimonials');
            $table->tinyInteger('rating')->default(5);
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('iStatus')->default(1)->comment('1=Active, 0=Inactive');
            $table->tinyInteger('isDelete')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('strIP', 45)->nullable();
            $table->timestamps();

            $table->index(['iStatus', 'isDelete', 'sort_order']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('testimonials');
    }
};
