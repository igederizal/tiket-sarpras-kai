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
            $table->enum('status_tiket', ['open', 'assigned', 'in_progress', 'pending_part', 'resolved', 'closed', 'rejected', 'pending', 'on_progress'])->default('open')->change();
            $table->renameColumn('keterangan_pending_part', 'keterangan_pending');
        });

        foreach (['assigned' => 'open', 'in_progress' => 'on_progress', 'pending_part' => 'pending', 'resolved' => 'closed', 'rejected' => 'closed'] as $old => $new) {
            DB::table('tickets')->where('status_tiket', $old)->update(['status_tiket' => $new]);
        }

        DB::table('tickets')->where('status_tiket', 'closed')->whereNull('waktu_closed')
            ->update(['waktu_closed' => DB::raw('COALESCE(waktu_resolved, updated_at, created_at)')]);

        DB::table('tickets')->where('status_tiket', 'closed')->whereNull('catatan_perbaikan')
            ->whereNotNull('alasan_penolakan')->update(['catatan_perbaikan' => DB::raw('alasan_penolakan')]);

        Schema::table('tickets', function (Blueprint $table) {
            $table->enum('status_tiket', ['open', 'pending', 'on_progress', 'closed'])->default('open')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        throw new RuntimeException('Rollback tidak aman karena pemetaan status lama tidak dapat dibalik tanpa kehilangan informasi.');
    }
};
