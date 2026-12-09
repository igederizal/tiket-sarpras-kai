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
        Schema::create('daily_check_formations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_check_id')->constrained('daily_checks')->cascadeOnDelete();
            $table->foreignId('aset_sarpras_id')->constrained('aset_sarpras')->restrictOnDelete();
            $table->unsignedInteger('posisi');
            $table->unique(['daily_check_id', 'aset_sarpras_id']);
        });
        Schema::create('daily_check_findings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_check_item_id')->constrained('daily_check_items')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('lokasi', 200);
            $table->text('deskripsi');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('catatan_penyelesaian')->nullable();
            $table->string('foto_penyelesaian')->nullable();
            $table->timestamp('selesai_pada')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_check_findings');
        Schema::dropIfExists('daily_check_formations');
    }
};
