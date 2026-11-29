<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'ticket_id',
    'dari_teknisi_id',
    'ke_teknisi_id',
    'progres_terakhir',
    'status_handover',
    'waktu_handover',
])]
class TicketHandover extends Model
{
    protected $table = 'ticket_handovers';

    protected function casts(): array
    {
        return [
            'waktu_handover' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function dariTeknisi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dari_teknisi_id');
    }

    public function keTeknisi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ke_teknisi_id');
    }
}
