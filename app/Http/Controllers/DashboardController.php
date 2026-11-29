<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\AnalyticsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly AnalyticsService $analytics)
    {
    }

    public function __invoke(Request $request): View
    {
        $user = $request->user();

        if ($user->role === 'manajemen') {
            return $this->executive($request);
        }

        $stats = [
            'aktif' => $this->analytics->tickets($user)->whereNotIn('status_tiket', ['closed', 'rejected'])->count(),
            'critical' => $this->analytics->tickets($user)->whereNotIn('status_tiket', ['closed', 'rejected'])->where('urgensi', 'critical')->count(),
            'resolved' => $this->analytics->tickets($user)->where('status_tiket', 'resolved')->count(),
            'aset' => $this->analytics->assets($user)->count(),
            'butuh_perbaikan' => $this->analytics->assets($user)->whereIn('status_kondisi', ['butuh_perbaikan', 'dalam_perbaikan'])->count(),
            'inspeksi_hari_ini' => \App\Models\InspeksiRutin::query()
                ->when($user->role === 'tka', fn (Builder $q) => $q->where('tka_id', $user->id))
                ->whereDate('tanggal_inspeksi', today())
                ->count(),
        ];

        $tickets = $this->analytics->tickets($user)
            ->with(['aset:id,kode_sarpras,nama_aset', 'teknisi:id,nama_lengkap'])
            ->whereNotIn('status_tiket', ['closed', 'rejected'])
            ->orderByRaw("CASE urgensi WHEN 'critical' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->latest('id')
            ->limit(8)
            ->get();

        return view('dashboard', ['stats' => $stats, 'tickets' => $tickets, 'user' => $user]);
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
            'pendingParts' => $this->analytics->pendingPartTickets($user),
            'pendingCount' => $this->analytics->pendingPartCount($user),
            'kritis' => Ticket::query()
                ->with(['aset:id,kode_sarpras,nama_aset', 'teknisi:id,nama_lengkap'])
                ->when($user->role !== 'manajemen', fn (Builder $q) => $q->whereHas('aset', fn (Builder $a) => $a->where('unit_induk_id', $user->unit_kerja_id)))
                ->whereNotIn('status_tiket', ['closed', 'rejected'])
                ->where(fn (Builder $q) => $q->where('urgensi', 'critical')->orWhere('is_escalated', true))
                ->latest('id')
                ->limit(10)
                ->get(),
        ]);
    }
}
