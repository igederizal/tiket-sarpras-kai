<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['daily_check_id', 'aset_sarpras_id', 'user_id', 'unit_kerja_id', 'hasil', 'deskripsi_temuan', 'dampak_operasi', 'foto_awal', 'ticket_id'])]
class DailyCheckItem extends Model
{
    public function dailyCheck(): BelongsTo
    {
        return $this->belongsTo(DailyCheck::class);
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(AsetSarpras::class, 'aset_sarpras_id');
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
