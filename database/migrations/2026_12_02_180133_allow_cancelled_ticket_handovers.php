<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ticket_handovers', function (Blueprint $table) {
            $table->string('status_handover')->default('menunggu_terima')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('ticket_handovers')->where('status_handover', 'dibatalkan')->exists()) {
            throw new RuntimeException('Status handover dibatalkan harus ditangani sebelum rollback.');
        }

        Schema::table('ticket_handovers', function (Blueprint $table) {
            $table->enum('status_handover', ['menunggu_terima', 'diterima'])->default('menunggu_terima')->change();
        });
    }
};
