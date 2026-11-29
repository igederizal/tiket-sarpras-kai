<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketStatusRequest;
use App\Models\AsetSarpras;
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

        $query = Ticket::query()->with(['aset:id,kode_sarpras,nama_aset,unit_induk_id', 'aset.unitInduk:id,nama_unit', 'teknisi:id,nama_lengkap'])
            ->when($active === 'aktif', fn ($q) => $q->whereNotIn('status_tiket', ['closed', 'rejected']))
            ->when($active === 'selesai', fn ($q) => $q->whereIn('status_tiket', ['closed', 'rejected']))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->string('q')->toString();
                $q->where(fn ($inner) => $inner
                    ->where('nomor_tiket', 'like', "%{$term}%")
                    ->orWhere('judul_keluhan', 'like', "%{$term}%")
                    ->orWhereHas('aset', fn ($a) => $a->where('kode_sarpras', 'like', "%{$term}%")));
            })
            ->when($user->role === 'tka', fn ($q) => $q->where('teknisi_id', $user->id))
            ->when($user->role === 'admin', fn ($q) => $q->whereHas('aset', fn ($a) => $a->where('unit_induk_id', $user->unit_kerja_id)))
            ->latest('id');

        return view('tickets.index', [
            'tickets' => $query->paginate(20)->withQueryString(),
            'active' => $active,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $asset = null;

        if ($request->filled('aset')) {
            $asset = $this->findAccessibleAsset($request->string('aset')->toString(), $user);
        }

        return view('tickets.create', [
            'user' => $user,
            'asset' => $asset,
            'activeTicket' => $asset ? $this->tickets->activeTicketFor($asset) : null,
        ]);
    }

    public function store(StoreTicketRequest $request): RedirectResponse
    {
        $asset = $this->findAccessibleAsset($request->string('aset_id')->toString(), $request->user());

        if ($this->tickets->activeTicketFor($asset) && ! $request->boolean('konfirmasi_duplikat')) {
            throw ValidationException::withMessages([
                'konfirmasi_duplikat' => 'Aset memiliki tiket aktif. Konfirmasi untuk membuat tiket tambahan.',
            ]);
        }

        $ticket = $this->tickets->create(
            $request->user(),
            $asset,
            $request->validated(),
            $request->file('foto_awal'),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'redirect' => route('tickets.show', $ticket),
                'nomor_tiket' => $ticket->nomor_tiket,
            ], 201);
        }

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('status', "Tiket {$ticket->nomor_tiket} dibuat.");
    }

    public function show(Request $request, Ticket $ticket): View
    {
        $this->authorizeTicket($request, $ticket);

        $ticket->load([
            'aset.kategori',
            'aset.unitInduk',
            'pelapor:id,nama_lengkap,nipp',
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
                ->where('id', '!=', $request->user()->id)
                ->where('unit_kerja_id', $ticket->aset->unit_induk_id)
                ->orderBy('nama_lengkap')
                ->get(['id', 'nama_lengkap', 'nipp']),
            'canUpdate' => $this->canUpdate($request->user(), $ticket),
            'availableTransitions' => $this->canUpdate($request->user(), $ticket)
                ? $this->tickets->availableTransitions($request->user(), $ticket) : [],
        ]);
    }

    public function updateStatus(UpdateTicketStatusRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeTicket($request, $ticket);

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

        return response()->json([
            'aset' => [
                'id' => $asset->id,
                'kode_sarpras' => $asset->kode_sarpras,
                'nama_aset' => $asset->nama_aset,
                'status_kondisi' => $asset->status_kondisi,
                'unit' => $asset->unitInduk?->nama_unit,
            ],
            'duplikat' => $active !== null,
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
            ->when($user->role !== 'manajemen', fn ($q) => $q->where('unit_induk_id', $user->unit_kerja_id))
            ->first();

        if (! $asset) {
            abort(404, 'Aset tidak ditemukan atau di luar unit kerja Anda.');
        }

        return $asset;
    }

    private function authorizeTicket(Request $request, Ticket $ticket): void
    {
        $user = $request->user();

        if ($user->role === 'manajemen') {
            return;
        }

        if ($user->role === 'tka') {
            $isAssignee = (int) $ticket->teknisi_id === $user->id;
            $isReporter = (int) $ticket->pelapor_id === $user->id;
            $hasHandover = $ticket->handovers()
                ->where('ke_teknisi_id', $user->id)
                ->where('status_handover', 'menunggu_terima')
                ->exists();

            abort_unless(
                $isAssignee || $isReporter || $hasHandover,
                403,
                'Tiket ini bukan bagian dari tugas Anda.'
            );

            return;
        }

        abort_unless((int) $ticket->aset->unit_induk_id === (int) $user->unit_kerja_id, 403, 'Tiket di luar unit kerja Anda.');
    }

    private function canUpdate(User $user, Ticket $ticket): bool
    {
        if (in_array($ticket->status_tiket, ['closed', 'rejected'], true)) {
            return false;
        }

        if ($user->role === 'tka') {
            return (int) $ticket->teknisi_id === $user->id;
        }

        if ($user->role === 'manajemen') {
            return true;
        }

        return $user->role === 'admin'
            && (int) $ticket->aset->unit_induk_id === (int) $user->unit_kerja_id;
    }
}
