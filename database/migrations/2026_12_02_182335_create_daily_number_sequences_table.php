<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('daily_number_sequences', function (Blueprint $table) {
            $table->string('jenis', 3);
            $table->string('tanggal', 8);
            $table->unsignedBigInteger('last_number')->default(0);
            $table->primary(['jenis', 'tanggal']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_number_sequences');
    }
};
