<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gap-safe counters for generated numbers.
 *
 * One row per (sequence_type, prefix):
 *   invoice / App-Dent-2627  -> App-Dent-2627-01, -02, ...
 *   invoice / App-Dent-2728  -> restarts at 01 (new row)
 *   order   / SALEXO-DENT    -> SALEXO-DENT-1, -2, ...
 *
 * Rows are read with SELECT ... FOR UPDATE inside a transaction, so two
 * payments verified at the same moment can never receive the same number.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('sequence_type', 30)->comment('invoice / order');
            $table->string('prefix', 50);
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['sequence_type', 'prefix']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('document_sequences');
    }
};
