<?php

namespace Database\Seeders;

use App\Models\UnitKerja;
use Illuminate\Database\Seeder;

class UnitKerjaSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            [
                'kode_unit' => 'PUSAT',
                'nama_unit' => 'Kantor Pusat PT Kereta Api Indonesia (Persero)',
                'wilayah_daop' => 'Jakarta',
                'tipe_unit' => 'pusat',
            ],
            [
                'kode_unit' => 'DAOP-1',
                'nama_unit' => 'Daerah Operasi 1 Jakarta',
                'wilayah_daop' => 'Daop 1 Jakarta',
                'tipe_unit' => 'daop_divre',
            ],
            [
                'kode_unit' => 'DEPO-LOK-JNG',
                'nama_unit' => 'Depo Lokomotif Jatinegara',
                'wilayah_daop' => 'Daop 1 Jakarta',
                'tipe_unit' => 'depo_sarana',
            ],
            [
                'kode_unit' => 'DEPO-KRT-JKTK',
                'nama_unit' => 'Depo Kereta Jakarta Kota',
                'wilayah_daop' => 'Daop 1 Jakarta',
                'tipe_unit' => 'depo_sarana',
            ],
            [
                'kode_unit' => 'RESOR-JR-MGR',
                'nama_unit' => 'Resort Jalan Rel Manggarai',
                'wilayah_daop' => 'Daop 1 Jakarta',
                'tipe_unit' => 'resort_prasarana',
            ],
            [
                'kode_unit' => 'ST-JKTK',
                'nama_unit' => 'Stasiun Jakarta Kota',
                'wilayah_daop' => 'Daop 1 Jakarta',
                'tipe_unit' => 'stasiun',
            ],
        ];

        foreach ($units as $unit) {
            UnitKerja::updateOrCreate(['kode_unit' => $unit['kode_unit']], $unit);
        }
    }
}
