<?php

namespace App\Http\Controllers;

use App\Models\AsetSarpras;
use App\Models\DailyCheck;
use App\Models\DailyCheckItem;
use App\Models\KeretaApi;
use App\Models\Ticket;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\AnalyticsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly AnalyticsService $analytics) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();

        if ($user->role === 'management') {
            return $this->executive($request);
        }

        if ($user->role === 'admin') {
            return view('dashboard-admin', [
                'user' => $user,
                'roleCounts' => User::query()->selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role'),
                'unitCount' => UnitKerja::query()->count(),
                'trainCount' => KeretaApi::query()->count(),
                'assetCount' => AsetSarpras::query()->count(),
                'activeTicketCount' => Ticket::query()->where('status_tiket', '!=', 'closed')->count(),
                'attention' => [
                    'password' => User::query()->where('must_change_password', true)->count(),
                    'formation' => KeretaApi::query()->doesntHave('formasi')->count(),
                    'unit' => User::query()->whereNull('unit_kerja_id')->count(),
                ],
            ]);
        }

        $ticketQuery = $this->analytics->tickets($user);
        $statusCounts = [
            'open' => (clone $ticketQuery)->where('status_tiket', 'open')->count(),
            'on_progress' => (clone $ticketQuery)->where('status_tiket', 'on_progress')->count(),
            'pending' => (clone $ticketQuery)->where('status_tiket', 'pending')->count(),
        ];

        $dailyCheck = null;
        if (in_array($user->role, ['dc', 'kupt'], true)) {
            $checks = DailyCheck::query()->whereDate('tanggal', today())
                ->when($user->role === 'dc', fn ($q) => $q->where('user_id', $user->id))
                ->when($user->role === 'kupt', fn ($q) => $q->where('unit_kerja_id', $user->unit_kerja_id))
                ->with('items')
                ->get();
            $dailyCheck = [
                'rangkaian' => $checks->count(),
                'baik' => $checks->flatMap->items->where('hasil', 'baik')->count(),
                'temuan' => $checks->flatMap->items->where('hasil', 'temuan')->count(),
            ];
        }

        $dailyFindingCount = 0;
        $dailyTicketCount = 0;
        if ($user->role === 'dc') {
            $items = DailyCheckItem::query()
                ->where('hasil', 'temuan')
                ->whereHas('dailyCheck', fn ($q) => $q->where('user_id', $user->id)->whereDate('tanggal', today()))
                ->get();
            $dailyFindingCount = $items->count();
            $dailyTicketCount = $items->whereNotNull('ticket_id')->count();
        }

        return view('dashboard', [
            'user' => $user,
            'statusCounts' => $statusCounts,
            'closedToday' => (clone $ticketQuery)->where('status_tiket', 'closed')->whereDate('waktu_closed', today())->count(),
            'dailyCheck' => $dailyCheck,
            'dailyFindingCount' => $dailyFindingCount,
            'dailyTicketCount' => $dailyTicketCount,
            'tickets' => $this->activeTicketRows($user),
            'teknisiList' => $user->role === 'kupt'
                ? User::query()->where('role', 'tka')->where('is_active', true)
                    ->where('unit_kerja_id', $user->unit_kerja_id)
                    ->get(['id', 'nama_lengkap'])
                : collect(),
        ]);
    }

    /** Refresh endpoint untuk daftar tiket aktif. */
    public function activeTickets(Request $request): JsonResponse
    {
        return response()->json($this->activeTicketRows($request->user()));
    }

    /** @return Collection<int, array<string, mixed>> */
    private function activeTicketRows(User $user)
    {
        $query = Ticket::query()
            ->with(['aset:id,kode_sarpras,nama_aset,unit_induk_id', 'teknisi:id,nama_lengkap'])
            ->where('status_tiket', '!=', 'closed');

        if ($user->role === 'tka') {
            $query->where(function ($q) use ($user) {
                $q->where('teknisi_id', $user->id)
                    ->orWhere(function ($pool) use ($user) {
                        $pool->where('status_tiket', 'open')
                            ->whereNull('teknisi_id')
                            ->whereHas('aset', fn ($a) => $a->where('unit_induk_id', $user->unit_kerja_id));
                    });
            });
        } elseif (! $user->hasAllUnitsAccess()) {
            $query->whereHas('aset', fn ($a) => $a->where('unit_induk_id', $user->unit_kerja_id));
        }

        if ($user->role === 'dc') {
            return collect();
        }

        return $query
            ->orderByRaw("CASE status_tiket WHEN 'open' THEN 0 WHEN 'on_progress' THEN 1 ELSE 2 END")
            ->orderByRaw("CASE urgensi WHEN 'critical' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(fn (Ticket $ticket) => [
                'id' => $ticket->id,
                'nomor_tiket' => $ticket->nomor_tiket,
                'judul_keluhan' => $ticket->judul_keluhan,
                'status' => $ticket->status_tiket,
                'urgensi' => $ticket->urgensi,
                'nomor_ka' => $ticket->nomor_ka,
                'nama_ka' => $ticket->nama_ka,
                'nomor_sarana' => $ticket->nomor_sarana,
                'sarana' => $ticket->aset?->kode_sarpras,
                'teknisi' => $ticket->teknisi?->nama_lengkap ?? 'Belum ada teknisi',
                'sla' => $ticket->slaRemaining(),
                'can_claim' => $user->role === 'tka' && $ticket->status_tiket === 'open' && $ticket->teknisi_id === null,
                'can_assign' => $user->role === 'kupt' && $ticket->status_tiket === 'open',
                'url' => route('tickets.show', $ticket),
                'claim_url' => route('tickets.claim', $ticket),
                'assign_url' => route('tickets.assign', $ticket),
            ]);
    }

    private function executive(Request $request): View
    {
        $user = $request->user();

        return view('manajemen.dashboard', [
            'user' => $user,
            'summary' => $this->analytics->summary($user),
            'readinessKategori' => $this->analytics->readinessPerKategori($user),
            'readinessRangkaian' => $this->analytics->readinessPerRangkaian($user),
            'trend' => $this->analytics->monthlyTrend($user),
            'topAssets' => $this->analytics->topAssets($user),
            'mttr' => $this->analytics->mttr($user),
            'pendingTickets' => $this->analytics->pendingTickets($user),
            'pendingCount' => $this->analytics->pendingCount($user),
            'kritis' => Ticket::query()
                ->with(['aset:id,kode_sarpras,nama_aset', 'teknisi:id,nama_lengkap'])
                ->when(! $user->hasAllUnitsAccess(), fn (Builder $q) => $q->whereHas('aset', fn (Builder $a) => $a->where('unit_induk_id', $user->unit_kerja_id)))
                ->where('status_tiket', '!=', 'closed')
                ->where(fn (Builder $q) => $q->where('urgensi', 'critical')->orWhere('is_escalated', true))
                ->latest('id')
                ->limit(10)
                ->get(),
        ]);
    }
}
