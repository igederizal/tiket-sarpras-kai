<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nomor_ka', 'nama_ka', 'relasi'])]
class KeretaApi extends Model
{
    protected $table = 'kereta_api';

    public function formasi(): HasMany
    {
        return $this->hasMany(FormasiKereta::class, 'kereta_api_id');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(FormasiKeretaRiwayat::class, 'kereta_api_id');
    }
}
