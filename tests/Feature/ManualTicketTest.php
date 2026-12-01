<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ManualTicketTest extends TestCase
{
    use RefreshDatabase;

    private function unit(string $kode): UnitKerja
    {
        return UnitKerja::query()->create([
            'kode_unit' => $kode,
            'nama_unit' => 'Depo '.$kode,
            'wilayah_daop' => 'Daop 6 Yogyakarta',
            'tipe_unit' => 'depo_sarana',
        ]);
    }

    private function user(string $nipp, string $role, UnitKerja $unit): User
    {
        return User::query()->create([
            'nipp' => $nipp,
            'nama_lengkap' => 'Petugas '.$nipp,
            'email' => $nipp.'@kai.test',
            'password' => Hash::make('rahasia123'),
            'role' => $role,
            'spesialisasi_tka' => $role === 'tka' ? 'Mekanik' : null,
            'unit_kerja_id' => $unit->id,
            'is_active' => true,
        ]);
    }

    private function manualTicket(User $reporter): Ticket
    {
        return Ticket::query()->create([
            'nomor_tiket' => 'TKT-20261201-0001',
            'aset_id' => null,
            'pelapor_id' => $reporter->id,
            'teknisi_id' => $reporter->id,
            'sumber_tiket' => 'laporan_temuan',
            'judul_keluhan' => 'Kebocoran tabung rem',
            'deskripsi_temuan' => 'Rem blong saat pengereman',
            'lokasi_temuan' => 'Bogie kereta 3',
            'nomor_sarana' => 'SD-12345',
            'urgensi' => 'medium',
            'dampak_operasi' => 'pembatasan_kecepatan',
            'status_tiket' => 'open',
        ]);
    }

    public function test_manual_ticket_without_asset_is_visible_to_reporter_and_unit_peers(): void
    {
        $unit = $this->unit('DEPO-MANUAL');
        $other = $this->unit('DEPO-LAIN');
        $tka = $this->user('21001', 'tka', $unit);
        $kupt = $this->user('41001', 'kupt', $unit);
        $outsider = $this->user('21002', 'tka', $other);

        $ticket = $this->manualTicket($tka);

        $this->actingAs($tka)->get(route('tickets.show', $ticket))->assertOk();
        $this->actingAs($kupt)->get(route('tickets.show', $ticket))->assertOk();
        $this->actingAs($outsider)->get(route('tickets.show', $ticket))->assertForbidden();
    }

    public function test_manual_ticket_can_start_work_without_asset(): void
    {
        $unit = $this->unit('DEPO-MANUAL');
        $tka = $this->user('21003', 'tka', $unit);
        $ticket = $this->manualTicket($tka);

        $this->actingAs($tka)
            ->patch(route('tickets.status', $ticket), ['status_tiket' => 'on_progress'])
            ->assertSessionHasNoErrors();

        $this->assertSame('on_progress', $ticket->fresh()->status_tiket);
    }
}
