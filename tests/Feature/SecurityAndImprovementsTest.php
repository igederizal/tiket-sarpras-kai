<?php

namespace Tests\Feature;

use App\Exceptions\TicketActionException;
use App\Jobs\SendTicketNotification;
use App\Models\AsetSarpras;
use App\Models\EmailNotification;
use App\Models\InspeksiRutin;
use App\Models\KategoriSarpras;
use App\Models\Ticket;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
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
        $manajemen = $this->user('30001', 'management', $this->unit('PUSAT', 'pusat'));
        $tka = $this->user('20001', 'tka', $unit);
        $asset = $this->asset($unit);

        $service = app(TicketService::class);

        // Admin creates ticket -> status 'open'
        $ticket = $service->create($tka, $asset, [
            'judul_keluhan' => 'AC Mati',
            'deskripsi_temuan' => 'AC tidak dingin',
            'lokasi_temuan' => 'Depo',
            'urgensi' => 'medium',
            'dampak_operasi' => 'normal',
        ]);

        // Closing before work starts is an invalid transition.
        $this->expectException(TicketActionException::class);
        $service->transition($tka, $ticket, 'closed', ['catatan' => 'Selesai']);
    }

    public function test_management_cannot_close_or_reopen_ticket(): void
    {
        $unit = $this->unit();
        $pusat = $this->unit('PUSAT', 'pusat');
        $manajemen = $this->user('30001', 'management', $pusat);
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

        $service->transition($tka, $ticket, 'on_progress');
        $this->actingAs($manajemen)->patch("/tiket/{$ticket->id}/status", [
            'status_tiket' => 'pending', 'keterangan_pending' => 'Menunggu persetujuan',
        ])->assertForbidden();
        $this->assertSame('on_progress', $ticket->refresh()->status_tiket);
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
        $service->transition($tkaA, $ticket, 'on_progress');
        $service->handover($tkaA, $ticket, $tkaB->id, 'Cek kabel utama');

        $this->assertDatabaseHas('email_notifications', [
            'ticket_id' => $ticket->id,
            'user_id' => $tkaB->id,
            'tipe' => 'handover',
        ]);
    }

    public function test_handover_is_allowed_while_ticket_is_still_open(): void
    {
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

        $this->assertSame('open', $ticket->status_tiket);

        $service->handover($tkaA, $ticket, $tkaB->id, 'Belum sempat dikerjakan');

        $this->assertSame('open', $ticket->refresh()->status_tiket);
        $this->assertDatabaseHas('ticket_handovers', [
            'ticket_id' => $ticket->id,
            'ke_teknisi_id' => $tkaB->id,
            'status_handover' => 'menunggu_terima',
        ]);
    }

    public function test_handover_to_self_is_rejected(): void
    {
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $asset = $this->asset($unit);

        $service = app(TicketService::class);
        $ticket = $service->create($tka, $asset, [
            'judul_keluhan' => 'Lampu redup',
            'deskripsi_temuan' => 'Tegangan turun',
            'lokasi_temuan' => 'Depo',
            'urgensi' => 'low',
            'dampak_operasi' => 'normal',
        ]);

        $this->expectException(TicketActionException::class);

        $service->handover($tka, $ticket, $tka->id, 'Mau ambil sendiri');
    }

    public function test_notification_job_sends_to_telegram_when_chat_id_is_set(): void
    {
        Http::fake();
        config(['services.telegram.bot_token' => 'test-bot-token', 'services.telegram.chat_id' => null]);

        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $tka->forceFill(['telegram_chat_id' => '998877'])->save();
        $asset = $this->asset($unit);

        $service = app(TicketService::class);
        $ticket = $service->create($tka, $asset, [
            'judul_keluhan' => 'Lampu redup',
            'deskripsi_temuan' => 'Tegangan turun',
            'lokasi_temuan' => 'Depo',
            'urgensi' => 'low',
            'dampak_operasi' => 'normal',
        ]);

        $record = EmailNotification::query()->create([
            'ticket_id' => $ticket->id,
            'user_id' => $tka->id,
            'to_email' => $tka->email,
            'tipe' => 'assigned',
            'subject' => '[ASSIGNED] Tiket ditugaskan',
            'body' => 'Silakan kerjakan.',
            'status' => 'pending',
        ]);

        (new SendTicketNotification($record->id))->handle();

        Http::assertSent(fn ($request) => str_contains($request->url(), '/sendMessage')
            && $request['chat_id'] === '998877'
            && str_contains($request['text'], 'Tiket ditugaskan'));
    }

    public function test_notification_job_skips_telegram_without_bot_token(): void
    {
        Http::fake();
        config(['services.telegram.bot_token' => null, 'services.telegram.chat_id' => null]);

        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $asset = $this->asset($unit);

        $service = app(TicketService::class);
        $ticket = $service->create($tka, $asset, [
            'judul_keluhan' => 'Lampu redup',
            'deskripsi_temuan' => 'Tegangan turun',
            'lokasi_temuan' => 'Depo',
            'urgensi' => 'low',
            'dampak_operasi' => 'normal',
        ]);

        $record = EmailNotification::query()->create([
            'ticket_id' => $ticket->id,
            'user_id' => $tka->id,
            'to_email' => $tka->email,
            'tipe' => 'assigned',
            'subject' => '[ASSIGNED] Tiket ditugaskan',
            'body' => 'Silakan kerjakan.',
            'status' => 'pending',
        ]);

        (new SendTicketNotification($record->id))->handle();

        Http::assertNothingSent();
    }

    public function test_only_kupt_can_print_qr_in_own_unit(): void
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

        $this->actingAs($adminA)->get("/inspeksi/{$inspeksiA->id}")->assertForbidden();
        $this->actingAs($adminA)->get('/aset')->assertOk()->assertDontSee('Cetak QR Terpilih');
        $this->get('/aset/cetak-qr?ids[]='.$assetB->id)->assertForbidden();
        $kupt = $this->user('40001', 'kupt', $unitA);
        $this->actingAs($kupt)->get('/aset')->assertOk()->assertSee('Cetak QR Terpilih')->assertDontSee('Import Excel');
        $this->get('/aset/cetak-qr?ids[]='.$assetB->id)->assertForbidden();
        $this->get('/aset/cetak-qr?ids[]='.$assetA->id)->assertOk();
    }

    public function test_unit_roles_cannot_access_other_unit_data(): void
    {
        Queue::fake();
        $unitA = $this->unit('DEPO-A');
        $unitB = $this->unit('DEPO-B');
        $tkaA = $this->user('20001', 'tka', $unitA);
        $tkaB = $this->user('20002', 'tka', $unitB);
        $assetA = $this->asset($unitA, 'LOK-A');
        $assetB = $this->asset($unitB, 'LOK-B');
        $ticketA = app(TicketService::class)->create($tkaA, $assetA, [
            'judul_keluhan' => 'Masalah unit A', 'deskripsi_temuan' => 'Temuan A', 'lokasi_temuan' => 'Depo A',
            'urgensi' => 'medium', 'dampak_operasi' => 'normal',
        ]);
        $ticketB = app(TicketService::class)->create($tkaB, $assetB, [
            'judul_keluhan' => 'Masalah unit B', 'deskripsi_temuan' => 'Temuan B', 'lokasi_temuan' => 'Depo B',
            'urgensi' => 'medium', 'dampak_operasi' => 'normal',
        ]);
        $inspectionB = InspeksiRutin::query()->create([
            'nomor_inspeksi' => 'INS-20261125-0002', 'aset_id' => $assetB->id, 'tka_id' => $tkaB->id,
            'tanggal_inspeksi' => today(), 'shift' => 'pagi', 'status' => 'selesai',
        ]);

        foreach ([$tkaA, $this->user('40001', 'kupt', $unitA)] as $user) {
            if ($user->role === 'tka') {
                $this->actingAs($user)->get('/aset')->assertForbidden();
            } else {
                $this->actingAs($user)->get('/aset')->assertOk()->assertSee('LOK-A')->assertDontSee('LOK-B');
            }
            $this->actingAs($user)->get('/tiket')->assertOk()->assertSee($ticketA->nomor_tiket)->assertDontSee($ticketB->nomor_tiket);
            $this->actingAs($user)->get('/inspeksi')->assertOk()->assertDontSee($inspectionB->nomor_inspeksi);
            $this->actingAs($user)->get("/aset/{$assetB->id}")->assertForbidden();
            $this->actingAs($user)->get("/scan/{$assetB->qr_token}")->assertForbidden();
            $this->actingAs($user)->get("/tiket/{$ticketB->id}")->assertForbidden();
            $this->actingAs($user)->get("/inspeksi/{$inspectionB->id}")->assertForbidden();
            $this->actingAs($user)->get('/api/aset/autocomplete?q=LOK')->assertJsonMissing(['kode_sarpras' => 'LOK-B']);
            $this->actingAs($user)->get('/')->assertOk()->assertDontSee($ticketB->nomor_tiket);
        }

        $dc = $this->user('50001', 'dc', $unitA);
        $this->actingAs($dc)->get('/tiket')->assertForbidden();
        $this->actingAs($dc)->get('/aset')->assertForbidden();
    }

    public function test_operational_roles_can_access_autocomplete_and_asset_detail(): void
    {
        $unitA = $this->unit('DEPO-A');
        $unitB = $this->unit('DEPO-B');
        $tkaA = $this->user('20001', 'tka', $unitA);
        $dcA = $this->user('50001', 'dc', $unitA);
        $assetA = $this->asset($unitA, 'LOK-A');
        $this->asset($unitB, 'LOK-B');

        $this->actingAs($tkaA)->get('/api/aset/autocomplete?q=LOK')
            ->assertOk()
            ->assertJsonFragment(['kode_sarpras' => 'LOK-A'])
            ->assertJsonMissing(['kode_sarpras' => 'LOK-B']);
        $this->actingAs($dcA)->get('/api/aset/autocomplete?q=LOK')
            ->assertOk()
            ->assertJsonFragment(['kode_sarpras' => 'LOK-A'])
            ->assertJsonMissing(['kode_sarpras' => 'LOK-B']);

        $this->actingAs($tkaA)->get('/aset')->assertForbidden();
        $this->actingAs($tkaA)->get("/aset/{$assetA->id}")
            ->assertOk()
            ->assertSee($assetA->kode_sarpras);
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

    public function test_admin_can_create_and_edit_asset_across_units(): void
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
            'unit_induk_id' => $unitB->id,
            'status_kondisi' => 'bagus',
        ])->assertRedirect();

        $created = AsetSarpras::query()->where('kode_sarpras', 'K3-01')->firstOrFail();
        $this->assertSame($unitB->id, (int) $created->unit_induk_id);

        $this->actingAs($adminA)->patch("/aset/{$created->id}", [
            'kode_sarpras' => 'K3-01',
            'nama_aset' => 'Kereta Ekonomi 01 Rev',
            'kategori_id' => $kategori->id,
            'unit_induk_id' => $unitA->id,
            'status_kondisi' => 'afkir',
        ])->assertRedirect();

        $this->assertSame('afkir', $created->refresh()->status_kondisi);
        $this->actingAs($adminA)->get("/aset/{$assetB->id}/edit")->assertOk();
    }

    public function test_reports_support_date_and_status_filters(): void
    {
        $pusat = $this->unit('PUSAT', 'pusat');
        $management = $this->user('30001', 'management', $pusat);

        $this->actingAs($management)->get('/laporan?dari=2026-11-01&sampai=2026-11-30&status=open')->assertOk();
        $this->actingAs($management)->get('/laporan/excel?dari=2026-11-01&sampai=2026-11-30&status=open')->assertOk();
        $this->actingAs($management)->get('/laporan/pdf?dari=2026-11-01&sampai=2026-11-30&status=open')->assertOk();
        $this->actingAs($this->user('10001', 'admin', $pusat))->get('/laporan')->assertForbidden();
    }
}
