<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['kereta_api_id', 'aset_sarpras_id', 'user_id', 'aksi', 'posisi', 'berlaku_pada', 'diubah_pada'])]
class FormasiKeretaRiwayat extends Model
{
    protected $table = 'formasi_kereta_riwayat';

    protected function casts(): array
    {
        return ['berlaku_pada' => 'date', 'diubah_pada' => 'datetime'];
    }

    public function keretaApi(): BelongsTo
    {
        return $this->belongsTo(KeretaApi::class);
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(AsetSarpras::class, 'aset_sarpras_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
