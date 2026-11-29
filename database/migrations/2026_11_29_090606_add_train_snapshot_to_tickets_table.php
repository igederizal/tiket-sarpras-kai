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
        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('aset_id')->nullable()->change();
            $table->string('nomor_ka', 100)->nullable();
            $table->string('nama_ka', 200)->nullable();
            $table->string('nomor_sarana', 100)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn(['nomor_ka', 'nama_ka', 'nomor_sarana']);
            $table->foreignId('aset_id')->nullable(false)->change();
        });
    }
};
