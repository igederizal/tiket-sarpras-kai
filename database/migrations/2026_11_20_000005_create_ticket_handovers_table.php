<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_handovers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('dari_teknisi_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('ke_teknisi_id')->constrained('users')->restrictOnDelete();
            $table->text('progres_terakhir');
            $table->enum('status_handover', ['menunggu_terima', 'diterima'])->default('menunggu_terima');
            $table->dateTime('waktu_handover');
            $table->timestamps();

            $table->index(['ticket_id', 'status_handover']);
            $table->index('ke_teknisi_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_handovers');
    }
};
