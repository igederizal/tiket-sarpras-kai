<?php

namespace App\Http\Controllers;

use App\Exports\LaporanMultiSheet;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function __construct(private readonly AnalyticsService $analytics) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('reports.index', [
            'user' => $user,
            'summary' => $this->analytics->summary($user),
            'readinessKategori' => $this->analytics->readinessPerKategori($user),
            'ticketsPerKomponen' => $this->analytics->ticketsPerKomponen($user),
            'mttr' => $this->analytics->mttr($user),
        ]);
    }

    public function exportExcel(Request $request)
    {
        $user = $request->user();
        $filters = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
            'status' => ['nullable', 'in:open,pending,on_progress,closed'],
        ]);

        return Excel::download(
            new LaporanMultiSheet($user, $filters),
            'laporan-sarpras-kai-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function exportPdf(Request $request)
    {
        $user = $request->user();
        $filters = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
            'status' => ['nullable', 'in:open,pending,on_progress,closed'],
        ]);

        $summary = $this->analytics->summary($user);
        $readinessKategori = $this->analytics->readinessPerKategori($user);
        $readinessRangkaian = $this->analytics->readinessPerRangkaian($user);
        $mttr = $this->analytics->mttr($user);
        $topAssets = $this->analytics->topAssets($user);

        $criticalTickets = Ticket::query()
            ->with(['aset.kategori:id,nama_kategori', 'aset.unitInduk:id,nama_unit', 'teknisi:id,nama_lengkap', 'pelapor:id,nama_lengkap'])
            ->when(! $user->hasAllUnitsAccess(), fn (Builder $q) => $q->whereHas('aset', fn (Builder $a) => $a->where('unit_induk_id', $user->unit_kerja_id)))
            ->when(! empty($filters['dari']), fn (Builder $q) => $q->whereDate('created_at', '>=', $filters['dari']))
            ->when(! empty($filters['sampai']), fn (Builder $q) => $q->whereDate('created_at', '<=', $filters['sampai']))
            ->when(! empty($filters['status']), fn (Builder $q) => $q->where('status_tiket', $filters['status']))
            ->where(fn (Builder $q) => $q->where('urgensi', 'critical')->orWhere('is_escalated', true))
            ->where('status_tiket', '!=', 'closed')
            ->latest('id')
            ->limit(25)
            ->get();

        $signer = $user->role === 'management' ? $user : User::query()
            ->where('role', 'management')
            ->where('is_active', true)
            ->where(fn (Builder $q) => $q->where('unit_kerja_id', $user->unit_kerja_id)->orWhereHas('unitKerja', fn (Builder $u) => $u->where('tipe_unit', 'pusat')))
            ->first();

        $pdf = Pdf::loadView('reports.pdf.laporan', [
            'user' => $user,
            'summary' => $summary,
            'readinessKategori' => $readinessKategori,
            'readinessRangkaian' => $readinessRangkaian,
            'mttr' => $mttr,
            'topAssets' => $topAssets,
            'criticalTickets' => $criticalTickets,
            'signer' => $signer,
            'generatedAt' => now()->locale('id')->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('laporan-eksekutif-sarpras-kai-'.now()->format('Ymd-His').'.pdf');
    }
}
