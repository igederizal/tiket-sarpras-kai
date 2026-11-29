<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aset_sarpras', function (Blueprint $table) {
            $table->id();
            $table->string('kode_sarpras', 50)->unique();
            $table->string('nama_aset', 150);
            $table->foreignId('kategori_id')->constrained('kategori_sarpras')->restrictOnDelete();
            $table->foreignId('unit_induk_id')->constrained('unit_kerja')->restrictOnDelete();
            $table->string('kode_rangkaian', 50)->nullable();
            $table->text('spesifikasi_singkat')->nullable();
            $table->date('jadwal_perawatan_berikutnya')->nullable();
            $table->enum('status_kondisi', [
                'bagus',
                'cacat_minor',
                'butuh_perbaikan',
                'dalam_perbaikan',
                'afkir',
            ])->default('bagus');
            $table->string('qr_token', 64)->unique();
            $table->timestamps();

            $table->index('nama_aset');
            $table->index('kode_rangkaian');
            $table->index(['unit_induk_id', 'status_kondisi']);
            $table->index('jadwal_perawatan_berikutnya');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aset_sarpras');
    }
};
