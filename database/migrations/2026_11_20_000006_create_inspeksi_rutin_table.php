<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspeksi_rutin', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_inspeksi', 30)->unique();
            $table->foreignId('aset_id')->constrained('aset_sarpras')->restrictOnDelete();
            $table->foreignId('tka_id')->constrained('users')->restrictOnDelete();
            $table->date('tanggal_inspeksi');
            $table->enum('shift', ['pagi', 'siang', 'malam']);
            $table->string('lokasi', 200)->nullable();
            $table->text('catatan')->nullable();
            $table->enum('status', ['draft', 'selesai'])->default('draft');
            $table->timestamps();

            $table->index(['aset_id', 'tanggal_inspeksi']);
            $table->index(['tka_id', 'tanggal_inspeksi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspeksi_rutin');
    }
};
