<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_tiket', 30)->unique();
            $table->foreignId('aset_id')->constrained('aset_sarpras')->restrictOnDelete();
            $table->foreignId('pelapor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('admin_verifikator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('teknisi_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('sumber_tiket', ['laporan_temuan', 'inspeksi_rutin']);
            $table->string('judul_keluhan', 200);
            $table->text('deskripsi_temuan');
            $table->string('lokasi_temuan', 200);
            $table->enum('urgensi', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->enum('dampak_operasi', [
                'normal',
                'pembatasan_kecepatan',
                'siap_operasi_terbatas',
                'tidak_laik_operasi',
            ])->default('normal');
            $table->enum('status_tiket', [
                'open',
                'assigned',
                'in_progress',
                'pending_part',
                'resolved',
                'closed',
                'rejected',
            ])->default('open');
            $table->text('keterangan_pending_part')->nullable();
            $table->text('catatan_perbaikan')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->string('foto_awal')->nullable();
            $table->string('foto_akhir')->nullable();
            $table->boolean('is_escalated')->default(false);
            $table->dateTime('batas_sla')->nullable();
            $table->dateTime('waktu_assigned')->nullable();
            $table->dateTime('waktu_mulai_kerja')->nullable();
            $table->dateTime('waktu_resolved')->nullable();
            $table->dateTime('waktu_closed')->nullable();
            $table->timestamps();

            $table->index(['aset_id', 'status_tiket']);
            $table->index(['teknisi_id', 'status_tiket']);
            $table->index(['status_tiket', 'urgensi']);
            $table->index('batas_sla');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
