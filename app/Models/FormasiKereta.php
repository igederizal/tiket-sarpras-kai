<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['kereta_api_id', 'aset_sarpras_id', 'posisi', 'berlaku_mulai', 'berlaku_sampai'])]
class FormasiKereta extends Model
{
    protected $table = 'formasi_kereta';

    public function keretaApi(): BelongsTo
    {
        return $this->belongsTo(KeretaApi::class);
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(AsetSarpras::class, 'aset_sarpras_id');
    }
}
