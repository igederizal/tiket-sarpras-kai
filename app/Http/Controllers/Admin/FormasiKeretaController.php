<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AsetSarpras;
use App\Models\FormasiKeretaRiwayat;
use App\Models\KeretaApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FormasiKeretaController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $trains = KeretaApi::query()->with([
            'formasi' => function ($query) use ($user) {
                $query->whereNull('berlaku_sampai')->orderBy('posisi')->with('aset');
                if (! $user->hasAllUnitsAccess()) {
                    $query->whereHas('aset', fn ($asset) => $asset->where('unit_induk_id', $user->unit_kerja_id));
                }
            },
            'riwayat' => fn ($query) => $query->with(['aset', 'user'])->latest('diubah_pada'),
        ])->orderBy('nomor_ka')->get();
        $assets = AsetSarpras::query()->when(! $user->hasAllUnitsAccess(), fn ($query) => $query->where('unit_induk_id', $user->unit_kerja_id))->orderBy('kode_sarpras')->get(['id', 'kode_sarpras', 'nama_aset']);

        return view('trains.index', compact('trains', 'assets'));
    }

    public function update(Request $request, KeretaApi $keretaApi): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'berlaku_pada' => ['required', 'date'],
            'aset_ids' => ['nullable', 'array'],
            'aset_ids.*' => ['integer', 'distinct', 'exists:aset_sarpras,id'],
        ]);
        $assetIds = $data['aset_ids'] ?? [];
        $assetsById = AsetSarpras::query()->whereIn('id', $assetIds)->get()->keyBy('id');
        $assets = collect($assetIds)->map(fn ($id) => $assetsById->get((int) $id))->filter()->values();
        abort_unless($assets->count() === count($assetIds), 422);
        $manageableAssetIds = null;
        if (! $user->hasAllUnitsAccess()) {
            $manageableAssetIds = AsetSarpras::query()->where('unit_induk_id', $user->unit_kerja_id)->pluck('id')->map(fn ($id) => (int) $id)->all();
            abort_unless(collect($assetIds)->every(fn ($id) => in_array((int) $id, $manageableAssetIds, true)), 403);
        }

        DB::transaction(function () use ($keretaApi, $assets, $data, $user, $manageableAssetIds): void {
            KeretaApi::query()->whereKey($keretaApi->id)->lockForUpdate()->firstOrFail();
            $current = $keretaApi->formasi()->whereNull('berlaku_sampai')->get()
                ->filter(fn ($formation) => $manageableAssetIds === null || in_array((int) $formation->aset_sarpras_id, $manageableAssetIds, true))
                ->keyBy('aset_sarpras_id');
            $desiredIds = $assets->pluck('id')->map(fn ($id) => (int) $id)->all();
            foreach ($current as $id => $formation) {
                if (! in_array((int) $id, $desiredIds, true)) {
                    $formation->update(['berlaku_sampai' => $data['berlaku_pada']]);
                    FormasiKeretaRiwayat::query()->create([
                        'kereta_api_id' => $keretaApi->id, 'aset_sarpras_id' => $id, 'user_id' => $user->id,
                        'aksi' => 'keluar', 'posisi' => $formation->posisi, 'berlaku_pada' => $data['berlaku_pada'], 'diubah_pada' => now(),
                    ]);
                }
            }

            foreach ($assets as $position => $asset) {
                if (! isset($current[$asset->id])) {
                    $formation = $keretaApi->formasi()->create([
                        'aset_sarpras_id' => $asset->id, 'posisi' => $position + 1, 'berlaku_mulai' => $data['berlaku_pada'],
                    ]);
                    FormasiKeretaRiwayat::query()->create([
                        'kereta_api_id' => $keretaApi->id, 'aset_sarpras_id' => $asset->id, 'user_id' => $user->id,
                        'aksi' => 'masuk', 'posisi' => $formation->posisi, 'berlaku_pada' => $data['berlaku_pada'], 'diubah_pada' => now(),
                    ]);
                } else {
                    $current[$asset->id]->update(['posisi' => $position + 1]);
                }
            }
        });

        return back()->with('status', 'Formasi diperbarui dan riwayat perubahan dicatat.');
    }
}
