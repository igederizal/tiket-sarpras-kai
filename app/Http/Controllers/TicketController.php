<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketStatusRequest;
use App\Models\AsetSarpras;
use App\Models\FormasiKereta;
use App\Models\KeretaApi;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(private readonly TicketService $tickets) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $active = $request->string('status', 'aktif')->toString();

        $baseQuery = Ticket::query()
            ->inUserUnits($user)
            ->when($user->role === 'tka', fn ($q) => $q->where('teknisi_id', $user->id));

        $komponenOptions = array_values(array_unique(array_merge(
            array_values(array_diff(Ticket::KOMPONEN_OPTIONS, ['Lainnya'])),
            (clone $baseQuery)
                ->whereNotNull('komponen')
                ->where('komponen', '!=', '')
                ->distinct()
                ->orderBy('komponen')
                ->pluck('komponen')
                ->all(),
        )));

        $query = (clone $baseQuery)
            ->with(['aset:id,kode_sarpras,nama_aset,unit_induk_id', 'aset.unitInduk:id,nama_unit', 'teknisi:id,nama_lengkap'])
            ->when($active === 'aktif', fn ($q) => $q->where('status_tiket', '!=', 'closed'))
            ->when($active === 'selesai', fn ($q) => $q->where('status_tiket', 'closed'))
            ->when(in_array($active, ['open', 'pending', 'on_progress'], true), fn ($q) => $q->where('status_tiket', $active))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->string('q')->toString();
                $q->where(fn ($inner) => $inner
                    ->where('nomor_tiket', 'like', "%{$term}%")
                    ->orWhere('judul_keluhan', 'like', "%{$term}%")
                    ->orWhere('komponen', 'like', "%{$term}%")
                    ->orWhereHas('aset', fn ($a) => $a->where('kode_sarpras', 'like', "%{$term}%")));
            })
            ->when($request->filled('komponen'), fn ($q) => $q->where('komponen', $request->string('komponen')->toString()))
            ->latest('id');

        return view('tickets.index', [
            'tickets' => $query->paginate(20)->withQueryString(),
            'active' => $active,
            'komponenOptions' => $komponenOptions,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $asset = null;

        if ($request->filled('aset')) {
            $asset = $this->findAccessibleAsset($request->string('aset')->toString(), $user);
        }

        $trains = KeretaApi::query()
            ->orderBy('nomor_ka')
            ->get(['id', 'nomor_ka', 'nama_ka']);

        return view('tickets.create', [
            'user' => $user,
            'asset' => $asset,
            'activeTicket' => $asset ? $this->tickets->activeTicketFor($asset) : null,
            'trains' => $trains,
        ]);
    }

    public function store(StoreTicketRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $train = null;
        $asset = null;
        $serial = trim((string) ($data['nomor_sarana'] ?? ''));
        $komponen = $data['komponen'] === 'Lainnya'
            ? trim((string) ($data['komponen_lainnya'] ?? ''))
            : $data['komponen'];

        if (! empty($data['kereta_api_id']) && empty($data['sarana_manual'])) {
            $train = KeretaApi::query()->findOrFail($data['kereta_api_id']);
            $formation = FormasiKereta::query()->with('aset')
                ->where('kereta_api_id', $train->id)
                ->whereNull('berlaku_sampai')
                ->whereHas('aset', fn ($query) => $query->where('kode_sarpras', $serial))
                ->firstOrFail();
            $asset = $formation->aset;
            abort_unless($this->assetAccessibleTo($asset, $request->user()), 403);
        } elseif (! empty($data['aset_id'])) {
            $asset = $this->findAccessibleAsset($data['aset_id'], $request->user());
            $serial = $serial ?: $asset->kode_sarpras;
        } elseif (empty($data['sarana_manual']) || $serial === '') {
            throw ValidationException::withMessages(['nomor_sarana' => 'Pilih aset atau isi nomor sarana manual.']);
        }

        if ($asset && $this->tickets->activeTicketFor($asset) && ! $request->boolean('konfirmasi_duplikat')) {
            throw ValidationException::withMessages([
                'konfirmasi_duplikat' => 'Aset memiliki tiket aktif. Konfirmasi untuk membuat tiket tambahan.',
            ]);
        }

        $ticket = $this->tickets->create(
            $request->user(),
            $asset,
            [...$data, 'komponen' => $komponen, 'nomor_ka' => $train?->nomor_ka, 'nama_ka' => $train?->nama_ka, 'nomor_sarana' => $serial],
            $request->file('foto_awal'),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'redirect' => route('tickets.index'),
                'nomor_tiket' => $ticket->nomor_tiket,
            ], 201);
        }

        return redirect()
            ->route('tickets.index')
            ->with('status', "Tiket {$ticket->nomor_tiket} dibuat.");
    }

    public function trainAssets(KeretaApi $keretaApi): JsonResponse
    {
        return response()->json($keretaApi->formasi()
            ->whereNull('berlaku_sampai')
            ->with('aset:id,kode_sarpras,nama_aset')
            ->orderBy('posisi')
            ->get()
            ->map(fn (FormasiKereta $formation) => ['kode_sarpras' => $formation->aset->kode_sarpras, 'nama_aset' => $formation->aset->nama_aset]));
    }

    public function show(Request $request, Ticket $ticket): View
    {
        $this->authorizeTicket($request, $ticket);

        $ticket->load([
            'aset.kategori',
            'aset.unitInduk',
            'pelapor:id,nama_lengkap,nipp,unit_kerja_id',
            'teknisi:id,nama_lengkap,nipp',
            'adminVerifikator:id,nama_lengkap',
            'logs.user:id,nama_lengkap,nipp',
            'handovers.dariTeknisi:id,nama_lengkap',
            'handovers.keTeknisi:id,nama_lengkap',
        ]);

        return view('tickets.show', [
            'ticket' => $ticket,
            'activeTicket' => $this->tickets->activeTicketFor($ticket->aset, $ticket->id),
            'teknisiList' => User::query()
                ->where('role', 'tka')
                ->where('is_active', true)
                ->whereKeyNot($request->user()->id)
                ->where('unit_kerja_id', $ticket->aset?->unit_induk_id ?? $ticket->pelapor?->unit_kerja_id)
                ->orderBy('nama_lengkap')
                ->get(['id', 'nama_lengkap', 'nipp']),
            'canUpdate' => $this->canUpdate($request->user(), $ticket),
            'availableTransitions' => $this->canUpdate($request->user(), $ticket)
                ? $this->tickets->availableTransitions($request->user(), $ticket) : [],
            'canClaim' => $request->user()->role === 'tka'
                && $ticket->status_tiket === 'open'
                && $ticket->teknisi_id === null,
            'canAssign' => $request->user()->role === 'kupt'
                && $ticket->status_tiket === 'open',
            'canTakeover' => $request->user()->role === 'kupt' && $ticket->status_tiket !== 'closed' && (int) $ticket->teknisi_id !== (int) $request->user()->id,
            'canReopen' => in_array($request->user()->role, ['kupt', 'admin'], true)
                && $ticket->status_tiket === 'closed',
        ]);
    }

    public function updateStatus(UpdateTicketStatusRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeTicket($request, $ticket);

        if ($request->string('status_tiket')->toString() === 'closed') {
            abort_unless($this->canClose($request->user(), $ticket), 403);
        }

        $this->tickets->transition(
            $request->user(),
            $ticket,
            $request->string('status_tiket')->toString(),
            $request->validated(),
            $request->file('foto_akhir'),
        );

        return redirect()->route('tickets.show', $ticket)->with('status', 'Status tiket diperbarui.');
    }

    public function handover(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeTicket($request, $ticket);

        $data = $request->validate([
            'ke_teknisi_id' => ['required', 'exists:users,id'],
            'progres_terakhir' => ['required', 'string', 'max:2000'],
        ]);

        $data['ke_teknisi_id'] = User::query()
            ->whereKey($data['ke_teknisi_id'])
            ->where('role', 'tka')
            ->where('is_active', true)
            ->value('id');

        if (! $data['ke_teknisi_id']) {
            return back()->withErrors(['ke_teknisi_id' => 'Teknisi tujuan tidak valid.']);
        }

        $this->tickets->handover($request->user(), $ticket, (int) $data['ke_teknisi_id'], $data['progres_terakhir']);

        return redirect()->route('tickets.show', $ticket)->with('status', 'Tiket diserahkan ke teknisi berikutnya.');
    }

    public function claim(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->tickets->claim($request->user(), $ticket);

        return back()->with('status', 'Tiket berhasil diambil.');
    }

    public function takeover(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->tickets->takeover($request->user(), $ticket);

        return back()->with('status', 'Tiket berhasil diambil alih.');
    }

    public function assign(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate(['teknisi_id' => ['required', 'exists:users,id']]);
        $technician = User::query()->whereKey($data['teknisi_id'])->where('role', 'tka')->where('is_active', true)->firstOrFail();
        $this->tickets->assign($request->user(), $ticket, $technician);

        return back()->with('status', 'Tiket berhasil ditugaskan.');
    }

    public function reopen(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate(['alasan_pembukaan' => ['required', 'string', 'max:2000']]);
        $this->authorizeTicket($request, $ticket);
        $this->tickets->reopen($request->user(), $ticket, $data['alasan_pembukaan']);

        return back()->with('status', 'Tiket dibuka kembali.');
    }

    public function acceptHandover(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeTicket($request, $ticket);
        $this->tickets->acceptLatestHandover($request->user(), $ticket);

        return redirect()->route('tickets.show', $ticket)->with('status', 'Serah terima diterima.');
    }

    public function checkActive(Request $request): JsonResponse
    {
        $asset = $this->findAccessibleAsset($request->string('kode_sarpras')->toString(), $request->user());
        $active = $this->tickets->activeTicketFor($asset);
        $activeTickets = Ticket::query()->where('aset_id', $asset->id)->where('status_tiket', '!=', 'closed')->orderByDesc('id')->get();

        return response()->json([
            'aset' => [
                'id' => $asset->id,
                'kode_sarpras' => $asset->kode_sarpras,
                'nama_aset' => $asset->nama_aset,
                'status_kondisi' => $asset->status_kondisi,
                'unit' => $asset->unitInduk?->nama_unit,
            ],
            'duplikat' => $active !== null,
            'tickets' => $activeTickets->map(fn (Ticket $ticket) => [
                'nomor_tiket' => $ticket->nomor_tiket,
                'status_tiket' => $ticket->status_tiket,
                'komponen' => $ticket->komponen,
                'lokasi_temuan' => $ticket->lokasi_temuan,
                'judul_keluhan' => $ticket->judul_keluhan,
            ]),
            'ticket' => $active ? [
                'id' => $active->id,
                'nomor_tiket' => $active->nomor_tiket,
                'status_tiket' => $active->status_tiket,
                'judul_keluhan' => $active->judul_keluhan,
                'url' => route('tickets.show', $active),
            ] : null,
        ]);
    }

    public function uploadWatermarked(Request $request): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        $path = $data['file']->store('tickets/awal', 'public');

        return response()->json(['path' => $path, 'url' => Storage::disk('public')->url($path)]);
    }

    private function findAccessibleAsset(string $key, User $user): AsetSarpras
    {
        $validator = Validator::make(['aset_id' => $key], ['aset_id' => ['required', 'string', 'max:50']]);

        if ($validator->fails()) {
            abort(422, 'Kode sarpras tidak valid.');
        }

        $asset = AsetSarpras::query()
            ->with('unitInduk:id,nama_unit')
            ->where(fn ($q) => $q->where('kode_sarpras', $key)->orWhere('qr_token', $key))
            ->when(! $user->hasAllUnitsAccess(), fn ($q) => $q->where('unit_induk_id', $user->unit_kerja_id))
            ->first();

        if (! $asset) {
            abort(404, 'Aset tidak ditemukan atau di luar unit kerja Anda.');
        }

        return $asset;
    }

    private function assetAccessibleTo(AsetSarpras $asset, User $user): bool
    {
        return $user->hasAllUnitsAccess() || (int) $asset->unit_induk_id === (int) $user->unit_kerja_id;
    }

    private function authorizeTicket(Request $request, Ticket $ticket): void
    {
        $user = $request->user();

        if ($request->routeIs('tickets.claim') || $request->routeIs('tickets.assign') || $request->routeIs('tickets.reopen') || $request->routeIs('tickets.takeover')) {
            $this->assertTicketInUserUnit($user, $ticket);

            return;
        }

        if ($user->hasAllUnitsAccess()) {
            return;
        }

        $this->assertTicketInUserUnit($user, $ticket);

        if ($user->role === 'tka') {
            $isAssignee = (int) $ticket->teknisi_id === $user->id;
            $isReporter = (int) $ticket->pelapor_id === $user->id;
            $hasHandover = $ticket->handovers()
                ->where('ke_teknisi_id', $user->id)
                ->where('status_handover', 'menunggu_terima')
                ->exists();
            $canClaim = $ticket->status_tiket === 'open'
                && $ticket->teknisi_id === null
                && $user->is_active
                && $request->routeIs('tickets.show');

            abort_unless(
                $isAssignee || $isReporter || $hasHandover || $canClaim,
                403,
                'Tiket ini bukan bagian dari tugas Anda.'
            );

            return;
        }

    }

    private function assertTicketInUserUnit(User $user, Ticket $ticket): void
    {
        $unitId = $ticket->aset?->unit_induk_id ?? $ticket->pelapor?->unit_kerja_id;

        abort_unless((int) $unitId === (int) $user->unit_kerja_id, 403, 'Tiket di luar unit kerja Anda.');
    }

    private function canUpdate(User $user, Ticket $ticket): bool
    {
        if ($ticket->status_tiket === 'closed') {
            return false;
        }

        if ($ticket->status_tiket === 'open' && $ticket->teknisi_id === null && $user->role === 'kupt') {
            return false;
        }

        if (in_array($user->role, ['tka', 'kupt'], true)) {
            return (int) $ticket->teknisi_id === $user->id;
        }

        return false;
    }

    private function canClose(User $user, Ticket $ticket): bool
    {
        return in_array($user->role, ['tka', 'kupt'], true) && (int) $ticket->teknisi_id === (int) $user->id;
    }
}
