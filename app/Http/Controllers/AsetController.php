<?php

namespace App\Http\Controllers;

use App\Exports\AsetTemplateExport;
use App\Imports\AsetSarprasImport;
use App\Models\AsetSarpras;
use App\Models\KategoriSarpras;
use App\Models\UnitKerja;
use App\Services\TicketService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class AsetController extends Controller
{
    public function __construct(private readonly TicketService $tickets) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $assets = AsetSarpras::query()
            ->with(['kategori:id,nama_kategori', 'unitInduk:id,nama_unit'])
            ->when(! $user->hasAllUnitsAccess(), fn ($q) => $q->where('unit_induk_id', $user->unit_kerja_id))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->string('q')->toString();
                $q->where(fn ($inner) => $inner
                    ->where('kode_sarpras', 'like', "%{$term}%")
                    ->orWhere('nama_aset', 'like', "%{$term}%"));
            })
            ->orderBy('kode_sarpras')
            ->paginate(20)
            ->withQueryString();

        return view('aset.index', ['assets' => $assets]);
    }

    public function create(Request $request): View
    {
        return view('aset.create', $this->formOptions($request, new AsetSarpras(['status_kondisi' => 'bagus'])));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $this->validateAsset($request);

        if (! $user->hasAllUnitsAccess()) {
            $data['unit_induk_id'] = $user->unit_kerja_id;
        }

        $asset = AsetSarpras::query()->create($data);

        return redirect()
            ->route('aset.show', $asset)
            ->with('status', "Aset {$asset->kode_sarpras} berhasil ditambahkan.");
    }

    public function edit(Request $request, AsetSarpras $aset): View
    {
        $user = $request->user();
        abort_unless($user->hasAllUnitsAccess() || (int) $aset->unit_induk_id === (int) $user->unit_kerja_id, 403);

        return view('aset.edit', $this->formOptions($request, $aset));
    }

    public function update(Request $request, AsetSarpras $aset): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasAllUnitsAccess() || (int) $aset->unit_induk_id === (int) $user->unit_kerja_id, 403);

        $data = $this->validateAsset($request, $aset);

        if (! $user->hasAllUnitsAccess()) {
            $data['unit_induk_id'] = $user->unit_kerja_id;
        }

        $aset->update($data);

        return redirect()
            ->route('aset.show', $aset)
            ->with('status', "Data aset {$aset->kode_sarpras} diperbarui.");
    }

    public function templateImport()
    {
        return Excel::download(new AsetTemplateExport, 'template-import-aset.xlsx');
    }

    public function importExcel(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        $import = new AsetSarprasImport($request->user()->hasAllUnitsAccess() ? null : $request->user()->unit_kerja_id);

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $e) {
            return back()->withErrors([
                'file' => 'File tidak dapat dibaca. Pastikan format sesuai template Excel.',
            ]);
        }

        $stats = $import->stats();
        $message = "Import selesai: {$stats['imported']} aset baru ditambahkan";

        if ($stats['duplicates']) {
            $message .= ', '.count($stats['duplicates']).' baris duplikat dilewati';
        }

        if ($stats['errors']) {
            $message .= ', '.count($stats['errors']).' baris gagal';
        }

        return back()
            ->with('status', $message.'.')
            ->with('import_stats', $stats);
    }

    public function cetakQr(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:150'],
            'ids.*' => ['integer', 'exists:aset_sarpras,id'],
        ]);

        $user = $request->user();
        $uniqueIds = array_values(array_unique($data['ids']));

        $assets = AsetSarpras::query()
            ->with(['kategori:id,nama_kategori', 'unitInduk:id,nama_unit'])
            ->whereIn('id', $uniqueIds)
            ->when(! $user->hasAllUnitsAccess(), fn ($q) => $q->where('unit_induk_id', $user->unit_kerja_id))
            ->orderBy('kode_sarpras')
            ->get();

        abort_if($assets->count() !== count($uniqueIds), 403, 'Sebagian aset berada di luar unit kerja Anda.');

        $labels = $assets->map(fn (AsetSarpras $aset) => [
            'kode_sarpras' => $aset->kode_sarpras,
            'nama_aset' => $aset->nama_aset,
            'unit' => $aset->unitInduk?->nama_unit,
            'qr' => base64_encode(QrCode::format('svg')->size(220)->margin(4)->generate(url('/scan/'.$aset->qr_token))),
        ]);

        $pdf = Pdf::loadView('aset.pdf.qr-labels', [
            'labels' => $labels,
            'printedBy' => $request->user()->nama_lengkap,
            'printedAt' => now()->locale('id')->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('label-qr-aset-'.now()->format('Ymd-His').'.pdf');
    }

    public function show(Request $request, AsetSarpras $aset): View
    {
        $user = $request->user();
        abort_unless($user->hasAllUnitsAccess() || (int) $aset->unit_induk_id === (int) $user->unit_kerja_id, 403);

        $aset->load(['kategori', 'unitInduk']);

        return view('aset.show', [
            'asset' => $aset,
            'activeTicket' => $this->tickets->activeTicketFor($aset),
            'history' => $aset->tickets()->with('teknisi:id,nama_lengkap')->latest('id')->limit(10)->get(),
            'user' => $user,
        ]);
    }

    public function byQr(Request $request, string $token): View
    {
        $aset = AsetSarpras::query()->where('qr_token', $token)->firstOrFail();

        $user = $request->user();
        if ($user && ! $user->hasAllUnitsAccess() && (int) $aset->unit_induk_id !== (int) $user->unit_kerja_id) {
            abort(403, 'Aset ini di luar unit kerja Anda.');
        }

        return view('aset.qr', [
            'asset' => $aset->load(['kategori', 'unitInduk']),
            'activeTicket' => $this->tickets->activeTicketFor($aset),
            'isPublic' => ! $user,
        ]);
    }

    public function autocomplete(Request $request): JsonResponse
    {
        $term = trim($request->string('q')->toString());
        $user = $request->user();

        if (mb_strlen($term) < 2) {
            return response()->json(['data' => []]);
        }

        $assets = AsetSarpras::query()
            ->with('unitInduk:id,nama_unit')
            ->when(! $user->hasAllUnitsAccess(), fn ($q) => $q->where('unit_induk_id', $user->unit_kerja_id))
            ->where(fn ($q) => $q
                ->where('kode_sarpras', 'like', "%{$term}%")
                ->orWhere('nama_aset', 'like', "%{$term}%"))
            ->orderBy('kode_sarpras')
            ->limit(15)
            ->get(['id', 'kode_sarpras', 'nama_aset', 'unit_induk_id', 'status_kondisi']);

        return response()->json([
            'data' => $assets->map(fn (AsetSarpras $a) => [
                'id' => $a->id,
                'kode_sarpras' => $a->kode_sarpras,
                'nama_aset' => $a->nama_aset,
                'status_kondisi' => $a->status_kondisi,
                'unit' => $a->unitInduk?->nama_unit,
            ]),
        ]);
    }

    private function validateAsset(Request $request, ?AsetSarpras $ignore = null): array
    {
        return $request->validate([
            'kode_sarpras' => ['required', 'string', 'max:50', Rule::unique('aset_sarpras', 'kode_sarpras')->ignore($ignore?->id)],
            'nama_aset' => ['required', 'string', 'max:150'],
            'kategori_id' => ['required', 'exists:kategori_sarpras,id'],
            'unit_induk_id' => ['required', 'exists:unit_kerja,id'],
            'kode_rangkaian' => ['nullable', 'string', 'max:50'],
            'spesifikasi_singkat' => ['nullable', 'string', 'max:2000'],
            'jadwal_perawatan_berikutnya' => ['nullable', 'date'],
            'status_kondisi' => ['required', 'in:bagus,cacat_minor,butuh_perbaikan,dalam_perbaikan,afkir'],
        ]);
    }

    private function formOptions(Request $request, AsetSarpras $aset): array
    {
        $user = $request->user();

        return [
            'asset' => $aset,
            'kategoris' => KategoriSarpras::query()->orderBy('nama_kategori')->get(['id', 'kode_kategori', 'nama_kategori']),
            'units' => UnitKerja::query()
                ->when(! $user->hasAllUnitsAccess(), fn ($q) => $q->whereKey($user->unit_kerja_id))
                ->orderBy('nama_unit')
                ->get(['id', 'kode_unit', 'nama_unit']),
        ];
    }
}
