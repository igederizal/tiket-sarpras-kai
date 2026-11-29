<?php

namespace Tests\Feature;

use App\Models\AsetSarpras;
use App\Models\KategoriSarpras;
use App\Models\Ticket;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
        $this->assertDatabaseHas('ticket_logs', [
            'ticket_id' => $ticket->id,
            'status_sebelum' => 'closed',
            'status_sesudah' => 'on_progress',
            'catatan_aktivitas' => 'Dibuka kembali oleh Petugas 40001. Alasan: Masih ada pekerjaan',
        ]);

        $this->actingAs($this->user('30001', 'management', $unit))->post(route('tickets.reopen', $ticket), ['alasan_pembukaan' => 'Coba'])
            ->assertForbidden();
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
            ->assertDontSee(route('tickets.claim', $ticket), false);
    }
}
