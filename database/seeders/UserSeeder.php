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
        $unitId = UnitKerja::query()->where('kode_unit', 'DEPO-KRT-YK')->value('id');

        $users = [
            [
                'nipp' => '10001',
                'nama_lengkap' => 'Admin Daop 6',
                'email' => 'admin.daop6@kai.id',
                'no_hp' => null,
                'role' => 'admin',
                'spesialisasi_tka' => null,
                'unit_kerja_id' => $unitId,
                'password' => 'admin123',
            ],
            [
                'nipp' => '30001',
                'nama_lengkap' => 'Management Daop 6',
                'email' => 'management.daop6@kai.id',
                'no_hp' => null,
                'role' => 'management',
                'spesialisasi_tka' => null,
                'unit_kerja_id' => $unitId,
                'password' => 'manajemen123',
            ],
            [
                'nipp' => '40002',
                'nama_lengkap' => 'Slamet Riyadi',
                'email' => 'slamet.riyadi@kai.id',
                'no_hp' => '081240004002',
                'role' => 'kupt',
                'spesialisasi_tka' => null,
                'unit_kerja_id' => $unitId,
                'password' => 'kupt123',
            ],
            [
                'nipp' => '20004',
                'nama_lengkap' => 'Joko Prasetyo',
                'email' => 'joko.prasetyo@kai.id',
                'no_hp' => '081220002004',
                'role' => 'tka',
                'spesialisasi_tka' => 'Mekanik',
                'unit_kerja_id' => $unitId,
                'password' => 'tka123',
            ],
            [
                'nipp' => '50002',
                'nama_lengkap' => 'Bambang Sutrisno',
                'email' => 'bambang.sutrisno@kai.id',
                'no_hp' => '081250005002',
                'role' => 'dc',
                'spesialisasi_tka' => null,
                'unit_kerja_id' => $unitId,
                'password' => 'dc123',
            ],
        ];

        foreach ($users as $data) {
            $password = $data['password'];
            unset($data['password']);

            User::updateOrCreate(
                ['nipp' => $data['nipp']],
                [...$data, 'password' => Hash::make($password), 'is_active' => true, 'must_change_password' => false]
            );
        }
    }
}
