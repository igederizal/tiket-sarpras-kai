<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ManualTicketDashboardTest extends TestCase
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

    public function test_tka_dashboard_pool_includes_unassigned_manual_ticket_of_same_unit(): void
    {
        $unit = $this->unit('DEPO-MANUAL');
        $other = $this->unit('DEPO-LAIN');

        $reporter = $this->user('41001', 'kupt', $unit);
        $foreignReporter = $this->user('41002', 'kupt', $other);
        $tka = $this->user('21001', 'tka', $unit);

        $pool = $this->manualTicket($reporter, 'TKT-20261201-0003');
        $this->manualTicket($foreignReporter, 'TKT-20261201-0004');

        $this->actingAs($tka)->get(route('dashboard.active-tickets'))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $pool->id)
            ->assertJsonPath('0.can_claim', true);
    }
}
