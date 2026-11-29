<?php

namespace App\Http\Controllers;

use App\Models\DailyCheck;
use App\Models\DailyCheckItem;
use App\Models\FormasiKereta;
use App\Models\KeretaApi;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DailyCheckController extends Controller
{
    public function __construct(private readonly TicketService $tickets) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $trains = KeretaApi::query()
            ->when($user->role === 'dc', fn ($query) => $query
                ->whereHas('formasi', fn ($formation) => $formation
                    ->whereNull('berlaku_sampai')
                    ->whereHas('aset', fn ($asset) => $asset->where('unit_induk_id', $user->unit_kerja_id))))
            ->orderBy('nomor_ka')
            ->get(['id', 'nomor_ka', 'nama_ka']);

        return view('daily-checks.index', compact('trains'));
    }

    public function show(Request $request, KeretaApi $keretaApi): View
    {
        $user = $request->user();
        $tanggal = $request->date('tanggal')?->toDateString() ?? today()->toDateString();
        $check = DailyCheck::query()
            ->where('tanggal', $tanggal)
            ->where('kereta_api_id', $keretaApi->id)
            ->with('items.aset')
            ->first();

        $formations = FormasiKereta::query()
            ->where('kereta_api_id', $keretaApi->id)
            ->whereNull('berlaku_sampai')
            ->when($user->role === 'dc', fn ($query) => $query
                ->whereHas('aset', fn ($asset) => $asset->where('unit_induk_id', $user->unit_kerja_id)))
            ->with('aset:id,kode_sarpras,nama_aset')
            ->orderBy('posisi')
            ->get();

        return view('daily-checks.show', compact('keretaApi', 'tanggal', 'check', 'formations'));
    }

    public function storeItem(Request $request, KeretaApi $keretaApi): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'dc', 403);
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'aset_sarpras_id' => ['required', 'exists:aset_sarpras,id'],
            'hasil' => ['required', 'in:baik,temuan'],
            'deskripsi_temuan' => ['required_if:hasil,temuan', 'nullable', 'string', 'max:3000'],
            'dampak_operasi' => ['required_if:hasil,temuan', 'nullable', 'in:normal,pembatasan_kecepatan,siap_operasi_terbatas,tidak_laik_operasi'],
            'foto_awal' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        $formation = FormasiKereta::query()
            ->where('kereta_api_id', $keretaApi->id)
            ->where('aset_sarpras_id', $data['aset_sarpras_id'])
            ->whereNull('berlaku_sampai')
            ->whereHas('aset', fn ($asset) => $asset->where('unit_induk_id', $user->unit_kerja_id))
            ->firstOrFail();

        $ticket = null;
        DB::transaction(function () use ($request, $user, $keretaApi, $formation, $data, &$ticket): void {
            $check = DailyCheck::query()->firstOrCreate([
                'tanggal' => $data['tanggal'],
                'kereta_api_id' => $keretaApi->id,
            ], [
                'user_id' => $user->id,
                'unit_kerja_id' => $user->unit_kerja_id,
            ]);

            $item = DailyCheckItem::query()->firstOrNew([
                'daily_check_id' => $check->id,
                'aset_sarpras_id' => $formation->aset_sarpras_id,
            ]);

            if ($item->exists) {
                return;
            }

            $item->fill([
                'hasil' => $data['hasil'],
                'deskripsi_temuan' => $data['deskripsi_temuan'] ?? null,
                'dampak_operasi' => $data['dampak_operasi'] ?? null,
                'foto_awal' => $request->file('foto_awal')?->store('tickets/awal', 'public'),
            ]);

            if ($data['hasil'] === 'temuan') {
                $asset = $formation->aset;
                $ticket = Ticket::query()
                    ->where('aset_id', $asset->id)
                    ->where(function ($query) {
                        $query->where('sumber_tiket', 'daily_check')
                            ->orWhereHas('dailyCheckItems');
                    })
                    ->where('status_tiket', '!=', 'closed')
                    ->first();

                $ticket ??= $this->tickets->create($user, $asset, [
                    'sumber_tiket' => 'daily_check',
                    'judul_keluhan' => 'Temuan daily check: '.$asset->kode_sarpras,
                    'deskripsi_temuan' => $data['deskripsi_temuan'],
                    'lokasi_temuan' => $asset->unitInduk?->nama_unit ?? $user->unitKerja?->nama_unit ?? '-',
                    'dampak_operasi' => $data['dampak_operasi'],
                    'nomor_ka' => $keretaApi->nomor_ka,
                    'nama_ka' => $keretaApi->nama_ka,
                    'nomor_sarana' => $asset->kode_sarpras,
                    'foto_awal_path' => $item->foto_awal,
                ], $request->file('foto_awal'));
            }

            $item->ticket_id = $ticket?->id;
            $item->save();
        });

        return back()->with('status', $ticket ? 'Temuan dicatat dan tiket dibuat.' : 'Hasil daily check disimpan.');
    }

    public function rekap(Request $request): View
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['kupt', 'admin'], true), 403);
        $tanggal = $request->date('tanggal')?->toDateString() ?? today()->toDateString();

        $checks = DailyCheck::query()
            ->when($user->role === 'kupt', fn ($query) => $query->where('unit_kerja_id', $user->unit_kerja_id))
            ->where('tanggal', $tanggal)
            ->with(['keretaApi:id,nomor_ka,nama_ka', 'petugas:id,nama_lengkap', 'items'])
            ->orderBy('id')
            ->get()
            ->map(fn (DailyCheck $check) => [
                'id' => $check->id,
                'nomor_ka' => $check->keretaApi->nomor_ka,
                'nama_ka' => $check->keretaApi->nama_ka,
                'petugas' => $check->petugas->nama_lengkap,
                'baik' => $check->items->where('hasil', 'baik')->count(),
                'temuan' => $check->items->where('hasil', 'temuan')->count(),
            ]);

        return view('daily-checks.rekap', compact('checks', 'tanggal'));
    }
}
