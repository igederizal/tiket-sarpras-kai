<?php

namespace Tests\Feature;

use App\Models\AsetSarpras;
use App\Models\KategoriSarpras;
use App\Models\Ticket;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class OperationalFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function unit(string $kode = 'DEPO-LOK-JNG', string $tipe = 'depo_sarana'): UnitKerja
    {
        return UnitKerja::query()->create([
            'kode_unit' => $kode,
            'nama_unit' => 'Unit '.$kode,
            'wilayah_daop' => 'Daop 1 Jakarta',
            'tipe_unit' => $tipe,
        ]);
    }

    private function kategori(string $kode = 'LOK'): KategoriSarpras
    {
        return KategoriSarpras::query()->firstOrCreate(
            ['kode_kategori' => $kode],
            ['nama_kategori' => 'Lokomotif', 'kelompok_aset' => 'sarana', 'deskripsi' => 'Lokomotif diesel.']
        );
    }

    private function user(string $nipp, string $role, UnitKerja $unit, string $password = 'rahasia123'): User
    {
        return User::query()->create([
            'nipp' => $nipp,
            'nama_lengkap' => 'Petugas '.$nipp,
            'email' => $nipp.'@kai.test',
            'no_hp' => '0812000000',
            'password' => Hash::make($password),
            'role' => $role,
            'spesialisasi_tka' => $role === 'tka' ? 'Mekanik' : null,
            'unit_kerja_id' => $unit->id,
            'is_active' => true,
        ]);
    }

    private function asset(UnitKerja $unit, string $kode = 'CC206-13-01'): AsetSarpras
    {
        return AsetSarpras::query()->create([
            'kode_sarpras' => $kode,
            'nama_aset' => 'Lokomotif '.$kode,
            'kategori_id' => $this->kategori()->id,
            'unit_induk_id' => $unit->id,
            'kode_rangkaian' => 'CC206-13',
            'status_kondisi' => 'bagus',
            'qr_token' => (string) Str::uuid(),
        ]);
    }

    private function importFile(array $rows): UploadedFile
    {
        $export = new class($rows) implements FromArray
        {
            public function __construct(private array $rows) {}

            public function array(): array
            {
                return $this->rows;
            }
        };

        $name = 'uji-import-'.uniqid().'.xlsx';
        Excel::store($export, $name, 'local');
        $path = Storage::disk('local')->path($name);

        return new UploadedFile($path, $name, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    public function test_admin_imports_assets_from_excel_and_skips_duplicates(): void
    {
        $unit = $this->unit();
        $admin = $this->user('10001', 'admin', $unit);
        $this->asset($unit, 'CC206-13-01');

        $rows = [
            ['kode_sarpras', 'nama_aset', 'kode_kategori', 'kode_unit_induk', 'kode_rangkaian', 'spesifikasi_singkat', 'status_kondisi'],
            ['CC206-99-01', 'Lokomotif CC206 99 01', 'LOK', 'DEPO-LOK-JNG', 'CC206-99', 'Diesel elektrik', 'bagus'],
            ['CC206-99-02', 'Lokomotif CC206 99 02', 'LOK', 'DEPO-LOK-JNG', 'CC206-99', 'Diesel elektrik', 'cacat_minor'],
            ['CC206-13-01', 'Lokomotif Duplikat', 'LOK', 'DEPO-LOK-JNG', 'CC206-13', 'Duplikat', 'bagus'],
            ['CC206-99-03', 'Kategori Salah', 'XYZ', 'DEPO-LOK-JNG', '', '', 'bagus'],
        ];

        $file = $this->importFile($rows);

        $response = $this->actingAs($admin)->post('/aset/import', ['file' => $file]);

        $response->assertRedirect();
        $response->assertSessionHas('status');
        $response->assertSessionHas('import_stats', fn ($stats) => $stats['imported'] === 2
            && count($stats['duplicates']) === 1
            && count($stats['errors']) === 1);

        $this->assertDatabaseHas('aset_sarpras', ['kode_sarpras' => 'CC206-99-01', 'status_kondisi' => 'bagus']);
        $this->assertDatabaseHas('aset_sarpras', ['kode_sarpras' => 'CC206-99-02', 'status_kondisi' => 'cacat_minor']);
        $this->assertDatabaseMissing('aset_sarpras', ['kode_sarpras' => 'CC206-99-03']);

        $imported = AsetSarpras::query()->where('kode_sarpras', 'CC206-99-01')->firstOrFail();
        $this->assertNotEmpty($imported->qr_token);
        $this->assertSame(3, AsetSarpras::query()->count());

        @unlink(Storage::disk('local')->path($file->getFilename()));
    }

    public function test_template_import_download_returns_excel_file(): void
    {
        $unit = $this->unit();
        $admin = $this->user('10001', 'admin', $unit);

        $response = $this->actingAs($admin)->get('/aset/template-import');

        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('template-import-aset', $response->headers->get('Content-Disposition'));
    }

    public function test_kupt_prints_bulk_qr_labels_pdf(): void
    {
        $unit = $this->unit();
        $kupt = $this->user('10001', 'kupt', $unit);
        $assetA = $this->asset($unit, 'CC206-13-01');
        $assetB = $this->asset($unit, 'CC206-13-02');

        $response = $this->actingAs($kupt)->get('/aset/cetak-qr?ids[]='.$assetA->id.'&ids[]='.$assetB->id);

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_cetak_qr_requires_selection(): void
    {
        $unit = $this->unit();
        $kupt = $this->user('10001', 'kupt', $unit);

        $this->actingAs($kupt)->get('/aset/cetak-qr')->assertSessionHasErrors('ids');
    }

    public function test_asset_import_and_bulk_qr_are_restricted_by_role(): void
    {
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $manajemen = $this->user('30001', 'management', $unit, 'manajemen123');
        $asset = $this->asset($unit);

        $this->actingAs($tka)->get('/aset/template-import')->assertForbidden();
        $this->actingAs($tka)->get('/aset/cetak-qr?ids[]='.$asset->id)->assertForbidden();

        $this->actingAs($manajemen)->get('/aset/template-import')->assertForbidden();
        $this->actingAs($manajemen)->get('/aset/cetak-qr?ids[]='.$asset->id)->assertForbidden();

        $this->actingAs($tka)->post('/aset/import', [])->assertForbidden();
    }

    public function test_admin_can_import_assets_from_excel(): void
    {
        $pusat = $this->unit('PUSAT', 'pusat');
        $admin = $this->user('10001', 'admin', $pusat);
        $this->kategori('LOK');

        $rows = [
            ['kode_sarpras', 'nama_aset', 'kode_kategori', 'kode_unit_induk', 'kode_rangkaian', 'spesifikasi_singkat', 'status_kondisi'],
            ['KRT-IMP-01', 'Kereta Import 01', 'LOK', 'PUSAT', '', 'Data uji import manajemen', 'bagus'],
        ];

        $file = $this->importFile($rows);

        $response = $this->actingAs($admin)->post('/aset/import', ['file' => $file]);

        $response->assertRedirect();
        $response->assertSessionHas('import_stats', fn ($stats) => $stats['imported'] === 1);

        $this->assertDatabaseHas('aset_sarpras', ['kode_sarpras' => 'KRT-IMP-01']);

        @unlink(Storage::disk('local')->path($file->getFilename()));
    }

    public function test_admin_creates_user_who_can_login(): void
    {
        $unit = $this->unit();
        $admin = $this->user('10001', 'admin', $unit);

        $this->actingAs($admin)->post('/admin/users', [
            'nipp' => '40001',
            'nama_lengkap' => 'Teknisi Baru',
            'email' => 'teknisi.baru@kai.test',
            'no_hp' => '081299990001',
            'role' => 'tka',
            'spesialisasi_tka' => 'Elektrik',
            'unit_kerja_id' => $unit->id,
            'password' => 'passwordbaru1',
        ])->assertRedirect(route('admin.users.index'));

        $created = User::query()->where('nipp', '40001')->firstOrFail();
        $this->assertSame('tka', $created->role);
        $this->assertTrue($created->is_active);
        $this->assertTrue(Hash::check('passwordbaru1', $created->password));

        auth()->logout();
        $this->flushSession();

        $this->post('/login', ['nipp' => '40001', 'password' => 'passwordbaru1'])->assertRedirect('/');
        $this->assertAuthenticatedAs($created);
    }

    public function test_admin_updates_user_role_and_resets_password(): void
    {
        $unit = $this->unit();
        $admin = $this->user('10001', 'admin', $unit);
        $target = $this->user('20001', 'tka', $unit);

        $this->actingAs($admin)->patch('/admin/users/'.$target->id, [
            'nipp' => '20001',
            'nama_lengkap' => 'Nama Diubah',
            'email' => $target->email,
            'no_hp' => '0812000001',
            'role' => 'admin',
            'spesialisasi_tka' => null,
            'unit_kerja_id' => $unit->id,
        ])->assertRedirect(route('admin.users.index'));

        $target->refresh();
        $this->assertSame('admin', $target->role);
        $this->assertSame('Nama Diubah', $target->nama_lengkap);
        $this->assertTrue(Hash::check('rahasia123', $target->password), 'Password lama harus tetap bila dikosongkan.');

        $this->actingAs($admin)->patch('/admin/users/'.$target->id.'/reset-password', [
            'password' => 'passwordbaru2',
            'password_confirmation' => 'passwordbaru2',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('passwordbaru2', $target->refresh()->password));
    }

    public function test_admin_toggles_user_active_and_inactive_cannot_login(): void
    {
        $unit = $this->unit();
        $admin = $this->user('10001', 'admin', $unit);
        $target = $this->user('20001', 'tka', $unit);

        $this->actingAs($admin)->patch('/admin/users/'.$target->id.'/toggle-active')->assertRedirect();
        $this->assertFalse($target->refresh()->is_active);

        auth()->logout();
        $this->flushSession();

        $this->post('/login', ['nipp' => '20001', 'password' => 'rahasia123'])->assertSessionHasErrors('nipp');
        $this->assertGuest();

        $this->actingAs($admin)->patch('/admin/users/'.$target->id.'/toggle-active')->assertRedirect();
        $this->assertTrue($target->refresh()->is_active);
    }

    public function test_admin_cannot_deactivate_own_account(): void
    {
        $unit = $this->unit();
        $admin = $this->user('10001', 'admin', $unit);

        $this->actingAs($admin)->patch('/admin/users/'.$admin->id.'/toggle-active')->assertSessionHasErrors('user');
        $this->assertTrue($admin->refresh()->is_active);
    }

    public function test_admin_manages_unit_kerja(): void
    {
        $unit = $this->unit();
        $admin = $this->user('10001', 'admin', $unit);

        $this->actingAs($admin)->post('/admin/unit-kerja', [
            'kode_unit' => 'ST-BD',
            'nama_unit' => 'Stasiun Bandung',
            'wilayah_daop' => 'Daop 2 Bandung',
            'tipe_unit' => 'stasiun',
        ])->assertRedirect(route('admin.unit-kerja.index'));

        $created = UnitKerja::query()->where('kode_unit', 'ST-BD')->firstOrFail();

        $this->actingAs($admin)->post('/admin/unit-kerja', [
            'kode_unit' => 'ST-BD',
            'nama_unit' => 'Duplikat',
            'wilayah_daop' => 'Daop 2 Bandung',
            'tipe_unit' => 'stasiun',
        ])->assertSessionHasErrors('kode_unit');

        $this->actingAs($admin)->patch('/admin/unit-kerja/'.$created->id, [
            'kode_unit' => 'ST-BD',
            'nama_unit' => 'Stasiun Bandung Kota',
            'wilayah_daop' => 'Daop 2 Bandung',
            'tipe_unit' => 'stasiun',
        ])->assertRedirect(route('admin.unit-kerja.index'));

        $this->assertSame('Stasiun Bandung Kota', $created->refresh()->nama_unit);
    }

    public function test_non_admin_cannot_access_admin_pages(): void
    {
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $manajemen = $this->user('30001', 'management', $unit, 'manajemen123');

        foreach ([$tka, $manajemen] as $user) {
            $this->actingAs($user)->get('/admin/users')->assertForbidden();
            $this->actingAs($user)->get('/admin/users/create')->assertForbidden();
            $this->actingAs($user)->get('/admin/unit-kerja')->assertForbidden();
        }
    }

    public function test_pending_tickets_shown_on_management_dashboard_and_excel(): void
    {
        $pusat = $this->unit('PUSAT', 'pusat');
        $manajemen = $this->user('30001', 'management', $pusat, 'manajemen123');
        $admin = $this->user('10001', 'admin', $pusat);
        $tka = $this->user('20001', 'tka', $pusat);
        $asset = $this->asset($pusat);

        $this->actingAs($tka)->post('/tiket', [
            'aset_id' => $asset->kode_sarpras,
            'judul_keluhan' => 'Bearing aus',
            'foto_awal' => UploadedFile::fake()->image('awal.jpg'),
            'deskripsi_temuan' => 'Bearing berbunyi.',
            'lokasi_temuan' => 'Depo',
            'urgensi' => 'high',
            'komponen' => 'Bogie',
            'dampak_operasi' => 'normal',
        ])->assertRedirect();

        $ticket = Ticket::query()->firstOrFail();

        $this->actingAs($tka)->patch('/tiket/'.$ticket->id.'/status', ['status_tiket' => 'on_progress'])->assertSessionHasNoErrors();
        $this->actingAs($tka)->patch('/tiket/'.$ticket->id.'/status', [
            'status_tiket' => 'pending',
            'keterangan_pending' => 'Menunggu bearing SKF 6208 dari gudang pusat.',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('pending', $ticket->refresh()->status_tiket);

        $this->actingAs($manajemen)->get('/')
            ->assertOk()
            ->assertSee('Daftar Tiket Pending')
            ->assertSee($ticket->nomor_tiket)
            ->assertSee('Menunggu bearing SKF 6208');

        $response = $this->actingAs($manajemen)->get('/laporan/excel');
        $response->assertOk();
        $this->assertStringContainsString('.xlsx', $response->headers->get('Content-Disposition'));
    }
}
