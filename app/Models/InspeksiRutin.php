<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nomor_inspeksi',
    'aset_id',
    'tka_id',
    'tanggal_inspeksi',
    'shift',
    'lokasi',
    'catatan',
    'status',
])]
class InspeksiRutin extends Model
{
    protected $table = 'inspeksi_rutin';

    protected function casts(): array
    {
        return [
            'tanggal_inspeksi' => 'date',
        ];
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(AsetSarpras::class, 'aset_id');
    }

    public function tka(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tka_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(InspeksiDetail::class);
    }
}
