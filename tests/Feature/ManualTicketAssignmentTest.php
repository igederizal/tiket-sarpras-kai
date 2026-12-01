<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ManualTicketAssignmentTest extends TestCase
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

    private function manualTicket(User $reporter, string $nomorTiket): Ticket
    {
        return Ticket::query()->create([
            'nomor_tiket' => $nomorTiket,
            'aset_id' => null,
            'pelapor_id' => $reporter->id,
            'teknisi_id' => null,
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

    public function test_kupt_sees_unit_technicians_on_unassigned_manual_ticket(): void
    {
        $unit = $this->unit('DEPO-MANUAL');
        $other = $this->unit('DEPO-LAIN');

        $reporter = $this->user('21001', 'tka', $unit);
        $kupt = $this->user('41001', 'kupt', $unit);
        $teknisi = $this->user('21002', 'tka', $unit);
        $teknisiLuar = $this->user('21003', 'tka', $other);

        $ticket = $this->manualTicket($reporter, 'TKT-20261201-0002');

        $this->actingAs($kupt)->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Tugaskan Teknisi')
            ->assertSee($teknisi->nama_lengkap)
            ->assertDontSee($teknisiLuar->nama_lengkap);
    }
}
