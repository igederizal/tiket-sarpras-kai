<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'kode_sarpras',
    'nama_aset',
    'kategori_id',
    'unit_induk_id',
    'kode_rangkaian',
    'spesifikasi_singkat',
    'jadwal_perawatan_berikutnya',
    'status_kondisi',
    'qr_token',
])]
class AsetSarpras extends Model
{
    protected $table = 'aset_sarpras';

    protected function casts(): array
    {
        return [
            'jadwal_perawatan_berikutnya' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (AsetSarpras $aset) {
            if (blank($aset->qr_token)) {
                $aset->qr_token = (string) Str::uuid();
            }
        });
    }

    public function displayName(): string
    {
        $kode = trim((string) $this->kode_sarpras);
        $nama = trim((string) $this->nama_aset);

        if ($kode === '' || $nama === '' || $kode === $nama) {
            return $kode !== '' ? $kode : $nama;
        }

        return "{$kode} - {$nama}";
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriSarpras::class, 'kategori_id');
    }

    public function unitInduk(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_induk_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'aset_id');
    }

    public function inspeksiRutin(): HasMany
    {
        return $this->hasMany(InspeksiRutin::class, 'aset_id');
    }

    public function formasiKereta(): HasMany
    {
        return $this->hasMany(FormasiKereta::class, 'aset_sarpras_id');
    }
}
