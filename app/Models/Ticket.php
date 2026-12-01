<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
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
    'keterangan_pending',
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
    'nomor_ka',
    'nama_ka',
    'nomor_sarana',
    'komponen',
])]
class Ticket extends Model
{
    public const KOMPONEN_OPTIONS = [
        'AC',
        'Kursi',
        'Pintu',
        'Jendela',
        'Lampu',
        'Toilet',
        'Kelistrikan',
        'Pengereman',
        'Bogie',
        'Interior',
        'Lainnya',
    ];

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

        $end = $this->status_tiket === 'closed'
            ? $this->waktu_closed
            : now();

        return $end !== null && $end->gt($this->batas_sla);
    }

    /** @return array{label: string, level: string} */
    public function slaRemaining(): array
    {
        if (! $this->batas_sla) {
            return ['label' => 'Tanpa SLA', 'level' => 'normal'];
        }

        if ($this->status_tiket === 'closed') {
            return ['label' => 'Selesai', 'level' => 'normal'];
        }

        $minutes = (int) floor(now()->diffInMinutes($this->batas_sla, false));
        $abs = abs($minutes);
        $label = sprintf('%s%d j %02d m', $minutes < 0 ? 'lewat ' : 'sisa ', intdiv($abs, 60), $abs % 60);

        if ($minutes < 0) {
            return ['label' => 'Lewat SLA', 'level' => 'lewat'];
        }

        $totalMinutes = $this->created_at
            ? (int) max(1, $this->created_at->diffInMinutes($this->batas_sla))
            : 720;
        $quarter = (int) floor($totalMinutes * 0.25);

        return [
            'label' => $label,
            'level' => ($minutes < $quarter || $minutes < 120) ? 'mendesak' : 'normal',
        ];
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(AsetSarpras::class, 'aset_id');
    }

    public function scopeInUserUnits(Builder $query, User $user): Builder
    {
        if ($user->hasAllUnitsAccess()) {
            return $query;
        }

        return $query->where(function (Builder $inner) use ($user) {
            $inner->whereHas('aset', fn (Builder $aset) => $aset->where('unit_induk_id', $user->unit_kerja_id))
                ->orWhere(fn (Builder $manual) => $manual->whereNull('aset_id')
                    ->whereHas('pelapor', fn (Builder $pelapor) => $pelapor->where('unit_kerja_id', $user->unit_kerja_id)));
        });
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

    public function dailyCheckItems(): HasMany
    {
        return $this->hasMany(DailyCheckItem::class);
    }
}
