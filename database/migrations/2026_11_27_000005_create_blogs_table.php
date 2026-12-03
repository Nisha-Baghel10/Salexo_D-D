<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('blogs', function (Blueprint $table) {
            $table->id('blog_id');
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->string('category', 60)->nullable();
            $table->string('featured_image', 150)->nullable()->comment('File name in public/upload/blogs');
            $table->string('description', 500)->nullable()->comment('Short summary shown in lists');
            $table->longText('content');
            $table->string('author_name', 100)->nullable();
            $table->string('author_designation', 150)->nullable();
            $table->string('tags', 255)->nullable()->comment('Comma separated');
            $table->unsignedSmallInteger('read_minutes')->nullable();
            $table->string('meta_title', 200)->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->tinyInteger('is_published')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->tinyInteger('isDelete')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('strIP', 45)->nullable();
            $table->timestamps();

            $table->index(['is_published', 'isDelete', 'published_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('blogs');
    }
};
