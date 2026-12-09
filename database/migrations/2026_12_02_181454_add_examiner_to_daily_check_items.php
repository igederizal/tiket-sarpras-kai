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
        Schema::table('daily_check_items', function (Blueprint $table) {
            Schema::table('daily_check_items', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
                $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja')->restrictOnDelete();
                $table->index(['unit_kerja_id', 'user_id']);
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daily_check_items', function (Blueprint $table) {
            Schema::table('daily_check_items', function (Blueprint $table) {
                $table->dropIndex(['unit_kerja_id', 'user_id']);
                $table->dropConstrainedForeignId('user_id');
                $table->dropConstrainedForeignId('unit_kerja_id');
            });
        });
    }
};
