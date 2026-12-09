<?php

namespace Tests\Feature;

use App\Models\AsetSarpras;
use App\Models\FormasiKeretaRiwayat;
use App\Models\KategoriSarpras;
use App\Models\KeretaApi;
use App\Models\Ticket;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class TrainFormationImportTest extends TestCase
{
    use RefreshDatabase;

    private function unit(): UnitKerja
    {
        return UnitKerja::query()->create([
            'kode_unit' => 'DEPO-KRT-YK',
            'nama_unit' => 'Depo Kereta Yogyakarta',
            'wilayah_daop' => 'Daop 6 Yogyakarta',
            'tipe_unit' => 'depo_sarana',
        ]);
    }

    private function technician(UnitKerja $unit): User
    {
        return $this->user('30001', 'tka', $unit);
    }

    private function user(string $nipp, string $role, UnitKerja $unit): User
    {
        return User::query()->create([
            'nipp' => $nipp,
            'nama_lengkap' => 'Petugas '.$nipp,
            'email' => $nipp.'@kai.test',
            'no_hp' => '0812000000',
            'password' => Hash::make('rahasia123'),
            'role' => $role,
            'spesialisasi_tka' => $role === 'tka' ? 'Mekanik' : null,
            'unit_kerja_id' => $unit->id,
            'is_active' => true,
        ]);
    }

    private function asset(UnitKerja $unit, string $code): AsetSarpras
    {
        $category = KategoriSarpras::query()->firstOrCreate(
            ['kode_kategori' => 'SARANA-IMPOR'],
            ['nama_kategori' => 'Sarana Kereta', 'kelompok_aset' => 'sarana', 'deskripsi' => 'Kategori sarana hasil impor train formation.'],
        );

        return AsetSarpras::query()->create([
            'kode_sarpras' => $code,
            'nama_aset' => $code,
            'kategori_id' => $category->id,
            'unit_induk_id' => $unit->id,
            'status_kondisi' => 'bagus',
            'qr_token' => (string) Str::uuid(),
        ]);
    }

    private function fixtureWorkbook(): string
    {
        $base = tempnam(sys_get_temp_dir(), 'kai-import-');
        @unlink($base);
        $path = $base.'.xlsx';

        $book = new Spreadsheet;
        $sf = $book->getActiveSheet();
        $sf->setTitle('SF');
        $sf->fromArray([
            ['POSISI STAM FORMASI KA'],
            [],
            ['No KA', 'KA 1 / 2', 'KA 3'],
            ['Nama Ka', 'Taksaka', 'Progo'],
            ['Relasi', 'YK-GMR', 'LPN-PSE'],
            ['Jam berangkat', '07.00', '13.00'],
            ['Tanggal', '46211', '46211'],
            ['1', 'K1lux SS NG. 0 24 04', 'K3 SS NG. 0 24 42 Yk'],
            ['2', 'K1SS. 0 18 75', 'PSS. 0 19 10 Yk'],
            ['3', 'M1SS. 0 19 11', 'K3SS. 0 19 31 Yk'],
        ], null, 'A1');

        $ts = $book->createSheet();
        $ts->setTitle('TS');
        $ts->fromArray([
            ['NO', 'NO-TS', 'JENIS TS', 'NAMA KA', 'NO', 'NO SARANA', 'SERI', 'DEPO INDUK'],
            [1, 'TS3', '-', 'TAKSAKA', 1, 'K1 NG', '0 23 25', 'YK'],
            [null, null, null, null, 2, 'M1 NG', '0 23 03', 'YK'],
            [null, null, null, null, 3, 'P NG', '0 23 03', 'YK'],
            [2, 'TS4', '-', 'PROGO', 1, 'K3 NG', '0 24 53', 'YK'],
        ], null, 'A1');

        $inventory = $book->createSheet();
        $inventory->setTitle('Train Merk');
        $inventory->fromArray([
            ['No', 'DIPO', 'NOMOR KERETA BARU', '', 'TRAIN MERK'],
            ['', '', 'JENIS', 'SERI', ''],
            [1, 'YK', 'K1 lux NG', '0 24 04', 'F'],
            [2, 'YK', 'K1 SS', '0 18 75', 'F'],
            [3, 'YK', 'K3 SS NG', '0 24 42', 'F'],
            [4, 'YK', 'B', '0 91 05', 'F'],
        ], null, 'A1');

        (new Xlsx($book))->save($path);

        return $path;
    }

    private function runImport(string $path, UnitKerja $unit): string
    {
        $exitCode = Artisan::call('app:import-formasi-kereta', [
            'file' => $path,
            '--unit' => $unit->kode_unit,
        ]);

        $this->assertSame(0, $exitCode);

        return Artisan::output();
    }

    public function test_import_is_idempotent_and_reports_ka_sarana_and_formasi(): void
    {
        $unit = $this->unit();
        $path = $this->fixtureWorkbook();

        try {
            $output = $this->runImport($path, $unit);
            $this->assertStringContainsString('KA: 2', $output);
            $this->assertStringContainsString('Sarana unik: 11', $output);
            $this->assertStringContainsString('Formasi: 6 posisi pada 2 KA', $output);
            $this->assertStringContainsString('Train set TS: 2', $output);

            $this->assertDatabaseCount('kereta_api', 2);
            $this->assertDatabaseCount('aset_sarpras', 11);
            $this->assertDatabaseCount('formasi_kereta', 6);
            $this->assertDatabaseHas('aset_sarpras', ['kode_sarpras' => 'K1 LUX NG 0 24 04']);
            $this->assertDatabaseHas('aset_sarpras', ['kode_sarpras' => 'B 0 91 05']);

            $taksaka = KeretaApi::query()->where('nama_ka', 'Taksaka')->firstOrFail();
            $this->assertSame('YK-GMR', $taksaka->relasi);
            $this->assertSame(
                ['K1 LUX NG 0 24 04', 'K1 0 18 75', 'M1 0 19 11'],
                $taksaka->formasi()->orderBy('posisi')->with('aset')->get()->pluck('aset.kode_sarpras')->all(),
            );

            $this->runImport($path, $unit);
            $this->assertDatabaseCount('kereta_api', 2);
            $this->assertDatabaseCount('aset_sarpras', 11);
            $this->assertDatabaseCount('formasi_kereta', 6);
        } finally {
            @unlink($path);
        }
    }

    public function test_staged_ticket_creation_stores_train_and_sarana_snapshots(): void
    {
        $unit = $this->unit();
        $path = $this->fixtureWorkbook();

        try {
            $this->runImport($path, $unit);
            $technician = $this->technician($unit);
            $train = KeretaApi::query()->where('nama_ka', 'Taksaka')->firstOrFail();
            $asset = AsetSarpras::query()->where('kode_sarpras', 'K1 LUX NG 0 24 04')->firstOrFail();

            $this->actingAs($technician)->get(route('trains.assets', $train))
                ->assertOk()
                ->assertJsonFragment(['kode_sarpras' => $asset->kode_sarpras]);
            $this->actingAs($technician)->get('/tiket/baru')
                ->assertOk()
                ->assertSee('Nomor KA')
                ->assertSee('name="nomor_sarana"', false);

            $this->actingAs($technician)->post('/tiket', [
                'foto_awal' => UploadedFile::fake()->image('awal.jpg'),
                'kereta_api_id' => $train->id,
                'nomor_sarana' => $asset->kode_sarpras,
                'judul_keluhan' => 'Temuan pada sarana formasi',
                'deskripsi_temuan' => 'Periksa sarana.',
                'lokasi_temuan' => 'Depo',
                'komponen' => 'Interior',
                'dampak_operasi' => 'normal',
            ])->assertSessionHasNoErrors()->assertRedirect();

            $ticket = Ticket::query()->firstOrFail();
            $this->assertSame($asset->id, $ticket->aset_id);
            $this->assertSame('KA 1 / 2', $ticket->nomor_ka);
            $this->assertSame('Taksaka', $ticket->nama_ka);
            $this->assertSame($asset->kode_sarpras, $ticket->nomor_sarana);

            $this->actingAs($technician)->get(route('tickets.show', $ticket))
                ->assertOk()
                ->assertSee('KA 1 / 2')
                ->assertSee($asset->kode_sarpras);
        } finally {
            @unlink($path);
        }
    }

    public function test_cross_unit_technician_sees_all_trains_and_formation_assets(): void
    {
        $ownerUnit = $this->unit();
        $otherUnit = UnitKerja::query()->create([
            'kode_unit' => 'DEPO-KRT-SLO',
            'nama_unit' => 'Depo Kereta Solo Balapan',
            'wilayah_daop' => 'Daop 6 Yogyakarta',
            'tipe_unit' => 'depo_sarana',
        ]);
        $path = $this->fixtureWorkbook();

        try {
            $this->runImport($path, $ownerUnit);

            $technician = $this->technician($otherUnit);
            $train = KeretaApi::query()->where('nama_ka', 'Taksaka')->firstOrFail();
            $asset = AsetSarpras::query()->where('kode_sarpras', 'K1 LUX NG 0 24 04')->firstOrFail();

            $this->assertSame($ownerUnit->id, $asset->unit_induk_id);

            $this->actingAs($technician)->get('/tiket/baru')
                ->assertOk()
                ->assertSee('KA 1 / 2')
                ->assertSee('Progo');

            $this->actingAs($technician)->get(route('trains.assets', $train))
                ->assertOk()
                ->assertJsonFragment(['kode_sarpras' => $asset->kode_sarpras]);
        } finally {
            @unlink($path);
        }
    }

    public function test_manual_sarana_ticket_can_be_created_without_asset_or_train(): void
    {
        $unit = $this->unit();
        $technician = $this->technician($unit);

        $this->actingAs($technician)->post('/tiket', [
            'foto_awal' => UploadedFile::fake()->image('awal.jpg'),
            'sarana_manual' => '1',
            'nomor_sarana' => 'K1 XL 0 99 99',
            'judul_keluhan' => 'Sarana tidak terdaftar',
            'deskripsi_temuan' => 'Nomor sarana diisi manual.',
            'lokasi_temuan' => 'Depo',
            'komponen' => 'Interior',
            'dampak_operasi' => 'normal',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $ticket = Ticket::query()->firstOrFail();
        $this->assertNull($ticket->aset_id);
        $this->assertNull($ticket->nomor_ka);
        $this->assertNull($ticket->nama_ka);
        $this->assertSame('K1 XL 0 99 99', $ticket->nomor_sarana);
    }

    public function test_formation_update_records_entered_and_left_assets(): void
    {
        $unit = $this->unit();
        $path = $this->fixtureWorkbook();

        try {
            $this->runImport($path, $unit);
            $admin = $this->user('30002', 'admin', $unit);
            $train = KeretaApi::query()->where('nama_ka', 'Taksaka')->firstOrFail();
            $current = $train->formasi()->whereNull('berlaku_sampai')->orderBy('posisi')->get();
            $newAsset = AsetSarpras::query()->where('kode_sarpras', 'K3 NG 0 24 53')->firstOrFail();

            $this->actingAs($admin)->put(route('trains.update', $train), [
                'berlaku_pada' => '2026-07-09',
                'aset_ids' => [$newAsset->id, $current[0]->aset_sarpras_id],
            ])->assertSessionHasNoErrors()->assertRedirect();

            $active = $train->formasi()->whereNull('berlaku_sampai')->orderBy('posisi')->get();
            $this->assertSame([$newAsset->id, $current[0]->aset_sarpras_id], $active->pluck('aset_sarpras_id')->all());
            $this->assertSame([1, 2], $active->pluck('posisi')->all());
            $this->assertSame('2026-07-09', $current[1]->fresh()->berlaku_sampai);
            $this->assertDatabaseHas('formasi_kereta_riwayat', [
                'kereta_api_id' => $train->id,
                'aset_sarpras_id' => $newAsset->id,
                'user_id' => $admin->id,
                'aksi' => 'masuk',
            ]);
            $this->assertSame(
                '2026-07-09',
                FormasiKeretaRiwayat::query()
                    ->where('kereta_api_id', $train->id)
                    ->where('aset_sarpras_id', $newAsset->id)
                    ->firstOrFail()
                    ->berlaku_pada
                    ->toDateString(),
            );
            $this->assertDatabaseCount('formasi_kereta_riwayat', 3);
        } finally {
            @unlink($path);
        }
    }

    public function test_kupt_cannot_add_asset_from_another_unit_to_formation(): void
    {
        $unit = $this->unit();
        $path = $this->fixtureWorkbook();

        try {
            $this->runImport($path, $unit);
            $kupt = $this->user('30003', 'kupt', $unit);
            $train = KeretaApi::query()->where('nama_ka', 'Taksaka')->firstOrFail();
            $otherUnit = UnitKerja::query()->create([
                'kode_unit' => 'DEPO-LAIN',
                'nama_unit' => 'Depo Lain',
                'wilayah_daop' => 'Daop 1 Jakarta',
                'tipe_unit' => 'depo_sarana',
            ]);
            $otherAsset = $this->asset($otherUnit, 'K1 NG 0 99 01');

            $this->actingAs($kupt)->put(route('trains.update', $train), [
                'berlaku_pada' => '2026-07-09',
                'aset_ids' => [$otherAsset->id],
            ])->assertForbidden();

            $this->assertDatabaseCount('formasi_kereta_riwayat', 0);
        } finally {
            @unlink($path);
        }
    }
}
