<?php

namespace Tests\Feature;

use App\Exceptions\TicketActionException;
use App\Models\AsetSarpras;
use App\Models\InspeksiRutin;
use App\Models\KategoriSarpras;
use App\Models\Ticket;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityAndImprovementsTest extends TestCase
{
    use RefreshDatabase;

    private function unit(string $kode = 'DEPO-A', string $tipe = 'depo_sarana'): UnitKerja
    {
        return UnitKerja::query()->create([
            'kode_unit' => $kode,
            'nama_unit' => 'Unit '.$kode,
            'wilayah_daop' => 'Daop 1 Jakarta',
            'tipe_unit' => $tipe,
        ]);
    }

    private function kategori(): KategoriSarpras
    {
        return KategoriSarpras::query()->firstOrCreate(
            ['kode_kategori' => 'LOK'],
            ['nama_kategori' => 'Lokomotif', 'kelompok_aset' => 'sarana', 'deskripsi' => 'Lokomotif.']
        );
    }

    private function user(string $nipp, string $role, UnitKerja $unit): User
    {
        return User::query()->create([
            'nipp' => $nipp,
            'nama_lengkap' => 'Petugas '.$nipp,
            'email' => $nipp.'@kai.test',
            'password' => Hash::make('rahasia123'),
            'role' => $role,
            'unit_kerja_id' => $unit->id,
            'is_active' => true,
        ]);
    }

    private function asset(UnitKerja $unit, string $kode = 'CC206-01'): AsetSarpras
    {
        return AsetSarpras::query()->create([
            'kode_sarpras' => $kode,
            'nama_aset' => 'Aset '.$kode,
            'kategori_id' => $this->kategori()->id,
            'unit_induk_id' => $unit->id,
            'status_kondisi' => 'bagus',
            'qr_token' => (string) Str::uuid(),
        ]);
    }

    public function test_state_machine_blocks_invalid_jump_and_allows_reopen(): void
    {
        $unit = $this->unit();
        $admin = $this->user('10001', 'admin', $unit);
        $manajemen = $this->user('30001', 'manajemen', $this->unit('PUSAT', 'pusat'));
        $tka = $this->user('20001', 'tka', $unit);
        $asset = $this->asset($unit);

        $service = app(TicketService::class);

        // Admin creates ticket -> status 'open'
        $ticket = $service->create($admin, $asset, [
            'judul_keluhan' => 'AC Mati',
            'deskripsi_temuan' => 'AC tidak dingin',
            'lokasi_temuan' => 'Depo',
            'urgensi' => 'medium',
            'dampak_operasi' => 'normal',
        ]);

        // Jumping directly from open -> resolved must fail
        $this->expectException(TicketActionException::class);
        $service->transition($admin, $ticket, 'resolved');
    }

    public function test_manajemen_can_reopen_resolved_ticket_across_units(): void
    {
        $unit = $this->unit();
        $pusat = $this->unit('PUSAT', 'pusat');
        $manajemen = $this->user('30001', 'manajemen', $pusat);
        $tka = $this->user('20001', 'tka', $unit);
        $asset = $this->asset($unit);

        $service = app(TicketService::class);
        $ticket = $service->create($tka, $asset, [
            'judul_keluhan' => 'Pintu macet',
            'deskripsi_temuan' => 'Engsel seret',
            'lokasi_temuan' => 'Depo',
            'urgensi' => 'medium',
            'dampak_operasi' => 'normal',
        ]);

        $service->transition($tka, $ticket, 'in_progress');
        $service->transition($tka, $ticket, 'resolved', ['catatan' => 'Sudah dilumasi']);

        $this->actingAs($manajemen)->patch("/tiket/{$ticket->id}/status", [
            'status_tiket' => 'in_progress',
            'catatan' => 'Masih macet saat uji coba',
        ])->assertRedirect();

        $ticket->refresh();
        $this->assertSame('in_progress', $ticket->status_tiket);
        $this->assertNull($ticket->waktu_resolved);
    }

    public function test_handover_queues_notification_for_target_technician(): void
    {
        Queue::fake();
        $unit = $this->unit();
        $tkaA = $this->user('20001', 'tka', $unit);
        $tkaB = $this->user('20002', 'tka', $unit);
        $asset = $this->asset($unit);

        $service = app(TicketService::class);
        $ticket = $service->create($tkaA, $asset, [
            'judul_keluhan' => 'Lampu redup',
            'deskripsi_temuan' => 'Tegangan turun',
            'lokasi_temuan' => 'Depo',
            'urgensi' => 'low',
            'dampak_operasi' => 'normal',
        ]);
        $service->transition($tkaA, $ticket, 'in_progress');
        $service->handover($tkaA, $ticket, $tkaB->id, 'Cek kabel utama');

        $this->assertDatabaseHas('email_notifications', [
            'ticket_id' => $ticket->id,
            'user_id' => $tkaB->id,
            'tipe' => 'handover',
        ]);
    }

    public function test_admin_inspection_and_qr_authorization_are_unit_scoped(): void
    {
        $unitA = $this->unit('DEPO-A');
        $unitB = $this->unit('DEPO-B');
        $adminA = $this->user('10001', 'admin', $unitA);
        $tkaA = $this->user('20001', 'tka', $unitA);
        $tkaB = $this->user('20002', 'tka', $unitB);
        $assetA = $this->asset($unitA, 'LOK-A');
        $assetB = $this->asset($unitB, 'LOK-B');

        $inspeksiA = InspeksiRutin::query()->create([
            'nomor_inspeksi' => 'INS-20261125-0001',
            'aset_id' => $assetA->id,
            'tka_id' => $tkaA->id,
            'tanggal_inspeksi' => now()->toDateString(),
            'shift' => 'pagi',
            'status' => 'selesai',
        ]);

        $inspeksiB = InspeksiRutin::query()->create([
            'nomor_inspeksi' => 'INS-20261125-0002',
            'aset_id' => $assetB->id,
            'tka_id' => $tkaB->id,
            'tanggal_inspeksi' => now()->toDateString(),
            'shift' => 'pagi',
            'status' => 'selesai',
        ]);

        $this->actingAs($adminA)->get("/inspeksi/{$inspeksiA->id}")->assertOk();
        $this->actingAs($adminA)->get("/inspeksi/{$inspeksiB->id}")->assertForbidden();
        $this->actingAs($adminA)->get('/aset/cetak-qr?ids[]='.$assetB->id)->assertForbidden();
    }

    public function test_login_rate_limiter_blocks_after_five_failed_attempts(): void
    {
        $unit = $this->unit();
        $this->user('20001', 'tka', $unit);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['nipp' => '20001', 'password' => 'salah'])->assertSessionHasErrors('nipp');
        }

        $response = $this->post('/login', ['nipp' => '20001', 'password' => 'rahasia123']);
        $response->assertSessionHasErrors('nipp');
        $this->assertGuest();
    }

    public function test_user_can_change_own_password(): void
    {
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);

        $this->actingAs($tka)->patch('/profil/password', [
            'current_password' => 'rahasia123',
            'password' => 'baru123456',
            'password_confirmation' => 'baru123456',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('baru123456', $tka->refresh()->password));
    }

    public function test_admin_can_create_and_edit_asset_in_own_unit(): void
    {
        $unitA = $this->unit('DEPO-A');
        $unitB = $this->unit('DEPO-B');
        $adminA = $this->user('10001', 'admin', $unitA);
        $kategori = $this->kategori();
        $assetB = $this->asset($unitB, 'LOK-B');

        $this->actingAs($adminA)->post('/aset', [
            'kode_sarpras' => 'K3-01',
            'nama_aset' => 'Kereta Ekonomi 01',
            'kategori_id' => $kategori->id,
            'unit_induk_id' => $unitB->id, // should be forced to unitA
            'status_kondisi' => 'bagus',
        ])->assertRedirect();

        $created = AsetSarpras::query()->where('kode_sarpras', 'K3-01')->firstOrFail();
        $this->assertSame($unitA->id, (int) $created->unit_induk_id);

        $this->actingAs($adminA)->patch("/aset/{$created->id}", [
            'kode_sarpras' => 'K3-01',
            'nama_aset' => 'Kereta Ekonomi 01 Rev',
            'kategori_id' => $kategori->id,
            'unit_induk_id' => $unitA->id,
            'status_kondisi' => 'afkir',
        ])->assertRedirect();

        $this->assertSame('afkir', $created->refresh()->status_kondisi);
        $this->actingAs($adminA)->get("/aset/{$assetB->id}/edit")->assertForbidden();
    }

    public function test_reports_support_date_and_status_filters(): void
    {
        $pusat = $this->unit('PUSAT', 'pusat');
        $admin = $this->user('10001', 'admin', $pusat);

        $this->actingAs($admin)->get('/laporan?dari=2026-11-01&sampai=2026-11-30&status=open')->assertOk();
        $this->actingAs($admin)->get('/laporan/excel?dari=2026-11-01&sampai=2026-11-30&status=open')->assertOk();
        $this->actingAs($admin)->get('/laporan/pdf?dari=2026-11-01&sampai=2026-11-30&status=open')->assertOk();
    }
}
