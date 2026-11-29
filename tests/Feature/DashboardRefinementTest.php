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

class DashboardRefinementTest extends TestCase
{
    use RefreshDatabase;

    private function unit(string $kode = 'DEPO-A'): UnitKerja
    {
        return UnitKerja::query()->create([
            'kode_unit' => $kode, 'nama_unit' => 'Unit '.$kode,
            'wilayah_daop' => 'Daop 6 Yogyakarta', 'tipe_unit' => 'depo_sarana',
        ]);
    }

    private function user(string $nipp, string $role, UnitKerja $unit): User
    {
        return User::query()->create([
            'nipp' => $nipp, 'nama_lengkap' => 'Petugas '.$nipp, 'email' => $nipp.'@kai.test',
            'password' => Hash::make('rahasia123'), 'role' => $role,
            'spesialisasi_tka' => $role === 'tka' ? 'Mekanik' : null,
            'unit_kerja_id' => $unit->id, 'is_active' => true,
        ]);
    }

    private function ticket(UnitKerja $unit, string $status, ?User $technician, array $overrides = []): Ticket
    {
        $category = KategoriSarpras::query()->firstOrCreate(
            ['kode_kategori' => 'LOK'],
            ['nama_kategori' => 'Lokomotif', 'kelompok_aset' => 'sarana', 'deskripsi' => 'Lokomotif.'],
        );
        $asset = AsetSarpras::query()->create([
            'kode_sarpras' => 'K1 NG 0 23 '.$this->sequence(),
            'nama_aset' => 'Lokomotif uji', 'kategori_id' => $category->id,
            'unit_induk_id' => $unit->id, 'status_kondisi' => 'bagus', 'qr_token' => (string) Str::uuid(),
        ]);

        return Ticket::query()->create(array_merge([
            'nomor_tiket' => 'TKT-'.Str::uuid()->toString(),
            'aset_id' => $asset->id,
            'pelapor_id' => $this->reporter($unit)->id,
            'teknisi_id' => $technician?->id,
            'sumber_tiket' => 'laporan_temuan',
            'judul_keluhan' => 'Judul '.$status,
            'deskripsi_temuan' => 'Temuan', 'lokasi_temuan' => 'Depo',
            'urgensi' => 'low', 'dampak_operasi' => 'normal', 'status_tiket' => $status,
            'nomor_ka' => '43/44', 'nama_ka' => 'Taksaka', 'nomor_sarana' => $asset->kode_sarpras,
            'created_at' => now()->subHours(2),
        ], $overrides));
    }

    private function reporter(UnitKerja $unit): User
    {
        return User::query()->firstOrCreate(
            ['nipp' => '90001'],
            [
                'nama_lengkap' => 'Pelapor', 'email' => 'reporter@kai.test',
                'password' => Hash::make('x'), 'role' => 'kupt',
                'unit_kerja_id' => $unit->id, 'is_active' => true,
            ],
        );
    }

    private int $sequence = 0;

    private function sequence(): int
    {
        return ++$this->sequence;
    }

    public function test_status_cards_are_links_to_filtered_ticket_lists(): void
    {
        $unit = $this->unit();
        $admin = $this->user('10001', 'admin', $unit);
        $this->ticket($unit, 'open', null);
        $technician = $this->user('20001', 'tka', $unit);
        $this->ticket($unit, 'on_progress', $technician);
        $this->ticket($unit, 'pending', $technician);

        $this->actingAs($admin)->get('/')
            ->assertOk()
            ->assertSee('Open')
            ->assertSee('On Progress')
            ->assertSee('Pending')
            ->assertSee('Closed Hari Ini')
            ->assertSee(route('tickets.index', ['status' => 'open']), false)
            ->assertSee(route('tickets.index', ['status' => 'on_progress']), false)
            ->assertSee(route('tickets.index', ['status' => 'pending']), false)
            ->assertSee(route('tickets.index', ['status' => 'selesai']), false)
            ->assertSee(route('tickets.index', ['status' => 'aktif']), false)
            ->assertSee('Lihat semua');
    }

    public function test_tka_sees_own_tickets_and_unassigned_pool_with_claim(): void
    {
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $own = $this->ticket($unit, 'on_progress', $tka);
        $pool = $this->ticket($unit, 'open', null);

        $this->actingAs($tka)->get('/')->assertOk()
            ->assertSee('Belum ada teknisi')
            ->assertSee($own->nomor_tiket)
            ->assertSee($pool->nomor_tiket);

        $this->get(route('dashboard.active-tickets'))
            ->assertOk()
            ->assertJsonPath('0.id', $pool->id)
            ->assertJsonPath('0.can_claim', true)
            ->assertJsonPath('0.claim_url', route('tickets.claim', $pool));
    }

    public function test_kupt_sees_assign_action_and_unit_scope(): void
    {
        $unit = $this->unit();
        $other = $this->unit('DEPO-B');
        $kupt = $this->user('40001', 'kupt', $unit);
        $ticket = $this->ticket($unit, 'open', null);
        $foreign = $this->ticket($other, 'open', null);
        $this->user('20001', 'tka', $unit);

        $this->actingAs($kupt)->get('/')
            ->assertOk()
            ->assertSee('Tugaskan')
            ->assertDontSee($foreign->nomor_tiket);

        $this->get(route('dashboard.active-tickets'))
            ->assertOk()
            ->assertJsonPath('0.can_assign', true)
            ->assertJsonPath('0.assign_url', route('tickets.assign', $ticket));
    }

    public function test_sla_labels_are_safe_urgent_and_overdue(): void
    {
        $now = now();
        $this->travelTo($now);
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);

        $safe = $this->ticket($unit, 'open', $tka, [
            'created_at' => $now->copy()->subHour(),
            'batas_sla' => $now->copy()->addHours(70),
        ]);
        $urgent = $this->ticket($unit, 'open', $tka, [
            'created_at' => $now->copy()->subHour(),
            'batas_sla' => $now->copy()->addMinutes(90),
        ]);
        $late = $this->ticket($unit, 'on_progress', $tka, [
            'created_at' => $now->copy()->subHours(5),
            'batas_sla' => $now->copy()->subHour(),
        ]);

        $this->assertSame('normal', $safe->slaRemaining()['level']);
        $this->assertSame('mendesak', $urgent->slaRemaining()['level']);
        $this->assertSame(['label' => 'Lewat SLA', 'level' => 'lewat'], $late->slaRemaining());

        $this->actingAs($tka)->get('/')->assertOk()->assertSee('Lewat SLA');
    }
}
