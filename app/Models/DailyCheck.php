<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tanggal', 'kereta_api_id', 'user_id', 'unit_kerja_id'])]
class DailyCheck extends Model
{
    public function keretaApi(): BelongsTo
    {
        return $this->belongsTo(KeretaApi::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(DailyCheckItem::class);
    }
}
