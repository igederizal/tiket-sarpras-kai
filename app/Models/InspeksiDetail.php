<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'inspeksi_rutin_id',
    'item_checklist',
    'hasil',
    'keterangan',
    'foto',
    'ticket_id',
])]
class InspeksiDetail extends Model
{
    protected $table = 'inspeksi_detail';

    public function inspeksiRutin(): BelongsTo
    {
        return $this->belongsTo(InspeksiRutin::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
