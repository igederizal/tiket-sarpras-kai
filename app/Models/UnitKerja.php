<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode_unit', 'nama_unit', 'wilayah_daop', 'tipe_unit'])]
class UnitKerja extends Model
{
    use HasFactory;

    protected $table = 'unit_kerja';

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'unit_kerja_id');
    }

    public function asetSarpras(): HasMany
    {
        return $this->hasMany(AsetSarpras::class, 'unit_induk_id');
    }
}
