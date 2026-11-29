<?php

namespace Database\Seeders;

use App\Models\AsetSarpras;
use App\Models\KategoriSarpras;
use App\Models\UnitKerja;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AsetSarprasSeeder extends Seeder
{
    public function run(): void
    {
        $categories = KategoriSarpras::query()->pluck('id', 'kode_kategori');
        $units = UnitKerja::query()->pluck('id', 'kode_unit');

        $assets = [
            [
                'kode_sarpras' => 'CC206-13-01',
                'nama_aset' => 'Lokomotif CC206 13 01',
                'kategori_id' => $categories['LOK'],
                'unit_induk_id' => $units['DEPO-LOK-JNG'],
                'kode_rangkaian' => 'CC206-13',
                'spesifikasi_singkat' => 'Lokomotif diesel elektrik, daya 1.500 HP, berat 106 ton.',
                'jadwal_perawatan_berikutnya' => '2026-12-03',
                'status_kondisi' => 'bagus',
            ],
            [
                'kode_sarpras' => 'CC206-13-02',
                'nama_aset' => 'Lokomotif CC206 13 02',
                'kategori_id' => $categories['LOK'],
                'unit_induk_id' => $units['DEPO-LOK-JNG'],
                'kode_rangkaian' => 'CC206-13',
                'spesifikasi_singkat' => 'Lokomotif diesel elektrik, daya 1.500 HP, berat 106 ton.',
                'jadwal_perawatan_berikutnya' => '2026-11-28',
                'status_kondisi' => 'cacat_minor',
            ],
            [
                'kode_sarpras' => 'CC201-83-05',
                'nama_aset' => 'Lokomotif CC201 83 05',
                'kategori_id' => $categories['LOK'],
                'unit_induk_id' => $units['DEPO-LOK-JNG'],
                'kode_rangkaian' => 'CC201-83',
                'spesifikasi_singkat' => 'Lokomotif diesel elektrik, daya 1.450 HP, berat 84 ton.',
                'jadwal_perawatan_berikutnya' => '2026-12-10',
                'status_kondisi' => 'butuh_perbaikan',
            ],
            [
                'kode_sarpras' => 'K1-0-18-01',
                'nama_aset' => 'Kereta Eksekutif K1 0 18 01',
                'kategori_id' => $categories['KRT'],
                'unit_induk_id' => $units['DEPO-KRT-JKTK'],
                'kode_rangkaian' => 'K1-0-18',
                'spesifikasi_singkat' => 'Kereta eksekutif, kapasitas 50 penumpang, pendingin udara.',
                'jadwal_perawatan_berikutnya' => '2026-12-01',
                'status_kondisi' => 'bagus',
            ],
            [
                'kode_sarpras' => 'K1-0-18-02',
                'nama_aset' => 'Kereta Eksekutif K1 0 18 02',
                'kategori_id' => $categories['KRT'],
                'unit_induk_id' => $units['DEPO-KRT-JKTK'],
                'kode_rangkaian' => 'K1-0-18',
                'spesifikasi_singkat' => 'Kereta eksekutif, kapasitas 50 penumpang, pendingin udara.',
                'jadwal_perawatan_berikutnya' => '2026-11-25',
                'status_kondisi' => 'dalam_perbaikan',
            ],
            [
                'kode_sarpras' => 'K3-0-18-01',
                'nama_aset' => 'Kereta Ekonomi K3 0 18 01',
                'kategori_id' => $categories['KRT'],
                'unit_induk_id' => $units['DEPO-KRT-JKTK'],
                'kode_rangkaian' => 'K3-0-18',
                'spesifikasi_singkat' => 'Kereta ekonomi, kapasitas 106 penumpang, kipas angin.',
                'jadwal_perawatan_berikutnya' => '2026-12-07',
                'status_kondisi' => 'bagus',
            ],
            [
                'kode_sarpras' => 'K3-0-18-02',
                'nama_aset' => 'Kereta Ekonomi K3 0 18 02',
                'kategori_id' => $categories['KRT'],
                'unit_induk_id' => $units['DEPO-KRT-JKTK'],
                'kode_rangkaian' => 'K3-0-18',
                'spesifikasi_singkat' => 'Kereta ekonomi, kapasitas 106 penumpang, kipas angin.',
                'jadwal_perawatan_berikutnya' => '2026-12-15',
                'status_kondisi' => 'cacat_minor',
            ],
            [
                'kode_sarpras' => 'WESEL-MGR-01',
                'nama_aset' => 'Wesel Manggarai 01',
                'kategori_id' => $categories['JRB'],
                'unit_induk_id' => $units['RESOR-JR-MGR'],
                'kode_rangkaian' => null,
                'spesifikasi_singkat' => 'Wesel tipe R54, jalur 3, wesel kiri.',
                'jadwal_perawatan_berikutnya' => '2026-11-27',
                'status_kondisi' => 'cacat_minor',
            ],
            [
                'kode_sarpras' => 'JEMBATAN-BH-101',
                'nama_aset' => 'Jembatan BH 101 Manggarai',
                'kategori_id' => $categories['JRB'],
                'unit_induk_id' => $units['RESOR-JR-MGR'],
                'kode_rangkaian' => null,
                'spesifikasi_singkat' => 'Jembatan baja bentang 25 meter, jalur hulu.',
                'jadwal_perawatan_berikutnya' => '2026-12-20',
                'status_kondisi' => 'bagus',
            ],
            [
                'kode_sarpras' => 'REL-MGR-04',
                'nama_aset' => 'Jalan Rel KM 4+200 Manggarai',
                'kategori_id' => $categories['JRB'],
                'unit_induk_id' => $units['RESOR-JR-MGR'],
                'kode_rangkaian' => null,
                'spesifikasi_singkat' => 'Rel R54, bantalan beton, jalur 4.',
                'jadwal_perawatan_berikutnya' => '2026-12-05',
                'status_kondisi' => 'bagus',
            ],
            [
                'kode_sarpras' => 'SINYAL-MGR-01',
                'nama_aset' => 'Sinyal Elektrik Manggarai 01',
                'kategori_id' => $categories['SNT'],
                'unit_induk_id' => $units['RESOR-JR-MGR'],
                'kode_rangkaian' => null,
                'spesifikasi_singkat' => 'Sinyal muka, lampu LED, sistem persinyalan elektrik.',
                'jadwal_perawatan_berikutnya' => '2026-12-02',
                'status_kondisi' => 'bagus',
            ],
            [
                'kode_sarpras' => 'TELKOM-MGR-02',
                'nama_aset' => 'Perangkat Telekomunikasi Manggarai 02',
                'kategori_id' => $categories['SNT'],
                'unit_induk_id' => $units['RESOR-JR-MGR'],
                'kode_rangkaian' => null,
                'spesifikasi_singkat' => 'Radio trunking, frekuensi 400 MHz, 16 kanal.',
                'jadwal_perawatan_berikutnya' => '2026-12-12',
                'status_kondisi' => 'butuh_perbaikan',
            ],
            [
                'kode_sarpras' => 'PERSINYALAN-JKTK-03',
                'nama_aset' => 'Persinyalan Stasiun Jakarta Kota 03',
                'kategori_id' => $categories['SNT'],
                'unit_induk_id' => $units['ST-JKTK'],
                'kode_rangkaian' => null,
                'spesifikasi_singkat' => 'Interlocking elektrik, 32 rute, terhubung ke pusat kendali.',
                'jadwal_perawatan_berikutnya' => '2026-12-18',
                'status_kondisi' => 'bagus',
            ],
            [
                'kode_sarpras' => 'ESKALATOR-JKTK-01',
                'nama_aset' => 'Eskalator Stasiun Jakarta Kota 01',
                'kategori_id' => $categories['FST'],
                'unit_induk_id' => $units['ST-JKTK'],
                'kode_rangkaian' => null,
                'spesifikasi_singkat' => 'Eskalator naik, lebar 1 meter, kapasitas 6.000 orang per jam.',
                'jadwal_perawatan_berikutnya' => '2026-11-30',
                'status_kondisi' => 'cacat_minor',
            ],
            [
                'kode_sarpras' => 'LIFT-JKTK-01',
                'nama_aset' => 'Lift Stasiun Jakarta Kota 01',
                'kategori_id' => $categories['FST'],
                'unit_induk_id' => $units['ST-JKTK'],
                'kode_rangkaian' => null,
                'spesifikasi_singkat' => 'Lift penumpang, kapasitas 1.000 kg, dua lantai.',
                'jadwal_perawatan_berikutnya' => '2026-12-22',
                'status_kondisi' => 'bagus',
            ],
        ];

        foreach ($assets as $asset) {
            $record = AsetSarpras::firstOrNew(['kode_sarpras' => $asset['kode_sarpras']]);
            $record->fill($asset);

            if (blank($record->qr_token)) {
                $record->qr_token = (string) Str::uuid();
            }

            $record->save();
        }
    }
}
