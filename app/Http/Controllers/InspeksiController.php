<?php

namespace App\Http\Controllers;

use App\Models\AsetSarpras;
use App\Models\InspeksiRutin;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InspeksiController extends Controller
{
    public const CHECKLIST = [
        'Kondisi rem dan pengereman',
        'Kondisi roda dan bogie',
        'Kelistrikan dan baterai',
        'Sistem pendingin udara / ventilasi',
        'Pintu dan kunci pengaman',
        'Lampu penerangan dan sinyal',
        'Kebersihan dan kebocoran',
        'Alat pemadam api ringan (APAR)',
    ];

    public function __construct(private readonly TicketService $tickets) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $inspections = InspeksiRutin::query()
            ->with(['aset:id,kode_sarpras,nama_aset,unit_induk_id', 'tka:id,nama_lengkap'])
            ->when($user->role === 'tka', fn ($q) => $q->where('tka_id', $user->id))
            ->when($user->role === 'admin', fn ($q) => $q->whereHas('aset', fn ($a) => $a->where('unit_induk_id', $user->unit_kerja_id)))
            ->latest('id')
            ->paginate(15);

        return view('inspeksi.index', ['inspections' => $inspections]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $asset = null;

        if ($request->filled('aset')) {
            $asset = AsetSarpras::query()
                ->with('unitInduk:id,nama_unit')
                ->where('unit_induk_id', $user->unit_kerja_id)
                ->where(fn ($q) => $q->where('kode_sarpras', $request->string('aset')->toString())->orWhere('qr_token', $request->string('aset')->toString()))
                ->first();
        }

        return view('inspeksi.create', [
            'asset' => $asset,
            'checklist' => self::CHECKLIST,
            'user' => $user,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'aset_id' => ['required', 'string', 'max:50'],
            'shift' => ['required', 'in:pagi,siang,malam'],
            'lokasi' => ['nullable', 'string', 'max:200'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'hasil' => ['required', 'array', 'size:'.count(self::CHECKLIST)],
            'hasil.*' => ['required', 'in:baik,cacat_minor,tidak_laik'],
            'keterangan' => ['nullable', 'array'],
            'keterangan.*' => ['nullable', 'string', 'max:500'],
        ]);

        foreach (self::CHECKLIST as $index => $item) {
            if (! array_key_exists($index, $data['hasil'])) {
                return back()->withInput()->withErrors(['hasil' => 'Semua item inspeksi wajib diisi.']);
            }

            if ($data['hasil'][$index] !== 'baik' && blank($data['keterangan'][$index] ?? null)) {
                return back()->withInput()->withErrors(["keterangan.$index" => "Keterangan untuk {$item} wajib diisi."]);
            }
        }

        $user = $request->user();

        $asset = AsetSarpras::query()
            ->where('unit_induk_id', $user->unit_kerja_id)
            ->where(fn ($q) => $q->where('kode_sarpras', $data['aset_id'])->orWhere('qr_token', $data['aset_id']))
            ->first();

        if (! $asset) {
            return back()->withInput()->withErrors(['aset_id' => 'Aset tidak ditemukan di unit kerja Anda.']);
        }

        $result = DB::transaction(function () use ($user, $asset, $data) {
            $prefix = 'INS-'.now()->format('Ymd').'-';
            $last = InspeksiRutin::query()
                ->where('nomor_inspeksi', 'like', $prefix.'%')
                ->lockForUpdate()
                ->orderByDesc('nomor_inspeksi')
                ->value('nomor_inspeksi');
            $seq = $last ? ((int) substr($last, -4)) + 1 : 1;
            $nomor = $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

            $inspection = InspeksiRutin::query()->create([
                'nomor_inspeksi' => $nomor,
                'aset_id' => $asset->id,
                'tka_id' => $user->id,
                'tanggal_inspeksi' => now()->toDateString(),
                'shift' => $data['shift'],
                'lokasi' => $data['lokasi'] ?? $asset->unitInduk?->nama_unit,
                'catatan' => $data['catatan'] ?? null,
                'status' => 'selesai',
            ]);

            $createdTickets = [];
            $worst = 'baik';

            foreach (self::CHECKLIST as $index => $item) {
                $hasil = $data['hasil'][$index] ?? 'baik';
                $detail = $inspection->details()->create([
                    'item_checklist' => $item,
                    'hasil' => $hasil,
                    'keterangan' => $data['keterangan'][$index] ?? null,
                ]);

                if ($hasil === 'tidak_laik') {
                    $worst = 'tidak_laik';
                } elseif ($hasil === 'cacat_minor' && $worst !== 'tidak_laik') {
                    $worst = 'cacat_minor';
                }

                if (in_array($hasil, ['cacat_minor', 'tidak_laik'], true)) {
                    $existing = Ticket::query()
                        ->where('aset_id', $asset->id)
                        ->whereNotIn('status_tiket', ['closed', 'rejected'])
                        ->where('judul_keluhan', 'like', '%'.$item.'%')
                        ->first();

                    if (! $existing) {
                        $ticket = $this->tickets->create($user, $asset, [
                            'sumber_tiket' => 'inspeksi_rutin',
                            'judul_keluhan' => 'Inspeksi rutin: '.$item,
                            'deskripsi_temuan' => 'Temuan inspeksi shift '.$data['shift'].' pada '.$asset->kode_sarpras.': '.$item.' berstatus '.$hasil.'.'
                                .(filled($data['keterangan'][$index] ?? null) ? ' Catatan: '.$data['keterangan'][$index] : ''),
                            'lokasi_temuan' => $data['lokasi'] ?? ($asset->unitInduk?->nama_unit ?? '-'),
                            'urgensi' => $hasil === 'tidak_laik' ? 'critical' : 'medium',
                            'dampak_operasi' => $hasil === 'tidak_laik' ? 'tidak_laik_operasi' : 'normal',
                        ]);

                        $detail->forceFill(['ticket_id' => $ticket->id])->save();
                        $createdTickets[] = $ticket->nomor_tiket;
                    }
                }
            }

            $hasActiveTickets = $this->tickets->activeTicketFor($asset) !== null;
            if ($asset->status_kondisi !== 'afkir' && in_array($worst, ['cacat_minor', 'tidak_laik'], true)) {
                $asset->forceFill([
                    'status_kondisi' => $worst === 'tidak_laik' || $asset->status_kondisi === 'butuh_perbaikan' ? 'butuh_perbaikan' : 'cacat_minor',
                ])->save();
            } elseif ($asset->status_kondisi !== 'afkir' && ! $hasActiveTickets) {
                $asset->forceFill(['status_kondisi' => 'bagus'])->save();
            }

            return ['inspection' => $inspection, 'tickets' => $createdTickets];
        });

        $message = "Inspeksi {$result['inspection']->nomor_inspeksi} tersimpan.";

        if ($result['tickets']) {
            $message .= ' Tiket otomatis dibuat: '.implode(', ', $result['tickets']).'.';
        }

        return redirect()->route('inspeksi.show', $result['inspection'])->with('status', $message);
    }

    public function show(Request $request, InspeksiRutin $inspeksi): View
    {
        $inspeksi->load(['aset.unitInduk', 'tka', 'details.ticket']);
        $user = $request->user();

        $allowed = $user->role === 'manajemen'
            || (int) $inspeksi->tka_id === (int) $user->id
            || ($user->role === 'admin' && (int) $inspeksi->aset?->unit_induk_id === (int) $user->unit_kerja_id);

        abort_unless($allowed, 403);

        return view('inspeksi.show', [
            'inspection' => $inspeksi,
        ]);
    }

    public function teknisi(Request $request): array
    {
        return User::query()
            ->where('role', 'tka')
            ->where('is_active', true)
            ->where('unit_kerja_id', $request->user()->unit_kerja_id)
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'nipp'])
            ->toArray();
    }
}
