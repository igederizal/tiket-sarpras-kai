<?php

namespace Tests\Feature;

use App\Exceptions\TicketActionException;
use App\Models\AsetSarpras;
use App\Models\KategoriSarpras;
use App\Models\Ticket;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\DailyNumberService;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class TicketAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private function unit(string $kode = 'DEPO-A'): UnitKerja
    {
        return UnitKerja::query()->create([
            'kode_unit' => $kode, 'nama_unit' => 'Unit '.$kode,
            'wilayah_daop' => 'Daop 1 Jakarta', 'tipe_unit' => 'depo_sarana',
        ]);
    }

    private function user(string $nipp, string $role, UnitKerja $unit, bool $active = true): User
    {
        return User::query()->create([
            'nipp' => $nipp, 'nama_lengkap' => 'Petugas '.$nipp, 'email' => $nipp.'@kai.test',
            'password' => Hash::make('rahasia123'), 'role' => $role,
            'spesialisasi_tka' => $role === 'tka' ? 'Mekanik' : null,
            'unit_kerja_id' => $unit->id, 'is_active' => $active,
        ]);
    }

    private function asset(UnitKerja $unit): AsetSarpras
    {
        $category = KategoriSarpras::query()->firstOrCreate(
            ['kode_kategori' => 'LOK'],
            ['nama_kategori' => 'Lokomotif', 'kelompok_aset' => 'sarana', 'deskripsi' => 'Lokomotif.'],
        );

        return AsetSarpras::query()->create([
            'kode_sarpras' => 'K1 NG 0 23 25', 'nama_aset' => 'Lokomotif uji',
            'kategori_id' => $category->id, 'unit_induk_id' => $unit->id,
            'status_kondisi' => 'bagus', 'qr_token' => (string) Str::uuid(),
        ]);
    }

    private function openTicket(UnitKerja $unit, ?User $technician = null): Ticket
    {
        return Ticket::query()->create([
            'nomor_tiket' => 'TKT-'.Str::uuid()->toString(),
            'aset_id' => $this->asset($unit)->id,
            'pelapor_id' => $this->user('90001', 'kupt', $unit)->id,
            'teknisi_id' => $technician?->id,
            'sumber_tiket' => 'laporan_temuan',
            'judul_keluhan' => 'Uji penugasan', 'deskripsi_temuan' => 'Temuan', 'lokasi_temuan' => 'Depo',
            'urgensi' => 'low', 'dampak_operasi' => 'normal', 'status_tiket' => 'open',
        ]);
    }

    public function test_tka_can_claim_unassigned_open_ticket(): void
    {
        $unit = $this->unit();
        $technician = $this->user('20001', 'tka', $unit);
        $ticket = $this->openTicket($unit);

        $this->actingAs($technician)->post(route('tickets.claim', $ticket))
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame($technician->id, $ticket->refresh()->teknisi_id);
        $this->assertNotNull($ticket->waktu_assigned);
        $this->assertDatabaseHas('ticket_logs', [
            'ticket_id' => $ticket->id,
            'user_id' => $technician->id,
            'catatan_aktivitas' => 'Tiket diambil sendiri oleh Petugas 20001.',
        ]);
        $this->assertDatabaseHas('email_notifications', ['ticket_id' => $ticket->id, 'user_id' => $technician->id, 'tipe' => 'assigned']);
    }

    public function test_kupt_takes_over_before_closing(): void
    {
        Storage::fake('public');
        $unit = $this->unit();
        $owner = $this->user('20001', 'tka', $unit);
        $kupt = $this->user('40001', 'kupt', $unit);
        $ticket = $this->openTicket($unit, $owner);
        $closing = ['status_tiket' => 'closed', 'catatan' => 'Diperbaiki', 'foto_akhir' => UploadedFile::fake()->image('akhir.jpg')];
        $this->actingAs($kupt)->patch(route('tickets.status', $ticket), $closing)->assertForbidden();
        $this->post(route('tickets.takeover', $ticket))->assertSessionHasNoErrors();
        $this->assertSame($kupt->id, $ticket->refresh()->teknisi_id);
        $closing['foto_akhir'] = UploadedFile::fake()->image('akhir.jpg');
        $this->patch(route('tickets.status', $ticket), $closing)->assertSessionHasNoErrors();
        $this->assertSame('closed', $ticket->refresh()->status_tiket);
    }

    public function test_claiming_taken_ticket_fails(): void
    {
        $unit = $this->unit();
        $owner = $this->user('20001', 'tka', $unit);
        $other = $this->user('20002', 'tka', $unit);
        $ticket = $this->openTicket($unit, $owner);

        $this->actingAs($other)->post(route('tickets.claim', $ticket))->assertSessionHasErrors('tiket');
        $this->assertSame($owner->id, $ticket->refresh()->teknisi_id);
    }

    public function test_cross_unit_tka_cannot_claim(): void
    {
        $unitA = $this->unit('DEPO-A');
        $unitB = $this->unit('DEPO-B');
        $ticket = $this->openTicket($unitA);
        $outsider = $this->user('20009', 'tka', $unitB);

        $this->actingAs($outsider)->post(route('tickets.claim', $ticket))->assertForbidden();
        $this->assertNull($ticket->refresh()->teknisi_id);
    }

    public function test_kupt_can_assign_and_reassign_open_ticket(): void
    {
        $unit = $this->unit();
        $kupt = $this->user('40001', 'kupt', $unit);
        $first = $this->user('20001', 'tka', $unit);
        $replacement = $this->user('20002', 'tka', $unit);
        $ticket = $this->openTicket($unit, $first);

        $this->actingAs($kupt)->post(route('tickets.assign', $ticket), ['teknisi_id' => $replacement->id])
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame($replacement->id, $ticket->refresh()->teknisi_id);
        $this->assertDatabaseHas('ticket_logs', [
            'ticket_id' => $ticket->id,
            'user_id' => $kupt->id,
            'catatan_aktivitas' => 'Tiket ditugaskan oleh Petugas 40001 kepada Petugas 20002.',
        ]);
        $this->assertDatabaseHas('email_notifications', ['ticket_id' => $ticket->id, 'user_id' => $replacement->id, 'tipe' => 'assigned']);
    }

    public function test_kupt_cannot_assign_on_progress_ticket_and_other_roles_are_denied(): void
    {
        $unit = $this->unit();
        $kupt = $this->user('40001', 'kupt', $unit);
        $technician = $this->user('20001', 'tka', $unit);
        $ticket = $this->openTicket($unit, $technician);
        $ticket->update(['status_tiket' => 'on_progress', 'waktu_mulai_kerja' => now()]);

        $this->actingAs($kupt)->post(route('tickets.assign', $ticket), ['teknisi_id' => $technician->id])
            ->assertSessionHasErrors('tiket');
        $this->actingAs($this->user('30001', 'management', $unit))->post(route('tickets.assign', $ticket), ['teknisi_id' => $technician->id])
            ->assertForbidden();
        $this->actingAs($technician)->post(route('tickets.assign', $ticket), ['teknisi_id' => $technician->id])
            ->assertForbidden();
    }

    public function test_kupt_can_reopen_closed_ticket_with_reason(): void
    {
        $unit = $this->unit();
        $kupt = $this->user('40001', 'kupt', $unit);
        $technician = $this->user('20001', 'tka', $unit);
        $ticket = $this->openTicket($unit, $technician);
        $ticket->update(['status_tiket' => 'closed', 'waktu_closed' => now()]);

        $this->actingAs($kupt)->post(route('tickets.reopen', $ticket), [])
            ->assertSessionHasErrors('alasan_pembukaan');
        $this->actingAs($kupt)->post(route('tickets.reopen', $ticket), ['alasan_pembukaan' => 'Masih ada pekerjaan'])
            ->assertSessionHasNoErrors()->assertRedirect();

        $ticket->refresh();
        $this->assertSame('on_progress', $ticket->status_tiket);
        $this->assertNull($ticket->waktu_closed);
        $this->assertSame('dalam_perbaikan', $ticket->aset->refresh()->status_kondisi);
        $this->assertDatabaseHas('ticket_logs', [
            'ticket_id' => $ticket->id,
            'status_sebelum' => 'closed',
            'status_sesudah' => 'on_progress',
            'catatan_aktivitas' => 'Dibuka kembali oleh Petugas 40001. Alasan: Masih ada pekerjaan',
        ]);

        $this->actingAs($this->user('30001', 'management', $unit))->post(route('tickets.reopen', $ticket), ['alasan_pembukaan' => 'Coba'])
            ->assertForbidden();
    }

    public function test_reopening_ticket_preserves_asset_marked_afkir(): void
    {
        $unit = $this->unit();
        $kupt = $this->user('40001', 'kupt', $unit);
        $ticket = $this->openTicket($unit);
        $ticket->update(['status_tiket' => 'closed', 'waktu_closed' => now()]);
        $ticket->aset->update(['status_kondisi' => 'afkir']);

        $this->actingAs($kupt)->post(route('tickets.reopen', $ticket), ['alasan_pembukaan' => 'Masih ada pekerjaan'])
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('on_progress', $ticket->refresh()->status_tiket);
        $this->assertSame('afkir', $ticket->aset->refresh()->status_kondisi);
    }

    public function test_actions_are_only_visible_to_eligible_roles(): void
    {
        $unit = $this->unit();
        $technician = $this->user('20001', 'tka', $unit);
        $kupt = $this->user('40001', 'kupt', $unit);
        $ticket = $this->openTicket($unit);

        $this->actingAs($technician)->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee(route('tickets.claim', $ticket), false)
            ->assertDontSee(route('tickets.assign', $ticket), false);

        $this->actingAs($kupt)->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee(route('tickets.assign', $ticket), false)
            ->assertDontSee('action="'.route('tickets.claim', $ticket).'"', false)
            ->assertSee(route('tickets.takeover', $ticket), false);
    }

    public function test_reassigning_a_ticket_cancels_pending_handover(): void
    {
        $unit = $this->unit();
        $kupt = $this->user('40001', 'kupt', $unit);
        $owner = $this->user('20001', 'tka', $unit);
        $target = $this->user('20002', 'tka', $unit);
        $replacement = $this->user('20003', 'tka', $unit);
        $ticket = $this->openTicket($unit, $owner);
        $handover = $ticket->handovers()->create([
            'dari_teknisi_id' => $owner->id, 'ke_teknisi_id' => $target->id,
            'progres_terakhir' => 'Pemeriksaan', 'status_handover' => 'menunggu_terima', 'waktu_handover' => now(),
        ]);

        $this->actingAs($kupt)->post(route('tickets.assign', $ticket), ['teknisi_id' => $replacement->id])
            ->assertSessionHasNoErrors();

        $this->assertSame('dibatalkan', $handover->refresh()->status_handover);
        $this->assertSame($replacement->id, $ticket->refresh()->teknisi_id);
        $this->actingAs($target)->post(route('tickets.handover.accept', $ticket))->assertForbidden();
    }

    public function test_stale_handover_cannot_change_ticket_owner(): void
    {
        $unit = $this->unit();
        $owner = $this->user('20001', 'tka', $unit);
        $target = $this->user('20002', 'tka', $unit);
        $replacement = $this->user('20003', 'tka', $unit);
        $ticket = $this->openTicket($unit, $owner);
        $handover = $ticket->handovers()->create([
            'dari_teknisi_id' => $owner->id, 'ke_teknisi_id' => $target->id,
            'progres_terakhir' => 'Pemeriksaan', 'status_handover' => 'menunggu_terima', 'waktu_handover' => now(),
        ]);
        $ticket->update(['teknisi_id' => $replacement->id]);

        $this->actingAs($target)->post(route('tickets.handover.accept', $ticket))->assertSessionHasErrors('tiket');

        $this->assertSame($replacement->id, $ticket->refresh()->teknisi_id);
        $this->assertSame('menunggu_terima', $handover->refresh()->status_handover);
    }

    public function test_closed_ticket_cancels_pending_handover(): void
    {
        Storage::fake('public');
        $unit = $this->unit();
        $owner = $this->user('20001', 'tka', $unit);
        $target = $this->user('20002', 'tka', $unit);
        $ticket = $this->openTicket($unit, $owner);
        $handover = $ticket->handovers()->create([
            'dari_teknisi_id' => $owner->id, 'ke_teknisi_id' => $target->id,
            'progres_terakhir' => 'Pemeriksaan', 'status_handover' => 'menunggu_terima', 'waktu_handover' => now(),
        ]);

        $this->actingAs($owner)->patch(route('tickets.status', $ticket), [
            'status_tiket' => 'closed', 'catatan' => 'Selesai',
            'foto_akhir' => UploadedFile::fake()->image('akhir.jpg'),
        ])->assertSessionHasNoErrors();

        $this->assertSame('dibatalkan', $handover->refresh()->status_handover);
        $this->assertSame('closed', $ticket->refresh()->status_tiket);
        $this->actingAs($target)->post(route('tickets.handover.accept', $ticket))->assertForbidden();
    }

    public function test_stale_status_update_cannot_overwrite_newer_ticket_status_or_owner(): void
    {
        $unit = $this->unit();
        $owner = $this->user('20001', 'tka', $unit);
        $replacement = $this->user('20002', 'tka', $unit);
        $ticket = $this->openTicket($unit, $owner);
        $stale = Ticket::query()->findOrFail($ticket->id);
        $ticket->update(['status_tiket' => 'pending', 'teknisi_id' => $replacement->id, 'keterangan_pending' => 'Menunggu suku cadang']);

        try {
            app(TicketService::class)->transition($owner, $stale, 'on_progress');
            $this->fail('Perubahan dengan data tiket lama seharusnya ditolak.');
        } catch (TicketActionException $exception) {
            $this->assertStringContainsString('Tiket sudah berubah', $exception->getMessage());
        }

        $this->assertSame('pending', $ticket->refresh()->status_tiket);
        $this->assertSame($replacement->id, $ticket->teknisi_id);
        $this->assertSame('Menunggu suku cadang', $ticket->keterangan_pending);
        $this->assertDatabaseMissing('ticket_logs', ['ticket_id' => $ticket->id]);
    }

    public function test_daily_numbers_continue_existing_numbers_and_reset_per_day_and_type(): void
    {
        $this->travelTo(Carbon::parse('2026-11-29 10:00:00'));
        $unit = $this->unit();
        $ticket = $this->openTicket($unit);
        $ticket->update(['nomor_tiket' => 'TKT-20261129-10000']);
        $numbers = app(DailyNumberService::class);

        $this->assertSame('TKT-20261129-10001', $numbers->next('TKT'));
        $this->assertSame('TKT-20261129-10002', $numbers->next('TKT'));
        $this->assertSame('INS-20261129-0001', $numbers->next('INS'));
        $this->travelTo(Carbon::parse('2026-11-30 10:00:00'));
        $this->assertSame('TKT-20261130-0001', $numbers->next('TKT'));
    }
}
