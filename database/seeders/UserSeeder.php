<?php

namespace Database\Seeders;

use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $unitIds = UnitKerja::query()->pluck('id', 'kode_unit');

        $users = [
            [
                'nipp' => '10001',
                'nama_lengkap' => 'Ahmad Fauzi',
                'email' => 'ahmad.fauzi@kai.id',
                'no_hp' => '081210001001',
                'role' => 'admin',
                'spesialisasi_tka' => null,
                'unit_kerja_id' => $unitIds['DAOP-1'],
                'password' => 'admin123',
            ],
            [
                'nipp' => '10002',
                'nama_lengkap' => 'Siti Nurhaliza',
                'email' => 'siti.nurhaliza@kai.id',
                'no_hp' => '081210001002',
                'role' => 'admin',
                'spesialisasi_tka' => null,
                'unit_kerja_id' => $unitIds['DEPO-KRT-JKTK'],
                'password' => 'admin123',
            ],
            [
                'nipp' => '20001',
                'nama_lengkap' => 'Budi Santoso',
                'email' => 'budi.santoso@kai.id',
                'no_hp' => '081220002001',
                'role' => 'tka',
                'spesialisasi_tka' => 'Mekanik',
                'unit_kerja_id' => $unitIds['DEPO-LOK-JNG'],
                'password' => 'tka123',
            ],
            [
                'nipp' => '20002',
                'nama_lengkap' => 'Rizky Pratama',
                'email' => 'rizky.pratama@kai.id',
                'no_hp' => '081220002002',
                'role' => 'tka',
                'spesialisasi_tka' => 'Elektrik',
                'unit_kerja_id' => $unitIds['DEPO-KRT-JKTK'],
                'password' => 'tka123',
            ],
            [
                'nipp' => '20003',
                'nama_lengkap' => 'Dedi Kurniawan',
                'email' => 'dedi.kurniawan@kai.id',
                'no_hp' => '081220002003',
                'role' => 'tka',
                'spesialisasi_tka' => 'Sinyal',
                'unit_kerja_id' => $unitIds['RESOR-JR-MGR'],
                'password' => 'tka123',
            ],
            [
                'nipp' => '30001',
                'nama_lengkap' => 'Hendra Wijaya',
                'email' => 'hendra.wijaya@kai.id',
                'no_hp' => '081230003001',
                'role' => 'management',
                'spesialisasi_tka' => null,
                'unit_kerja_id' => $unitIds['PUSAT'],
                'password' => 'manajemen123',
            ],
            [
                'nipp' => '30002',
                'nama_lengkap' => 'Dewi Anggraini',
                'email' => 'dewi.anggraini@kai.id',
                'no_hp' => '081230003002',
                'role' => 'management',
                'spesialisasi_tka' => null,
                'unit_kerja_id' => $unitIds['DAOP-1'],
                'password' => 'manajemen123',
            ],
            [
                'nipp' => '40001',
                'nama_lengkap' => 'Andi Prasetyo',
                'email' => 'andi.prasetyo@kai.id',
                'no_hp' => '081240004001',
                'role' => 'kupt',
                'spesialisasi_tka' => null,
                'unit_kerja_id' => $unitIds['DEPO-LOK-JNG'],
                'password' => 'kupt123',
            ],
            [
                'nipp' => '50001',
                'nama_lengkap' => 'Dian Lestari',
                'email' => 'dian.lestari@kai.id',
                'no_hp' => '081250005001',
                'role' => 'dc',
                'spesialisasi_tka' => null,
                'unit_kerja_id' => $unitIds['DEPO-LOK-JNG'],
                'password' => 'dc123',
            ],
        ];

        foreach ($users as $data) {
            $password = $data['password'];
            unset($data['password']);

            User::updateOrCreate(
                ['nipp' => $data['nipp']],
                [...$data, 'password' => Hash::make($password), 'is_active' => true]
            );
        }
    }
}
