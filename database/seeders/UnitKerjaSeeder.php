<?php

namespace Database\Seeders;

use App\Models\UnitKerja;
use Illuminate\Database\Seeder;

class UnitKerjaSeeder extends Seeder
{
    public function run(): void
    {
        UnitKerja::updateOrCreate(
            ['id' => 6],
            [
                'kode_unit' => 'DEPO-KRT-YK',
                'nama_unit' => 'Depo Kereta Yogyakarta',
                'wilayah_daop' => 'Daop 6 Yogyakarta',
                'tipe_unit' => 'depo_sarana',
            ],
        );
    }
}
