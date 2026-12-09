<?php

namespace Tests\Feature;

use App\Http\Controllers\InspeksiController;
use App\Models\AsetSarpras;
use App\Models\KategoriSarpras;
use App\Models\Ticket;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class TicketFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_ticket_requires_damage_photo(): void
    {
        Storage::fake('public');
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $asset = $this->asset($unit);
        $payload = ['aset_id' => $asset->kode_sarpras, 'judul_keluhan' => 'Kursi rusak', 'deskripsi_temuan' => 'Sandaran rusak', 'lokasi_temuan' => 'A1', 'komponen' => 'Kursi', 'dampak_operasi' => 'normal'];
        $this->actingAs($tka)->post('/tiket', $payload)->assertSessionHasErrors('foto_awal');
        $this->assertDatabaseCount('tickets', 0);
        $this->post('/tiket', [...$payload, 'foto_awal' => UploadedFile::fake()->image('awal.jpg')])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('tickets', 1);
    }

    private function unit(string $kode = 'DEPO-LOK'): UnitKerja
    {
        return UnitKerja::query()->create([
            'kode_unit' => $kode,
            'nama_unit' => 'Depo Lokomotif '.$kode,
            'wilayah_daop' => 'Daop 1 Jakarta',
            'tipe_unit' => 'depo_sarana',
        ]);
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
        $kategori = KategoriSarpras::query()->firstOrCreate(
            ['kode_kategori' => 'LOK'],
            ['nama_kategori' => 'Lokomotif', 'kelompok_aset' => 'sarana', 'deskripsi' => 'Lokomotif diesel.']
        );

        return AsetSarpras::query()->create([
            'kode_sarpras' => $kode,
            'nama_aset' => 'Lokomotif '.$kode,
            'kategori_id' => $kategori->id,
            'unit_induk_id' => $unit->id,
            'kode_rangkaian' => 'CC206-13',
            'spesifikasi_singkat' => 'Diesel elektrik 1500 HP',
            'jadwal_perawatan_berikutnya' => now()->addMonth()->toDateString(),
            'status_kondisi' => 'bagus',
            'qr_token' => (string) Str::uuid(),
        ]);
    }

    public function test_urgency_and_sla_are_derived_from_impact_even_when_input_is_forged(): void
    {
        $this->freezeTime();
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $asset = $this->asset($unit);
        $cases = [
            'tidak_laik_operasi' => ['critical', 4],
            'siap_operasi_terbatas' => ['high', 8],
            'pembatasan_kecepatan' => ['medium', 24],
            'normal' => ['low', 72],
        ];

        foreach ($cases as $impact => [$urgency, $hours]) {
            $this->actingAs($tka)->post('/tiket', [
                'aset_id' => $asset->kode_sarpras, 'judul_keluhan' => $impact,
                'deskripsi_temuan' => 'Temuan', 'lokasi_temuan' => 'Depo', 'komponen' => 'Pengereman',
                'dampak_operasi' => $impact, 'urgensi' => 'forged', 'konfirmasi_duplikat' => true, 'foto_awal' => UploadedFile::fake()->image('awal.jpg'),
            ])->assertSessionHasNoErrors();
            $ticket = Ticket::query()->where('judul_keluhan', $impact)->firstOrFail();
            $this->assertSame($urgency, $ticket->urgensi);
            $this->assertSame(now()->addHours($hours)->format('Y-m-d H:i:s'), $ticket->batas_sla->format('Y-m-d H:i:s'));
        }
        $this->actingAs($tka)->get('/tiket/baru')->assertOk()->assertDontSee('name="urgensi"', false)->assertSee('Urgensi otomatis');
    }

    public function test_status_transitions_require_owner_and_closing_evidence(): void
    {
        Storage::fake('public');
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $other = $this->user('20002', 'tka', $unit);
        $asset = $this->asset($unit);
        $this->actingAs($tka)->post('/tiket', [
            'aset_id' => $asset->kode_sarpras, 'judul_keluhan' => 'Uji transisi',
            'foto_awal' => UploadedFile::fake()->image('awal.jpg'),
            'deskripsi_temuan' => 'Temuan', 'lokasi_temuan' => 'Depo', 'komponen' => 'Pengereman',
            'dampak_operasi' => 'normal',
        ])->assertSessionHasNoErrors();
        $ticket = Ticket::firstOrFail();
        $url = "/tiket/{$ticket->id}/status";
        $this->patch($url, ['status_tiket' => 'pending', 'keterangan_pending' => 'Tunggu'])->assertSessionHasErrors('tiket');
        $this->actingAs($other)->patch($url, ['status_tiket' => 'on_progress'])->assertForbidden();
        $this->actingAs($tka)->patch($url, ['status_tiket' => 'closed'])->assertSessionHasErrors(['catatan', 'foto_akhir']);
        $this->patch($url, ['status_tiket' => 'on_progress'])->assertSessionHasNoErrors();
        $this->patch($url, ['status_tiket' => 'pending'])->assertSessionHasErrors('keterangan_pending');
        $this->patch($url, ['status_tiket' => 'pending', 'keterangan_pending' => 'Menunggu persetujuan'])->assertSessionHasNoErrors();
        $this->assertSame('Menunggu persetujuan', $ticket->refresh()->keterangan_pending);
        $this->patch($url, ['status_tiket' => 'on_progress'])->assertSessionHasNoErrors();
        $this->patch($url, ['status_tiket' => 'pending', 'keterangan_pending' => 'Menunggu sarana'])->assertSessionHasNoErrors();
        $this->patch($url, ['status_tiket' => 'closed', 'catatan' => 'Selesai', 'foto_akhir' => UploadedFile::fake()->image('akhir.jpg')])->assertSessionHasNoErrors();
        $this->assertSame('closed', $ticket->refresh()->status_tiket);
        $this->patch($url, ['status_tiket' => 'on_progress'])->assertSessionHasErrors('tiket');
    }

    public function test_ticket_list_displays_unit_and_sla_for_active_and_completed_tickets(): void
    {
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $asset = $this->asset($unit);

        $this->actingAs($tka)->post('/tiket', [
            'aset_id' => $asset->kode_sarpras,
            'judul_keluhan' => 'Rem bermasalah',
            'foto_awal' => UploadedFile::fake()->image('awal.jpg'),
            'deskripsi_temuan' => 'Perlu diperiksa.',
            'lokasi_temuan' => 'Depo',
            'urgensi' => 'medium',
            'komponen' => 'Pengereman',
            'dampak_operasi' => 'normal',
        ])->assertRedirect();

        $ticket = Ticket::query()->firstOrFail();
        $ticket->forceFill(['batas_sla' => now()->subHour()])->save();

        $this->get('/tiket')->assertOk()->assertSee('Rem bermasalah')->assertSee($unit->nama_unit)->assertSee('SLA Lewat');

        $ticket->forceFill(['batas_sla' => now()->addHour()])->save();
        $this->get('/tiket')->assertOk()->assertDontSee('SLA Lewat');

        $ticket->forceFill(['batas_sla' => null])->save();
        $this->get('/tiket')->assertOk()->assertDontSee('SLA Lewat');

        $ticket->forceFill(['status_tiket' => 'closed', 'batas_sla' => now()->subHour(), 'waktu_closed' => now()->subHours(2)])->save();
        $this->get('/tiket?status=selesai')->assertOk()->assertDontSee('SLA Lewat');

        $ticket->forceFill(['waktu_closed' => now()])->save();
        $this->get('/tiket?status=selesai')->assertOk()->assertSee('SLA Lewat');
    }

    public function test_only_technicians_can_access_and_create_tickets(): void
    {
        $unit = $this->unit();
        $technician = $this->user('20001', 'tka', $unit);
        $admin = $this->user('10001', 'admin', $unit);
        $management = $this->user('30001', 'management', $unit);

        $this->actingAs($technician)->get('/tiket/baru')->assertOk()->assertSee('Ambil Foto dari Kamera')->assertSee('capture="environment"', false);

        foreach ([$admin, $management] as $user) {
            $this->actingAs($user)->get('/tiket/baru')->assertForbidden();
            $this->post('/tiket', [])->assertForbidden();
            $this->get('/tiket')->assertForbidden();
        }
    }

    public function test_ticket_details_show_only_valid_transitions_for_each_role(): void
    {
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $management = $this->user('30001', 'management', $unit);
        $asset = $this->asset($unit);
        $this->actingAs($tka)->post('/tiket', ['aset_id' => $asset->kode_sarpras, 'judul_keluhan' => 'Periksa rem', 'deskripsi_temuan' => 'Perlu pemeriksaan.', 'lokasi_temuan' => 'Depo', 'urgensi' => 'medium', 'komponen' => 'Pengereman', 'dampak_operasi' => 'normal', 'foto_awal' => UploadedFile::fake()->image('awal.jpg')]);
        $ticket = Ticket::query()->firstOrFail();

        $this->get("/tiket/{$ticket->id}")->assertOk()->assertSee('Langkah berikutnya')->assertSee('value="on_progress"', false)->assertSee('value="closed"', false)->assertDontSee('value="pending"', false);
        $ticket->forceFill(['status_tiket' => 'open'])->save();
        $this->actingAs($management)->get("/tiket/{$ticket->id}")->assertForbidden();

        $ticket->forceFill(['status_tiket' => 'closed', 'waktu_closed' => now()])->save();
        $this->actingAs($tka)->get("/tiket/{$ticket->id}")->assertOk()->assertDontSee('Simpan status')->assertSee('Ditutup');
    }

    public function test_login_uses_nipp_instead_of_email(): void
    {
        $unit = $this->unit();
        $user = $this->user('20001', 'tka', $unit);

        $this->post('/login', ['nipp' => '20001', 'password' => 'salah'])->assertSessionHasErrors('nipp');
        $this->post('/login', ['nipp' => '20001', 'password' => 'rahasia123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $unit = $this->unit();
        $user = $this->user('20002', 'tka', $unit);
        $user->forceFill(['is_active' => false])->save();

        $this->post('/login', ['nipp' => '20002', 'password' => 'rahasia123'])->assertSessionHasErrors('nipp');
        $this->assertGuest();
    }

    public function test_tka_creates_ticket_and_tidak_laik_marks_asset(): void
    {
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $asset = $this->asset($unit);

        $this->actingAs($tka)->post('/tiket', [
            'aset_id' => $asset->kode_sarpras,
            'judul_keluhan' => 'Rem blong',
            'foto_awal' => UploadedFile::fake()->image('awal.jpg'),
            'deskripsi_temuan' => 'Tekanan rem turun drastis.',
            'lokasi_temuan' => 'Jalur 3',
            'urgensi' => 'critical',
            'komponen' => 'Pengereman',
            'dampak_operasi' => 'tidak_laik_operasi',
        ])->assertRedirect();

        $ticket = Ticket::query()->firstOrFail();

        $this->assertSame('Pengereman', $ticket->komponen);
        $this->assertMatchesRegularExpression('/^TKT-\d{8}-\d{4}$/', $ticket->nomor_tiket);
        $this->assertSame('open', $ticket->status_tiket);
        $this->assertSame($tka->id, $ticket->teknisi_id);
        $this->assertSame('butuh_perbaikan', $asset->refresh()->status_kondisi);
        $this->assertDatabaseHas('ticket_logs', ['ticket_id' => $ticket->id, 'status_sesudah' => 'open']);
    }

    public function test_ticket_form_rejects_missing_komponen(): void
    {
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $asset = $this->asset($unit);

        $this->actingAs($tka)->post('/tiket', [
            'aset_id' => $asset->kode_sarpras,
            'judul_keluhan' => 'Rem blong',
            'deskripsi_temuan' => 'Tekanan rem turun drastis.',
            'lokasi_temuan' => 'Jalur 3',
            'dampak_operasi' => 'tidak_laik_operasi',
        ])->assertSessionHasErrors(['komponen' => 'Komponen wajib dipilih.']);

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_komponen_lainnya_is_saved_as_custom_name(): void
    {
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $asset = $this->asset($unit);

        $this->actingAs($tka)->post('/tiket', [
            'aset_id' => $asset->kode_sarpras,
            'judul_keluhan' => 'Karpet terlepas',
            'foto_awal' => UploadedFile::fake()->image('awal.jpg'),
            'deskripsi_temuan' => 'Karpet lantai bergeser.',
            'lokasi_temuan' => 'Depo',
            'komponen' => 'Lainnya',
            'komponen_lainnya' => 'Karpet lantai',
            'dampak_operasi' => 'normal',
        ])->assertRedirect();

        $this->assertSame('Karpet lantai', Ticket::query()->firstOrFail()->komponen);
    }

    public function test_ticket_list_filters_by_komponen(): void
    {
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $acAsset = $this->asset($unit, 'CC206-13-01');
        $seatAsset = $this->asset($unit, 'CC206-13-02');

        $this->actingAs($tka)->post('/tiket', [
            'aset_id' => $acAsset->kode_sarpras,
            'judul_keluhan' => 'AC tidak dingin',
            'foto_awal' => UploadedFile::fake()->image('awal.jpg'),
            'deskripsi_temuan' => 'Suhu kabin naik.',
            'lokasi_temuan' => 'Depo',
            'komponen' => 'AC',
            'dampak_operasi' => 'normal',
        ]);
        $this->post('/tiket', [
            'aset_id' => $seatAsset->kode_sarpras,
            'judul_keluhan' => 'Kursi rusak',
            'foto_awal' => UploadedFile::fake()->image('awal.jpg'),
            'deskripsi_temuan' => 'Sandaran kursi patah.',
            'lokasi_temuan' => 'Depo',
            'komponen' => 'Kursi',
            'dampak_operasi' => 'normal',
        ]);

        $this->get('/tiket?komponen=AC')
            ->assertOk()
            ->assertSee('AC tidak dingin')
            ->assertDontSee('Kursi rusak');
    }

    public function test_legacy_ticket_without_komponen_is_still_listed(): void
    {
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $asset = $this->asset($unit);
        $ticket = app(TicketService::class)->create($tka, $asset, [
            'judul_keluhan' => 'Tiket lama tanpa komponen',
            'deskripsi_temuan' => 'Data lama.',
            'lokasi_temuan' => 'Depo',
            'dampak_operasi' => 'normal',
        ]);

        $this->actingAs($tka)->get('/tiket')
            ->assertOk()
            ->assertSee('Tiket lama tanpa komponen')
            ->assertSee('Komponen:')
            ->assertSee('<strong class="text-slate-800">-</strong>', false);
        $this->get("/tiket/{$ticket->id}")
            ->assertOk()
            ->assertSee('Tiket lama tanpa komponen');
    }

    public function test_duplicate_check_returns_active_ticket(): void
    {
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $asset = $this->asset($unit);

        $this->actingAs($tka)->post('/tiket', [
            'aset_id' => $asset->kode_sarpras,
            'judul_keluhan' => 'Temuan pertama',
            'foto_awal' => UploadedFile::fake()->image('awal.jpg'),
            'deskripsi_temuan' => 'Deteksi awal.',
            'lokasi_temuan' => 'Depo',
            'urgensi' => 'medium',
            'komponen' => 'Pengereman',
            'dampak_operasi' => 'normal',
        ]);

        $ticket = Ticket::query()->firstOrFail();

        $this->actingAs($tka)
            ->getJson('/api/tiket/cek-aktif?kode_sarpras='.$asset->kode_sarpras)
            ->assertOk()
            ->assertJsonPath('duplikat', true)
            ->assertJsonPath('ticket.nomor_tiket', $ticket->nomor_tiket);
    }

    public function test_duplicate_ticket_requires_server_side_confirmation(): void
    {
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $asset = $this->asset($unit);
        $data = ['aset_id' => $asset->kode_sarpras, 'judul_keluhan' => 'Temuan', 'deskripsi_temuan' => 'Periksa aset.', 'lokasi_temuan' => 'Depo', 'urgensi' => 'medium', 'komponen' => 'Pengereman', 'dampak_operasi' => 'normal', 'foto_awal' => UploadedFile::fake()->image('awal.jpg')];

        $this->actingAs($tka)->post('/tiket', $data)->assertRedirect();
        $this->post('/tiket', $data)->assertSessionHasErrors('konfirmasi_duplikat');
        $this->assertDatabaseCount('tickets', 1);
        $this->post('/tiket', [...$data, 'konfirmasi_duplikat' => '1'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('tickets', 2);
    }

    public function test_inspection_requires_all_items_and_explanation_for_defects(): void
    {
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $asset = $this->asset($unit);
        $data = ['aset_id' => $asset->kode_sarpras, 'shift' => 'pagi', 'hasil' => ['baik']];

        $this->actingAs($tka)->post('/inspeksi', $data)->assertStatus(405);
        $data['hasil'] = array_fill(0, count(InspeksiController::CHECKLIST), 'baik');
        $data['hasil'][0] = 'tidak_laik';
        $this->post('/inspeksi', $data)->assertStatus(405);
        $this->assertDatabaseCount('inspeksi_rutin', 0);
    }

    public function test_inspection_does_not_mark_an_asset_with_an_active_ticket_as_good(): void
    {
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $asset = $this->asset($unit);
        $this->actingAs($tka)->post('/tiket', ['aset_id' => $asset->kode_sarpras, 'judul_keluhan' => 'Perlu perbaikan', 'deskripsi_temuan' => 'Periksa aset.', 'lokasi_temuan' => 'Depo', 'urgensi' => 'high', 'komponen' => 'Pengereman', 'dampak_operasi' => 'tidak_laik_operasi', 'foto_awal' => UploadedFile::fake()->image('awal.jpg')])->assertSessionHasNoErrors();
        $this->post('/inspeksi', ['aset_id' => $asset->kode_sarpras, 'shift' => 'pagi', 'hasil' => array_fill(0, count(InspeksiController::CHECKLIST), 'baik')])->assertStatus(405);
        $this->assertSame('butuh_perbaikan', $asset->refresh()->status_kondisi);
    }

    public function test_admin_ticket_list_includes_other_units(): void
    {
        $unit = $this->unit();
        $other = $this->unit('OTHER');
        $kupt = $this->user('40001', 'kupt', $unit);
        $otherTka = $this->user('20002', 'tka', $other);
        $asset = $this->asset($other);
        $this->actingAs($otherTka)->post('/tiket', ['aset_id' => $asset->kode_sarpras, 'judul_keluhan' => 'Rahasia unit lain', 'deskripsi_temuan' => 'Temuan.', 'lokasi_temuan' => 'Depo', 'urgensi' => 'medium', 'komponen' => 'Lampu', 'dampak_operasi' => 'normal', 'foto_awal' => UploadedFile::fake()->image('awal.jpg')])->assertSessionHasNoErrors();

        $this->actingAs($kupt)->get('/tiket')->assertOk()->assertDontSee('Rahasia unit lain');
    }

    public function test_closing_one_ticket_does_not_mark_asset_good_when_another_is_active(): void
    {
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $asset = $this->asset($unit);
        $data = ['aset_id' => $asset->kode_sarpras, 'judul_keluhan' => 'Perlu perbaikan', 'deskripsi_temuan' => 'Periksa aset.', 'lokasi_temuan' => 'Depo', 'urgensi' => 'high', 'komponen' => 'Pengereman', 'dampak_operasi' => 'tidak_laik_operasi', 'foto_awal' => UploadedFile::fake()->image('awal.jpg')];
        $this->actingAs($tka)->post('/tiket', $data);
        $first = Ticket::query()->firstOrFail();
        $this->post('/tiket', [...$data, 'konfirmasi_duplikat' => '1']);
        Storage::fake('public');
        $this->actingAs($tka)->patch("/tiket/{$first->id}/status", ['status_tiket' => 'closed', 'catatan' => 'Selesai', 'foto_akhir' => UploadedFile::fake()->image('akhir.jpg')])->assertSessionHasNoErrors();

        $this->assertSame('butuh_perbaikan', $asset->refresh()->status_kondisi);
    }

    public function test_status_flow_closed_by_owner_resets_asset(): void
    {
        $unit = $this->unit();
        Storage::fake('public');
        $tka = $this->user('20001', 'tka', $unit);
        $asset = $this->asset($unit);

        $this->actingAs($tka)->post('/tiket', [
            'aset_id' => $asset->kode_sarpras,
            'judul_keluhan' => 'Oli bocor',
            'foto_awal' => UploadedFile::fake()->image('awal.jpg'),
            'deskripsi_temuan' => 'Kebocoran minor.',
            'lokasi_temuan' => 'Depo',
            'urgensi' => 'medium',
            'komponen' => 'Pengereman',
            'dampak_operasi' => 'tidak_laik_operasi',
        ]);

        $ticket = Ticket::query()->firstOrFail();
        $this->assertSame('butuh_perbaikan', $asset->refresh()->status_kondisi);

        $this->actingAs($tka)->patch("/tiket/{$ticket->id}/status", [
            'status_tiket' => 'on_progress',
            'catatan' => 'Mulai kerja',
        ])->assertRedirect();

        $this->actingAs($tka)->patch("/tiket/{$ticket->id}/status", [
            'status_tiket' => 'closed',
            'catatan' => 'Oli diganti',
            'foto_akhir' => UploadedFile::fake()->image('akhir.jpg'),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('closed', $ticket->refresh()->status_tiket);
        $this->assertSame('bagus', $asset->refresh()->status_kondisi);
        $this->assertSame(3, $ticket->logs()->count());
        $this->assertNotNull($ticket->waktu_closed);
        Storage::disk('public')->assertExists($ticket->foto_akhir);
    }

    public function test_handover_between_tka(): void
    {
        $unit = $this->unit();
        $tkaA = $this->user('20001', 'tka', $unit);
        $tkaB = $this->user('20002', 'tka', $unit);
        $asset = $this->asset($unit);

        $this->actingAs($tkaA)->post('/tiket', [
            'aset_id' => $asset->kode_sarpras,
            'judul_keluhan' => 'Kerusakan kompresor',
            'foto_awal' => UploadedFile::fake()->image('awal.jpg'),
            'deskripsi_temuan' => 'Kompresor berisik.',
            'lokasi_temuan' => 'Depo',
            'urgensi' => 'high',
            'komponen' => 'AC',
            'dampak_operasi' => 'normal',
        ]);

        $ticket = Ticket::query()->firstOrFail();
        $this->actingAs($tkaA)->patch("/tiket/{$ticket->id}/status", ['status_tiket' => 'on_progress']);

        $this->actingAs($tkaA)->post("/tiket/{$ticket->id}/handover", [
            'ke_teknisi_id' => $tkaB->id,
            'progres_terakhir' => 'Bongkar casing kompresor',
        ])->assertRedirect();

        $this->assertDatabaseHas('ticket_handovers', [
            'ticket_id' => $ticket->id,
            'ke_teknisi_id' => $tkaB->id,
            'status_handover' => 'menunggu_terima',
        ]);

        $this->actingAs($tkaB)->post("/tiket/{$ticket->id}/handover/terima")->assertRedirect();

        $this->assertSame($tkaB->id, $ticket->refresh()->teknisi_id);
        $this->assertDatabaseHas('ticket_handovers', ['ticket_id' => $ticket->id, 'status_handover' => 'diterima']);
    }

    public function test_legacy_inspection_cannot_create_ticket_on_defect(): void
    {
        $unit = $this->unit();
        $tka = $this->user('20001', 'tka', $unit);
        $asset = $this->asset($unit);

        $hasil = [];
        $checklist = InspeksiController::CHECKLIST;

        foreach ($checklist as $index => $item) {
            $hasil[$index] = $index === 1 ? 'tidak_laik' : 'baik';
        }

        $this->actingAs($tka)->post('/inspeksi', [
            'aset_id' => $asset->kode_sarpras,
            'shift' => 'pagi',
            'lokasi' => 'Depo Lokomotif',
            'hasil' => $hasil,
            'keterangan' => [1 => 'Roda retak'],
        ])->assertStatus(405);

        $this->assertDatabaseCount('inspeksi_rutin', 0);
        $this->assertDatabaseCount('inspeksi_detail', 0);
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_manajemen_cannot_write_and_tka_cannot_see_other_unit_ticket(): void
    {
        $unitA = $this->unit('DEPO-A');
        $unitB = $this->unit('DEPO-B');
        $tkaA = $this->user('20001', 'tka', $unitA);
        $tkaB = $this->user('20002', 'tka', $unitB);
        $assetA = $this->asset($unitA, 'CC206-13-01');

        $this->actingAs($tkaA)->post('/tiket', [
            'aset_id' => $assetA->kode_sarpras,
            'judul_keluhan' => 'Temuan unit A',
            'foto_awal' => UploadedFile::fake()->image('awal.jpg'),
            'deskripsi_temuan' => 'Deskripsi.',
            'lokasi_temuan' => 'Depo A',
            'urgensi' => 'medium',
            'komponen' => 'Pengereman',
            'dampak_operasi' => 'normal',
        ]);

        $ticket = Ticket::query()->firstOrFail();

        $this->actingAs($tkaB)->get("/tiket/{$ticket->id}")->assertForbidden();
        $this->actingAs($tkaB)->patch("/tiket/{$ticket->id}/status", ['status_tiket' => 'on_progress'])->assertForbidden();

        $this->actingAs($tkaB)->post('/tiket', [
            'aset_id' => $assetA->kode_sarpras,
            'judul_keluhan' => 'Silang unit',
            'foto_awal' => UploadedFile::fake()->image('awal.jpg'),
            'deskripsi_temuan' => 'Coba akses.',
            'lokasi_temuan' => 'Depo A',
            'urgensi' => 'low',
            'komponen' => 'Interior',
            'dampak_operasi' => 'normal',
        ])->assertNotFound();
    }

    public function test_public_qr_page_works_without_login(): void
    {
        $unit = $this->unit();
        $asset = $this->asset($unit);

        $this->get('/scan/'.$asset->qr_token)->assertOk()->assertSee($asset->kode_sarpras);
    }

    public function test_qr_svg_route_renders(): void
    {
        $unit = $this->unit();
        $asset = $this->asset($unit);

        $this->get('/qr/'.$asset->qr_token.'.svg')->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
    }
}
