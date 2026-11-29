<?php

namespace Database\Seeders;

use App\Models\KategoriSarpras;
use Illuminate\Database\Seeder;

class KategoriSarprasSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'kode_kategori' => 'LOK',
                'nama_kategori' => 'Lokomotif',
                'kelompok_aset' => 'sarana',
                'deskripsi' => 'Lokomotif diesel elektrik dan diesel hidraulik untuk operasi kereta.',
            ],
            [
                'kode_kategori' => 'KRT',
                'nama_kategori' => 'Kereta Penumpang',
                'kelompok_aset' => 'sarana',
                'deskripsi' => 'Kereta eksekutif, bisnis, ekonomi, dan kereta khusus penumpang.',
            ],
            [
                'kode_kategori' => 'JRB',
                'nama_kategori' => 'Jalan Rel & Jembatan',
                'kelompok_aset' => 'prasarana',
                'deskripsi' => 'Rel, wesel, bantalan, jembatan, dan bangunan jalan rel.',
            ],
            [
                'kode_kategori' => 'SNT',
                'nama_kategori' => 'Sintelis',
                'kelompok_aset' => 'prasarana',
                'deskripsi' => 'Sistem persinyalan, telekomunikasi, dan kelistrikan operasi.',
            ],
            [
                'kode_kategori' => 'FST',
                'nama_kategori' => 'Fasilitas Stasiun',
                'kelompok_aset' => 'prasarana',
                'deskripsi' => 'Fasilitas pelayanan penumpang dan bangunan stasiun.',
            ],
        ];

        foreach ($categories as $category) {
            KategoriSarpras::updateOrCreate(
                ['kode_kategori' => $category['kode_kategori']],
                $category
            );
        }
    }
}
