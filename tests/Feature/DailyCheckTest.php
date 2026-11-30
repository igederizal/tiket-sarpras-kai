<?php

namespace Tests\Feature;

use App\Models\AsetSarpras;
use App\Models\DailyCheckItem;
use App\Models\FormasiKereta;
use App\Models\KategoriSarpras;
use App\Models\KeretaApi;
use App\Models\Ticket;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'deskripsi_temuan' => 'Rem berbunyi',
            'dampak_operasi' => 'tidak_laik_operasi',
        ], $overrides));
    }

    public function test_finding_creates_ticket_with_train_snapshot_and_auto_urgency(): void
    {
        $unit = $this->unit();
        $dc = $this->user('50001', 'dc', $unit);
        [$train, $asset] = $this->trainWithAsset($unit);

        $this->storeItem($dc, $train, $asset)->assertSessionHasNoErrors();

        $ticket = Ticket::query()->firstOrFail();
        $this->assertSame('daily_check', $ticket->sumber_tiket);
        $this->assertSame('open', $ticket->status_tiket);
        $this->assertSame('43/44', $ticket->nomor_ka);
        $this->assertSame('Taksaka', $ticket->nama_ka);
        $this->assertSame('K1 NG 0 23 25', $ticket->nomor_sarana);
        $this->assertSame($asset->id, $ticket->aset_id);
        $this->assertSame('critical', $ticket->urgensi);
        $this->assertSame('Rem berbunyi', $ticket->deskripsi_temuan);
        $this->assertSame($ticket->id, DailyCheckItem::query()->firstOrFail()->ticket_id);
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

    public function test_duplicate_item_links_existing_active_ticket(): void
    {
        $unit = $this->unit();
        $dc = $this->user('50001', 'dc', $unit);
        [$train, $asset] = $this->trainWithAsset($unit);

        $this->storeItem($dc, $train, $asset)->assertSessionHasNoErrors();
        $this->storeItem($dc, $train, $asset, ['deskripsi_temuan' => 'Dicek ulang'])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tickets', 1);
        $this->assertDatabaseCount('daily_check_items', 1);
        $this->assertSame('Rem berbunyi', DailyCheckItem::query()->firstOrFail()->deskripsi_temuan);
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
            ->assertSee($asset->kode_sarpras);
    }

    public function test_dc_cannot_change_ticket_status_or_open_rekap(): void
    {
        $unit = $this->unit();
        $dc = $this->user('50001', 'dc', $unit);
        [$train, $asset] = $this->trainWithAsset($unit);
        $this->storeItem($dc, $train, $asset)->assertSessionHasNoErrors();
        $ticket = Ticket::query()->firstOrFail();

        $this->actingAs($dc)->patch(route('tickets.status', $ticket), [
            'status_tiket' => 'on_progress',
        ])->assertForbidden();
        $this->assertSame('open', $ticket->refresh()->status_tiket);
        $this->get(route('daily-checks.rekap'))->assertForbidden();
    }

    public function test_kupt_rekap_shows_completed_checks(): void
    {
        $unit = $this->unit();
        $dc = $this->user('50001', 'dc', $unit);
        $kupt = $this->user('40001', 'kupt', $unit);
        [$train, $asset] = $this->trainWithAsset($unit);

        $this->storeItem($dc, $train, $asset)->assertSessionHasNoErrors();
        $secondAsset = $this->asset($unit, 'K3 NG 0 24 42');
        FormasiKereta::query()->create([
            'kereta_api_id' => $train->id, 'aset_sarpras_id' => $secondAsset->id,
            'posisi' => 2, 'berlaku_mulai' => '2026-07-08',
        ]);
        $this->storeItem($dc, $train, $secondAsset, [
            'hasil' => 'baik', 'deskripsi_temuan' => null, 'dampak_operasi' => null,
        ])->assertSessionHasNoErrors();

        $this->actingAs($kupt)->get(route('daily-checks.rekap', ['tanggal' => '2026-11-29']))
            ->assertOk()
            ->assertSee('Taksaka')
            ->assertSee('Baik: 1')
            ->assertSee('Temuan: 1');
    }
}
