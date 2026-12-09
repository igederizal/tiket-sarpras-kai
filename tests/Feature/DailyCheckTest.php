<?php

namespace Tests\Feature;

use App\Models\AsetSarpras;
use App\Models\FormasiKereta;
use App\Models\KategoriSarpras;
use App\Models\KeretaApi;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class DailyCheckTest extends TestCase
{
    use RefreshDatabase;

    private function unit(): UnitKerja
    {
        return UnitKerja::query()->create([
            'kode_unit' => 'DEPO-DC', 'nama_unit' => 'Depo Daily Check',
            'wilayah_daop' => 'Daop 6 Yogyakarta', 'tipe_unit' => 'depo_sarana',
        ]);
    }

    private function user(string $nipp, string $role, UnitKerja $unit): User
    {
        return User::query()->create([
            'nipp' => $nipp, 'nama_lengkap' => 'Petugas '.$nipp, 'email' => $nipp.'@kai.test',
            'password' => Hash::make('rahasia123'), 'role' => $role,
            'unit_kerja_id' => $unit->id, 'is_active' => true,
        ]);
    }

    private function asset(UnitKerja $unit, string $code): AsetSarpras
    {
        $category = KategoriSarpras::query()->firstOrCreate(
            ['kode_kategori' => 'LOK'],
            ['nama_kategori' => 'Lokomotif', 'kelompok_aset' => 'sarana', 'deskripsi' => 'Lokomotif.'],
        );

        return AsetSarpras::query()->create([
            'kode_sarpras' => $code, 'nama_aset' => $code,
            'kategori_id' => $category->id, 'unit_induk_id' => $unit->id,
            'status_kondisi' => 'bagus', 'qr_token' => (string) Str::uuid(),
        ]);
    }

    /** @return array{0: KeretaApi, 1: AsetSarpras} */
    private function trainWithAsset(UnitKerja $unit): array
    {
        $train = KeretaApi::query()->create([
            'nomor_ka' => '43/44', 'nama_ka' => 'Taksaka', 'relasi' => 'YK-GMR',
        ]);
        $asset = $this->asset($unit, 'K1 NG 0 23 25');
        FormasiKereta::query()->create([
            'kereta_api_id' => $train->id, 'aset_sarpras_id' => $asset->id,
            'posisi' => 1, 'berlaku_mulai' => '2026-07-08',
        ]);

        return [$train, $asset];
    }

    private function storeItem(User $dc, KeretaApi $train, AsetSarpras $asset, array $overrides = [])
    {
        return $this->actingAs($dc)->post(route('daily-checks.items.store', $train), array_merge([
            'tanggal' => '2026-11-29',
            'aset_sarpras_id' => $asset->id,
            'hasil' => 'temuan',
            'findings' => [['lokasi' => 'Rem', 'deskripsi' => 'Rem berbunyi']],
        ], $overrides));
    }

    public function test_finding_is_recorded_without_creating_ticket(): void
    {
        $unit = $this->unit();
        $dc = $this->user('50001', 'dc', $unit);
        [$train, $asset] = $this->trainWithAsset($unit);

        $this->storeItem($dc, $train, $asset)->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tickets', 0);
        $this->assertDatabaseHas('daily_check_findings', ['lokasi' => 'Rem', 'deskripsi' => 'Rem berbunyi']);
    }

    public function test_good_item_does_not_create_ticket(): void
    {
        $unit = $this->unit();
        $dc = $this->user('50001', 'dc', $unit);
        [$train, $asset] = $this->trainWithAsset($unit);

        $this->storeItem($dc, $train, $asset, [
            'hasil' => 'baik', 'deskripsi_temuan' => null, 'dampak_operasi' => null,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tickets', 0);
        $this->assertDatabaseHas('daily_check_items', ['hasil' => 'baik', 'ticket_id' => null]);
    }

    public function test_multiple_findings_must_all_be_resolved_before_passing(): void
    {
        $unit = $this->unit();
        $dc = $this->user('50001', 'dc', $unit);
        [$train, $asset] = $this->trainWithAsset($unit);
        $this->storeItem($dc, $train, $asset, ['findings' => [
            ['lokasi' => 'Kursi A1', 'deskripsi' => 'Rusak'],
            ['lokasi' => 'Kursi A2', 'deskripsi' => 'Rusak'],
        ]])->assertSessionHasNoErrors();
        $url = route('daily-checks.show', [$train, 'tanggal' => '2026-11-29']);
        $this->get($url)->assertSee('Belum lolos pemeriksaan');
        $findings = DB::table('daily_check_findings')->orderBy('id')->get();
        $this->post(route('daily-checks.findings.resolve', $findings[0]->id), [])->assertSessionHasErrors('catatan_penyelesaian');
        $this->post(route('daily-checks.findings.resolve', $findings[0]->id), ['catatan_penyelesaian' => 'Diperbaiki'])->assertSessionHasNoErrors();
        $this->get($url)->assertSee('Belum lolos pemeriksaan');
        $this->post(route('daily-checks.findings.resolve', $findings[1]->id), ['catatan_penyelesaian' => 'Diperbaiki'])->assertSessionHasNoErrors();
        $this->get($url)->assertSee('Lolos pemeriksaan');
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_snapshot_requires_all_original_assets_even_if_formation_changes(): void
    {
        $unit = $this->unit();
        $dc = $this->user('50001', 'dc', $unit);
        [$train, $first] = $this->trainWithAsset($unit);
        $second = $this->asset($unit, 'K3-02');
        $formation = FormasiKereta::query()->create([
            'kereta_api_id' => $train->id, 'aset_sarpras_id' => $second->id,
            'posisi' => 2, 'berlaku_mulai' => '2026-07-08',
        ]);
        $this->storeItem($dc, $train, $first, ['hasil' => 'baik'])->assertSessionHasNoErrors();
        $formation->update(['berlaku_sampai' => '2026-11-29']);
        $url = route('daily-checks.show', [$train, 'tanggal' => '2026-11-29']);
        $this->get($url)->assertSee('Belum lolos pemeriksaan')->assertSee('K3-02');
        $this->storeItem($dc, $train, $second, ['hasil' => 'baik'])->assertSessionHasNoErrors();
        $this->get($url)->assertSee('Lolos pemeriksaan');
    }

    public function test_tka_can_view_but_cannot_change_inspection(): void
    {
        $unit = $this->unit();
        $dc = $this->user('50001', 'dc', $unit);
        $tka = $this->user('20001', 'tka', $unit);
        [$train, $asset] = $this->trainWithAsset($unit);
        $this->storeItem($dc, $train, $asset)->assertSessionHasNoErrors();
        $finding = DB::table('daily_check_findings')->first();
        $this->actingAs($tka)->get(route('daily-checks.show', [$train, 'tanggal' => '2026-11-29']))->assertOk()->assertSee('Rem berbunyi');
        $this->post(route('daily-checks.findings.resolve', $finding->id), ['catatan_penyelesaian' => 'Selesai'])->assertForbidden();
        $this->post(route('daily-checks.items.store', $train), [])->assertForbidden();
    }

    public function test_empty_formation_never_passes_and_other_unit_cannot_resolve(): void
    {
        $unit = $this->unit();
        $other = UnitKerja::query()->create([
            'kode_unit' => 'LAIN', 'nama_unit' => 'Lain', 'wilayah_daop' => 'Daop 6 Yogyakarta', 'tipe_unit' => 'depo_sarana',
        ]);
        $dc = $this->user('50001', 'dc', $unit);
        $outsider = $this->user('50002', 'dc', $other);
        [$train, $asset] = $this->trainWithAsset($unit);
        $empty = KeretaApi::query()->create(['nomor_ka' => '99', 'nama_ka' => 'Kosong', 'relasi' => 'YK-GMR']);
        $this->actingAs($dc)->get(route('daily-checks.show', $empty))->assertSee('Belum lolos pemeriksaan');
        $this->storeItem($dc, $train, $asset)->assertSessionHasNoErrors();
        $finding = DB::table('daily_check_findings')->first();
        $this->actingAs($outsider)->post(route('daily-checks.findings.resolve', $finding->id), ['catatan_penyelesaian' => 'Selesai'])->assertForbidden();
        $this->assertDatabaseHas('daily_check_findings', ['id' => $finding->id, 'selesai_pada' => null]);
    }

    public function test_duplicate_item_does_not_replace_first_check(): void
    {
        $unit = $this->unit();
        $dc = $this->user('50001', 'dc', $unit);
        [$train, $asset] = $this->trainWithAsset($unit);

        $this->storeItem($dc, $train, $asset)->assertSessionHasNoErrors();
        $this->storeItem($dc, $train, $asset, ['deskripsi_temuan' => 'Dicek ulang'])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tickets', 0);
        $this->assertDatabaseCount('daily_check_items', 1);
        $this->assertDatabaseCount('daily_check_findings', 1);
    }

    public function test_dc_sees_trains_and_formation_assets_from_other_units(): void
    {
        $ownerUnit = $this->unit();
        $otherUnit = UnitKerja::query()->create([
            'kode_unit' => 'DEPO-DC-LAIN', 'nama_unit' => 'Depo Daily Check Lain',
            'wilayah_daop' => 'Daop 6 Yogyakarta', 'tipe_unit' => 'depo_sarana',
        ]);
        $dc = $this->user('50002', 'dc', $otherUnit);
        [$train, $asset] = $this->trainWithAsset($ownerUnit);

        $this->actingAs($dc)->get(route('daily-checks.index'))
            ->assertOk()
            ->assertSee('Taksaka');

        $this->actingAs($dc)->get(route('daily-checks.show', $train))
            ->assertOk()
            ->assertDontSee($asset->kode_sarpras);
    }

    public function test_dc_cannot_change_ticket_status_or_open_rekap(): void
    {
        $unit = $this->unit();
        $dc = $this->user('50001', 'dc', $unit);
        [$train, $asset] = $this->trainWithAsset($unit);
        $this->storeItem($dc, $train, $asset)->assertSessionHasNoErrors();
        $this->get(route('daily-checks.rekap'))->assertForbidden();
    }

    public function test_kupt_rekap_shows_completed_checks(): void
    {
        $unit = $this->unit();
        $dc = $this->user('50001', 'dc', $unit);
        $kupt = $this->user('40001', 'kupt', $unit);
        [$train, $asset] = $this->trainWithAsset($unit);

        $secondAsset = $this->asset($unit, 'K3 NG 0 24 42');
        FormasiKereta::query()->create([
            'kereta_api_id' => $train->id, 'aset_sarpras_id' => $secondAsset->id,
            'posisi' => 2, 'berlaku_mulai' => '2026-07-08',
        ]);
        $this->storeItem($dc, $train, $asset)->assertSessionHasNoErrors();
        $this->storeItem($dc, $train, $secondAsset, [
            'hasil' => 'baik', 'deskripsi_temuan' => null, 'dampak_operasi' => null,
        ])->assertSessionHasNoErrors();

        $this->actingAs($kupt)->get(route('daily-checks.rekap', ['tanggal' => '2026-11-29']))
            ->assertOk()
            ->assertSee('Taksaka')
            ->assertSee('Baik: 1')
            ->assertSee('Temuan: 1');
    }

    public function test_multiple_units_and_officers_share_a_check_but_recap_and_dashboard_are_scoped_to_items(): void
    {
        $this->travelTo(Carbon::parse('2026-11-29 10:00:00'));
        $unitA = $this->unit();
        $unitB = UnitKerja::query()->create([
            'kode_unit' => 'DEPO-B', 'nama_unit' => 'Depo B',
            'wilayah_daop' => 'Daop 6 Yogyakarta', 'tipe_unit' => 'depo_sarana',
        ]);
        $dcA = $this->user('50001', 'dc', $unitA);
        $dcB = $this->user('50002', 'dc', $unitB);
        $kuptA = $this->user('40001', 'kupt', $unitA);
        $kuptB = $this->user('40002', 'kupt', $unitB);
        [$train, $assetA] = $this->trainWithAsset($unitA);
        $assetB = $this->asset($unitB, 'K3 NG 0 24 42');
        FormasiKereta::query()->create([
            'kereta_api_id' => $train->id, 'aset_sarpras_id' => $assetB->id,
            'posisi' => 2, 'berlaku_mulai' => '2026-07-08',
        ]);

        $this->storeItem($dcA, $train, $assetA)->assertSessionHasNoErrors();
        $this->storeItem($dcB, $train, $assetB, ['hasil' => 'baik', 'deskripsi_temuan' => null, 'dampak_operasi' => null])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('daily_checks', 1);
        $this->assertDatabaseHas('daily_check_items', ['aset_sarpras_id' => $assetA->id, 'user_id' => $dcA->id, 'unit_kerja_id' => $unitA->id]);
        $this->assertDatabaseHas('daily_check_items', ['aset_sarpras_id' => $assetB->id, 'user_id' => $dcB->id, 'unit_kerja_id' => $unitB->id]);

        $this->actingAs($kuptA)->get(route('daily-checks.rekap', ['tanggal' => '2026-11-29']))
            ->assertSee('Petugas 50001')->assertDontSee('Petugas 50002')->assertSee('Baik: 0')->assertSee('Temuan: 1');
        $this->actingAs($kuptB)->get(route('daily-checks.rekap', ['tanggal' => '2026-11-29']))
            ->assertSee('Petugas 50002')->assertDontSee('Petugas 50001')->assertSee('Baik: 1')->assertSee('Temuan: 0');
        $this->actingAs($dcB)->get(route('dashboard'))->assertViewHas('dailyCheck', ['rangkaian' => 1, 'baik' => 1, 'temuan' => 0]);
        $this->actingAs($kuptB)->get(route('dashboard'))->assertViewHas('dailyCheck', ['rangkaian' => 1, 'baik' => 1, 'temuan' => 0]);
        $this->storeItem($dcB, $train, $assetA)->assertForbidden();
    }
}
