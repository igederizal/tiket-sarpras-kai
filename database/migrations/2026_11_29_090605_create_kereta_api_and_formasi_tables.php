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
        Schema::create('kereta_api', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_ka', 100);
            $table->string('nama_ka', 200);
            $table->string('relasi', 255)->nullable();
            $table->timestamps();
            $table->unique(['nomor_ka', 'nama_ka']);
        });

        Schema::create('formasi_kereta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kereta_api_id')->constrained('kereta_api')->cascadeOnDelete();
            $table->foreignId('aset_sarpras_id')->constrained('aset_sarpras')->restrictOnDelete();
            $table->unsignedInteger('posisi');
            $table->date('berlaku_mulai');
            $table->date('berlaku_sampai')->nullable();
            $table->timestamps();
            $table->unique(['kereta_api_id', 'aset_sarpras_id', 'berlaku_mulai'], 'formasi_ka_aset_mulai_unique');
            $table->index(['kereta_api_id', 'berlaku_sampai', 'posisi'], 'formasi_ka_aktif_posisi_index');
        });

        Schema::create('formasi_kereta_riwayat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kereta_api_id')->constrained('kereta_api')->cascadeOnDelete();
            $table->foreignId('aset_sarpras_id')->nullable()->constrained('aset_sarpras')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('aksi', ['masuk', 'keluar']);
            $table->unsignedInteger('posisi')->nullable();
            $table->date('berlaku_pada');
            $table->timestamp('diubah_pada');
            $table->timestamps();
            $table->index(['kereta_api_id', 'diubah_pada']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('formasi_kereta_riwayat');
        Schema::dropIfExists('formasi_kereta');
        Schema::dropIfExists('kereta_api');
    }
};
