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
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'tka', 'manajemen', 'management', 'kupt', 'dc'])->default('tka')->change();
            $table->boolean('must_change_password')->default(false);
        });

        DB::table('users')->where('role', 'manajemen')->update(['role' => 'management']);

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'management', 'kupt', 'tka', 'dc'])->default('tka')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        throw new RuntimeException('Rollback tidak aman: role dan status password baru tidak dapat dipetakan tanpa kehilangan data.');
    }
};
