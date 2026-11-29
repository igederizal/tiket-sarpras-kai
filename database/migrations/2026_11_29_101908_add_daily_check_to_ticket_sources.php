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
        Schema::table('tickets', function (Blueprint $table) {
            $table->enum('sumber_tiket', ['laporan_temuan', 'inspeksi_rutin', 'daily_check'])->default('laporan_temuan')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('tickets')->where('sumber_tiket', 'daily_check')->update(['sumber_tiket' => 'inspeksi_rutin']);

        Schema::table('tickets', function (Blueprint $table) {
            $table->enum('sumber_tiket', ['laporan_temuan', 'inspeksi_rutin'])->default('laporan_temuan')->change();
        });
    }
};
