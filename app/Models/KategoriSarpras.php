<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode_kategori', 'nama_kategori', 'kelompok_aset', 'deskripsi'])]
class KategoriSarpras extends Model
{
    protected $table = 'kategori_sarpras';

    public function asetSarpras(): HasMany
    {
        return $this->hasMany(AsetSarpras::class, 'kategori_id');
    }
}
