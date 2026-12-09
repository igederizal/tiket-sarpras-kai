<?php

namespace App\Http\Controllers;

use App\Models\AsetSarpras;
use App\Models\DailyCheck;
use App\Models\DailyCheckItem;
use App\Models\FormasiKereta;
use App\Models\KeretaApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DailyCheckController extends Controller
{
    public function index(): View
    {
        $trains = KeretaApi::query()
            ->orderBy('nomor_ka')
            ->get(['id', 'nomor_ka', 'nama_ka']);

        return view('daily-checks.index', compact('trains'));
    }

    public function show(Request $request, KeretaApi $keretaApi): View
    {
        $tanggal = $request->date('tanggal')?->toDateString() ?? today()->toDateString();
        $check = DailyCheck::query()
            ->where('tanggal', $tanggal)
            ->where('kereta_api_id', $keretaApi->id)
            ->with(['items.aset', 'items.petugas'])
            ->first();

        $formations = FormasiKereta::query()
            ->where('kereta_api_id', $keretaApi->id)
            ->whereNull('berlaku_sampai')
            ->with('aset:id,kode_sarpras,nama_aset,unit_induk_id')
            ->orderBy('posisi')
            ->get();
        if ($check) {
            $snapshot = DB::table('daily_check_formations')->where('daily_check_id', $check->id)->orderBy('posisi')->get();
            $legacy = $snapshot->isEmpty();
            if ($legacy) {
                $snapshot = $check->items->map(fn ($item) => (object) ['aset_sarpras_id' => $item->aset_sarpras_id]);
            }
            $assets = AsetSarpras::query()->whereIn('id', $snapshot->pluck('aset_sarpras_id'))->get()->keyBy('id');
            $formations = $snapshot->map(function ($row) use ($assets) {
                $row->aset = $assets->get($row->aset_sarpras_id);

                return $row;
            });
        }
        $legacy ??= false;
        $findings = $check ? DB::table('daily_check_findings')->whereIn('daily_check_item_id', $check->items->pluck('id'))->get()->groupBy('daily_check_item_id') : collect();
        $lolos = ! $legacy && $formations->isNotEmpty() && $check && $formations->pluck('aset_sarpras_id')->diff($check->items->pluck('aset_sarpras_id'))->isEmpty()
            && $check->items->every(fn ($item) => $item->hasil !== 'temuan' || (($findings[$item->id] ?? collect())->isNotEmpty() && ($findings[$item->id] ?? collect())->every(fn ($finding) => $finding->selesai_pada !== null)));
        $formations = $formations->filter(fn ($formation) => (int) $formation->aset->unit_induk_id === (int) $request->user()->unit_kerja_id);

        return view('daily-checks.show', compact('keretaApi', 'tanggal', 'check', 'formations', 'findings', 'lolos', 'legacy'));
    }

    public function storeItem(Request $request, KeretaApi $keretaApi): RedirectResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['dc', 'kupt'], true), 403);
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'aset_sarpras_id' => ['required', 'exists:aset_sarpras,id'],
            'hasil' => ['required', 'in:baik,temuan'],
            'findings' => ['required_if:hasil,temuan', 'array', 'min:1', 'max:50'],
            'findings.*' => ['required', 'array:lokasi,deskripsi'],
            'findings.*.lokasi' => ['required', 'string', 'max:200'],
            'findings.*.deskripsi' => ['required', 'string', 'max:3000'],
        ]);
        abort_unless(AsetSarpras::query()->whereKey($data['aset_sarpras_id'])->where('unit_induk_id', $user->unit_kerja_id)->exists(), 403);
        DB::transaction(function () use ($user, $keretaApi, $data): void {
            KeretaApi::query()->whereKey($keretaApi->id)->lockForUpdate()->firstOrFail();
            $check = DailyCheck::query()->firstOrCreate([
                'tanggal' => $data['tanggal'],
                'kereta_api_id' => $keretaApi->id,
            ], [
                'user_id' => $user->id,
                'unit_kerja_id' => $user->unit_kerja_id,
            ]);

            if ($check->wasRecentlyCreated) {
                $formations = FormasiKereta::query()->where('kereta_api_id', $keretaApi->id)->whereNull('berlaku_sampai')->get();
                foreach ($formations as $formation) {
                    DB::table('daily_check_formations')->insert(['daily_check_id' => $check->id, 'aset_sarpras_id' => $formation->aset_sarpras_id, 'posisi' => $formation->posisi]);
                }
            }
            abort_unless(DB::table('daily_check_formations')->where('daily_check_id', $check->id)->where('aset_sarpras_id', $data['aset_sarpras_id'])->exists(), 422, 'Sarana tidak termasuk formasi pemeriksaan.');

            $item = DailyCheckItem::query()->firstOrNew([
                'daily_check_id' => $check->id,
                'aset_sarpras_id' => $data['aset_sarpras_id'],
            ]);

            if ($item->exists) {
                return;
            }

            $item->fill([
                'user_id' => $user->id,
                'unit_kerja_id' => $user->unit_kerja_id,
                'hasil' => $data['hasil'],
            ]);
            $item->save();
            if ($data['hasil'] === 'temuan') {
                foreach ($data['findings'] as $finding) {
                    DB::table('daily_check_findings')->insert([...$finding, 'daily_check_item_id' => $item->id, 'user_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        });

        return back()->with('status', 'Hasil pemeriksaan disimpan.');
    }

    public function resolveFinding(Request $request, int $finding): RedirectResponse
    {
        $data = $request->validate(['catatan_penyelesaian' => ['required', 'string', 'max:3000'], 'foto_penyelesaian' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192']]);
        DB::transaction(function () use ($request, $finding, $data): void {
            $row = DB::table('daily_check_findings')->where('id', $finding)->lockForUpdate()->first();
            abort_unless($row, 404);
            $item = DailyCheckItem::query()->with('aset')->findOrFail($row->daily_check_item_id);
            abort_unless((int) $item->aset->unit_induk_id === (int) $request->user()->unit_kerja_id, 403);
            abort_if($row->selesai_pada !== null, 422, 'Temuan sudah selesai.');
            DB::table('daily_check_findings')->where('id', $finding)->update(['resolved_by' => $request->user()->id, 'catatan_penyelesaian' => $data['catatan_penyelesaian'], 'foto_penyelesaian' => $request->file('foto_penyelesaian')?->store('daily-check/selesai', 'public'), 'selesai_pada' => now(), 'updated_at' => now()]);
        });

        return back()->with('status', 'Temuan diselesaikan.');
    }

    public function rekap(Request $request): View
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['kupt', 'admin'], true), 403);
        $tanggal = $request->date('tanggal')?->toDateString() ?? today()->toDateString();

        $itemsForUnit = fn ($query) => $query->when($user->role === 'kupt', fn ($q) => $q->where('unit_kerja_id', $user->unit_kerja_id));
        $checks = DailyCheck::query()
            ->whereHas('items', $itemsForUnit)
            ->where('tanggal', $tanggal)
            ->with(['keretaApi:id,nomor_ka,nama_ka', 'items' => fn ($query) => $itemsForUnit($query)->with('petugas:id,nama_lengkap')])
            ->orderBy('id')
            ->get()
            ->map(fn (DailyCheck $check) => [
                'id' => $check->id,
                'nomor_ka' => $check->keretaApi->nomor_ka,
                'nama_ka' => $check->keretaApi->nama_ka,
                'petugas' => $check->items->map(fn ($item) => $item->petugas?->nama_lengkap ?? 'Tidak diketahui')->unique()->implode(', '),
                'baik' => $check->items->where('hasil', 'baik')->count(),
                'temuan' => $check->items->where('hasil', 'temuan')->count(),
            ]);

        return view('daily-checks.rekap', compact('checks', 'tanggal'));
    }
}
