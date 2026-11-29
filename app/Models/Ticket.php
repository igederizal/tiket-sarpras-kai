<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nomor_tiket',
    'aset_id',
    'pelapor_id',
    'admin_verifikator_id',
    'teknisi_id',
    'sumber_tiket',
    'judul_keluhan',
    'deskripsi_temuan',
    'lokasi_temuan',
    'urgensi',
    'dampak_operasi',
    'status_tiket',
    'keterangan_pending_part',
    'catatan_perbaikan',
    'alasan_penolakan',
    'foto_awal',
    'foto_akhir',
    'is_escalated',
    'batas_sla',
    'waktu_assigned',
    'waktu_mulai_kerja',
    'waktu_resolved',
    'waktu_closed',
])]
class Ticket extends Model
{
    protected $table = 'tickets';

    protected function casts(): array
    {
        return [
            'is_escalated' => 'boolean',
            'batas_sla' => 'datetime',
            'waktu_assigned' => 'datetime',
            'waktu_mulai_kerja' => 'datetime',
            'waktu_resolved' => 'datetime',
            'waktu_closed' => 'datetime',
        ];
    }

    public function isSlaBreached(): bool
    {
        if (! $this->batas_sla) {
            return false;
        }

        if ($this->status_tiket === 'rejected') {
            return false;
        }

        $end = in_array($this->status_tiket, ['resolved', 'closed'], true)
            ? ($this->waktu_resolved ?? $this->waktu_closed)
            : now();

        return $end !== null && $end->gt($this->batas_sla);
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(AsetSarpras::class, 'aset_id');
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelapor_id');
    }

    public function adminVerifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_verifikator_id');
    }

    public function teknisi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teknisi_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(TicketLog::class);
    }

    public function handovers(): HasMany
    {
        return $this->hasMany(TicketHandover::class);
    }

    public function inspeksiDetail(): HasMany
    {
        return $this->hasMany(InspeksiDetail::class);
    }
}
