<?php

namespace App\Services;

use App\Models\AsetSarpras;
use App\Models\KategoriSarpras;
use App\Models\Ticket;
use App\Models\TicketLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public function assets(User $user): Builder
    {
        return AsetSarpras::query()->when(
            ! $user->hasAllUnitsAccess(),
            fn (Builder $q) => $q->where('unit_induk_id', $user->unit_kerja_id),
        );
    }

    public function tickets(User $user): Builder
    {
        return Ticket::query()->when(
            ! $user->hasAllUnitsAccess(),
            fn (Builder $q) => $q->whereHas('aset', fn (Builder $a) => $a->where('unit_induk_id', $user->unit_kerja_id)),
        )->when($user->role === 'tka', fn (Builder $q) => $q->where('teknisi_id', $user->id));
    }

    /**
     * @return array<int, array{nama: string, total: int, bagus: int, perlu: int, kesiapan: float}>
     */
    public function readinessPerKategori(User $user): array
    {
        $rows = $this->assets($user)
            ->select([
                'kategori_id',
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN status_kondisi = 'bagus' THEN 1 ELSE 0 END) as bagus"),
                DB::raw("SUM(CASE WHEN status_kondisi IN ('cacat_minor','butuh_perbaikan','dalam_perbaikan') THEN 1 ELSE 0 END) as perlu"),
                DB::raw("SUM(CASE WHEN status_kondisi = 'afkir' THEN 1 ELSE 0 END) as afkir"),
            ])
            ->groupBy('kategori_id')
            ->get();

        $names = KategoriSarpras::query()->pluck('nama_kategori', 'id');

        return $rows
            ->map(function ($row) use ($names) {
                $total = (int) $row->total;

                return [
                    'nama' => $names[$row->kategori_id] ?? 'Tanpa kategori',
                    'total' => $total,
                    'bagus' => (int) $row->bagus,
                    'perlu' => (int) $row->perlu,
                    'afkir' => (int) $row->afkir,
                    'kesiapan' => $total > 0 ? round(((int) $row->bagus / $total) * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();
    }

    /**
     * Kesiapan operasi per rangkaian (hanya aset yang punya kode rangkaian).
     *
     * @return array<int, array{rangkaian: string, total: int, bagus: int, kesiapan: float}>
     */
    public function readinessPerRangkaian(User $user): array
    {
        return $this->assets($user)
            ->whereNotNull('kode_rangkaian')
            ->where('kode_rangkaian', '!=', '')
            ->select([
                'kode_rangkaian',
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN status_kondisi = 'bagus' THEN 1 ELSE 0 END) as bagus"),
            ])
            ->groupBy('kode_rangkaian')
            ->orderBy('kode_rangkaian')
            ->get()
            ->map(function ($row) {
                $total = (int) $row->total;

                return [
                    'rangkaian' => (string) $row->kode_rangkaian,
                    'total' => $total,
                    'bagus' => (int) $row->bagus,
                    'kesiapan' => $total > 0 ? round(((int) $row->bagus / $total) * 100, 1) : 0.0,
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array{komponen: string, jumlah: int, aktif: int}>
     */
    public function ticketsPerKomponen(User $user): array
    {
        return $this->tickets($user)
            ->select([
                'komponen',
                DB::raw('COUNT(*) as jumlah'),
                DB::raw("SUM(CASE WHEN status_tiket != 'closed' THEN 1 ELSE 0 END) as aktif"),
            ])
            ->groupBy('komponen')
            ->orderByDesc('jumlah')
            ->get()
            ->map(fn (Ticket $row) => [
                'komponen' => $row->komponen ?: 'Tanpa komponen',
                'jumlah' => (int) $row->jumlah,
                'aktif' => (int) $row->aktif,
            ])
            ->all();
    }

    /**
     * @return array{labels: array<int, string>, masuk: array<int, int>, selesai: array<int, int>}
     */
    public function monthlyTrend(User $user, int $months = 6): array
    {
        $start = now()->startOfMonth()->subMonths($months - 1);

        $created = $this->tickets($user)
            ->where('created_at', '>=', $start)
            ->get(['created_at'])
            ->groupBy(fn (Ticket $ticket) => $ticket->created_at->format('Y-m'))
            ->map->count();

        $closed = $this->tickets($user)
            ->whereNotNull('waktu_closed')
            ->where('waktu_closed', '>=', $start)
            ->get(['waktu_closed'])
            ->groupBy(fn (Ticket $ticket) => $ticket->waktu_closed->format('Y-m'))
            ->map->count();

        $labels = [];
        $masuk = [];
        $selesai = [];

        for ($i = 0; $i < $months; $i++) {
            $month = (clone $start)->addMonths($i);
            $key = $month->format('Y-m');

            $labels[] = $month->locale('id')->translatedFormat('M Y');
            $masuk[] = (int) ($created[$key] ?? 0);
            $selesai[] = (int) ($closed[$key] ?? 0);
        }

        return ['labels' => $labels, 'masuk' => $masuk, 'selesai' => $selesai];
    }

    /**
     * @return array<int, array{kode: string, nama: string, rangkaian: ?string, jumlah: int, aktif: int}>
     */
    public function topAssets(User $user, int $limit = 10): array
    {
        return $this->tickets($user)
            ->select(['aset_id', DB::raw('COUNT(*) as jumlah'), DB::raw("SUM(CASE WHEN status_tiket != 'closed' THEN 1 ELSE 0 END) as aktif")])
            ->groupBy('aset_id')
            ->orderByDesc('jumlah')
            ->limit($limit)
            ->with('aset:id,kode_sarpras,nama_aset,kode_rangkaian')
            ->get()
            ->map(fn (Ticket $row) => [
                'kode' => $row->aset?->kode_sarpras ?? '-',
                'nama' => $row->aset?->nama_aset ?? '-',
                'rangkaian' => $row->aset?->kode_rangkaian,
                'jumlah' => (int) $row->jumlah,
                'aktif' => (int) $row->aktif,
            ])
            ->all();
    }

    /**
     * Tiket yang tertahan dengan alasan pending.
     *
     * @return array<int, array<string, mixed>>
     */
    public function pendingTickets(User $user, int $limit = 20): array
    {
        $tickets = $this->tickets($user)
            ->where('status_tiket', 'pending')
            ->with([
                'aset:id,kode_sarpras,nama_aset,unit_induk_id',
                'aset.unitInduk:id,nama_unit',
                'teknisi:id,nama_lengkap',
            ])
            ->orderByDesc('updated_at')
            ->limit($limit)
            ->get();

        if ($tickets->isEmpty()) {
            return [];
        }

        $sejak = TicketLog::query()
            ->whereIn('ticket_id', $tickets->pluck('id'))
            ->whereIn('status_sesudah', ['pending', 'pending_part'])
            ->selectRaw('ticket_id, MAX(created_at) as waktu')
            ->groupBy('ticket_id')
            ->pluck('waktu', 'ticket_id');

        return $tickets->map(function (Ticket $ticket) use ($sejak) {
            $since = $sejak[$ticket->id] ?? $ticket->waktu_mulai_kerja ?? $ticket->created_at;
            $since = Carbon::parse($since);

            $totalJam = (int) floor($since->diffInMinutes(now()) / 60);
            $hari = intdiv($totalJam, 24);
            $jam = $totalJam % 24;

            return [
                'id' => $ticket->id,
                'nomor_tiket' => $ticket->nomor_tiket,
                'kode_sarpras' => $ticket->aset?->kode_sarpras,
                'nama_aset' => $ticket->aset?->nama_aset,
                'keterangan' => $ticket->keterangan_pending,
                'unit' => $ticket->aset?->unitInduk?->nama_unit,
                'teknisi' => $ticket->teknisi?->nama_lengkap,
                'sejak' => $since->format('Y-m-d H:i'),
                'hari' => $hari,
                'jam' => $jam,
                'durasi' => $hari > 0 ? "{$hari} hari {$jam} jam" : "{$jam} jam",
                'total_jam' => $totalJam,
            ];
        })->all();
    }

    public function pendingCount(User $user): int
    {
        return $this->tickets($user)->where('status_tiket', 'pending')->count();
    }

    /**
     * @return array{akhir: float, dari_lapor: float, sampel: int, tercepat_jam: float, terlama_jam: float}
     */
    public function mttr(User $user): array
    {
        $resolved = $this->tickets($user)
            ->where('status_tiket', 'closed')
            ->whereNotNull('waktu_closed')
            ->whereNotNull('waktu_mulai_kerja')
            ->get(['waktu_mulai_kerja', 'waktu_closed', 'created_at']);

        if ($resolved->isEmpty()) {
            return ['akhir' => 0.0, 'dari_lapor' => 0.0, 'sampel' => 0, 'tercepat_jam' => 0.0, 'terlama_jam' => 0.0];
        }

        $durasiKerja = $resolved->map(fn (Ticket $t) => $t->waktu_mulai_kerja->diffInMinutes($t->waktu_closed) / 60);
        $durasiTotal = $resolved->map(fn (Ticket $t) => $t->created_at->diffInMinutes($t->waktu_closed) / 60);

        return [
            'akhir' => round($durasiKerja->avg(), 2),
            'dari_lapor' => round($durasiTotal->avg(), 2),
            'sampel' => $resolved->count(),
            'tercepat_jam' => round($durasiKerja->min(), 2),
            'terlama_jam' => round($durasiKerja->max(), 2),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(User $user): array
    {
        $assets = $this->assets($user);
        $totalAssets = (clone $assets)->count();
        $readyAssets = (clone $assets)->where('status_kondisi', 'bagus')->count();
        $tickets = $this->tickets($user);

        return [
            'total_aset' => $totalAssets,
            'aset_bagus' => $readyAssets,
            'aset_perlu' => (clone $assets)->whereIn('status_kondisi', ['cacat_minor', 'butuh_perbaikan', 'dalam_perbaikan'])->count(),
            'aset_afkir' => (clone $assets)->where('status_kondisi', 'afkir')->count(),
            'kesiapan_total' => $totalAssets > 0 ? round(($readyAssets / $totalAssets) * 100, 1) : 0.0,
            'tiket_total' => (clone $tickets)->count(),
            'tiket_aktif' => (clone $tickets)->where('status_tiket', '!=', 'closed')->count(),
            'tiket_critical_aktif' => (clone $tickets)->where('status_tiket', '!=', 'closed')->where('urgensi', 'critical')->count(),
            'tiket_eskalasi' => (clone $tickets)->where('is_escalated', true)->count(),
            'tiket_closed' => (clone $tickets)->where('status_tiket', 'closed')->count(),
            'sla_terlampaui' => (clone $tickets)
                ->where('status_tiket', '!=', 'closed')
                ->whereNotNull('batas_sla')
                ->where('batas_sla', '<', now())
                ->count(),
            'periode' => now()->locale('id')->translatedFormat('F Y'),
            'dibuat_pada' => Carbon::now()->locale('id')->translatedFormat('d F Y H:i'),
        ];
    }
}
