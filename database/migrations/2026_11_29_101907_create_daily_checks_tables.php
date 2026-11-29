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
        Schema::create('daily_checks', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->foreignId('kereta_api_id')->constrained('kereta_api')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerja')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['tanggal', 'kereta_api_id']);
            $table->index(['tanggal', 'unit_kerja_id']);
        });

        Schema::create('daily_check_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_check_id')->constrained('daily_checks')->cascadeOnDelete();
            $table->foreignId('aset_sarpras_id')->constrained('aset_sarpras')->restrictOnDelete();
            $table->enum('hasil', ['baik', 'temuan']);
            $table->text('deskripsi_temuan')->nullable();
            $table->enum('dampak_operasi', [
                'normal', 'pembatasan_kecepatan', 'siap_operasi_terbatas', 'tidak_laik_operasi',
            ])->nullable();
            $table->string('foto_awal')->nullable();
            $table->foreignId('ticket_id')->nullable()->constrained('tickets')->nullOnDelete();
            $table->timestamps();
            $table->unique(['daily_check_id', 'aset_sarpras_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_check_items');
        Schema::dropIfExists('daily_checks');
    }
};
