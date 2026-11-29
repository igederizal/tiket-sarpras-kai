<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspeksi_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspeksi_rutin_id')->constrained('inspeksi_rutin')->cascadeOnDelete();
            $table->string('item_checklist', 200);
            $table->enum('hasil', ['baik', 'cacat_minor', 'tidak_laik']);
            $table->text('keterangan')->nullable();
            $table->string('foto')->nullable();
            $table->foreignId('ticket_id')->nullable()->constrained('tickets')->nullOnDelete();
            $table->timestamps();

            $table->index(['inspeksi_rutin_id', 'hasil']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspeksi_detail');
    }
};
