@extends('layouts.app')

@section('title', 'Dashboard Eksekutif')

@section('content')
<div class="space-y-6">
    <section class="kai-hero px-6 py-8 sm:px-8 sm:py-9">
        <div class="relative z-[1] flex flex-wrap items-center justify-between gap-6">
            <div>
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide text-orange-200 backdrop-blur-sm">
                    <span class="size-2 rounded-full bg-kai-orange"></span>
                    PUSAT KENDALI EKSEKUTIF
                </div>
                <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-white sm:text-3xl lg:text-4xl">Dashboard Eksekutif</h1>
                <p class="mt-2 text-sm text-slate-200">{{ $user->unitKerja?->nama_unit ?? 'Seluruh Wilayah Daop' }} <span class="mx-1 text-white/40">/</span> Periode: {{ $summary['periode'] }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('reports.index') }}" class="kai-btn border border-white/25 bg-white/10 text-white backdrop-blur-sm hover:bg-white/20">Pusat Laporan</a>
                <a href="{{ route('reports.excel') }}" class="kai-btn bg-white font-bold text-kai-navy hover:bg-orange-50">Unduh Excel</a>
                <a href="{{ route('reports.pdf') }}" class="kai-btn kai-btn-primary">Unduh PDF</a>
            </div>
        </div>
    </section>

    {{-- Executive Summary Cards --}}
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-5">
        @foreach ([
            ['label' => 'Kesiapan Total', 'value' => $summary['kesiapan_total'].'%', 'accent' => true, 'sub' => 'Kesiapan operasi armada'],
            ['label' => 'Total Aset', 'value' => $summary['total_aset'], 'accent' => false, 'sub' => 'Inventaris terdata'],
            ['label' => 'Aset Perlu Perbaikan', 'value' => $summary['aset_perlu'], 'accent' => true, 'sub' => 'Butuh tindakan teknis'],
            ['label' => 'Tiket Aktif', 'value' => $summary['tiket_aktif'], 'accent' => false, 'sub' => 'Dalam proses pengerjaan'],
            ['label' => 'SLA Terlampaui', 'value' => $summary['sla_terlampaui'], 'accent' => $summary['sla_terlampaui'] > 0, 'sub' => 'Perlu eskalasi segera'],
        ] as $card)
            <div class="kai-stat-card {{ $card['accent'] ? 'accent' : '' }}">
                <p class="text-[11px] font-bold uppercase tracking-wider {{ $card['accent'] ? 'text-kai-orange-deep' : 'text-kai-muted' }}">{{ $card['label'] }}</p>
                <p class="mt-2 text-3xl font-extrabold tracking-tight {{ $card['accent'] ? 'text-kai-orange-deep' : 'text-kai-navy' }}">{{ $card['value'] }}</p>
                <p class="mt-1 text-[11px] text-kai-muted">{{ $card['sub'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Charts Section --}}
    <div
        data-kai-charts
        data-categories='@json($readinessKategori)'
        data-circuits='@json($readinessRangkaian)'
        data-trend='@json($trend)'
        class="grid gap-5 lg:grid-cols-2"
    >
        <section class="kai-card p-5 lg:col-span-2">
            <h2 class="kai-section-title text-base">Kesiapan Operasi per Kategori</h2>
            <p class="mt-0.5 mb-3 text-xs text-kai-muted">Komposisi aset siap operasi, perlu perbaikan, dan afkir.</p>
            <div class="h-64"><canvas id="chart-kategori"></canvas></div>
        </section>

        <section class="kai-card p-5">
            <h2 class="kai-section-title text-base">Kesiapan per Rangkaian</h2>
            <p class="mt-0.5 mb-3 text-xs text-kai-muted">Persentase aset bagus pada tiap kode rangkaian.</p>
            <div class="h-64"><canvas id="chart-rangkaian"></canvas></div>
        </section>

        <section class="kai-card p-5">
            <h2 class="kai-section-title text-base">Tren Tiket 6 Bulan Terakhir</h2>
            <p class="mt-0.5 mb-3 text-xs text-kai-muted">Perbandingan tiket masuk vs tiket terselesaikan (closed).</p>
            <div class="h-64"><canvas id="chart-trend"></canvas></div>
        </section>
    </div>

    {{-- MTTR & Breakdown --}}
    <div class="grid gap-5 lg:grid-cols-3">
        <section class="kai-card p-5">
            <h2 class="kai-section-title text-base">Waktu Pemulihan (MTTR)</h2>
            <p class="mt-0.5 text-xs text-kai-muted">Rata-rata waktu penyelesaian sejak teknisi mulai kerja.</p>
            <p class="mt-4 text-4xl font-extrabold text-kai-navy">{{ $mttr['akhir'] }} <span class="text-sm font-semibold text-kai-muted">Jam</span></p>
            <dl class="mt-4 space-y-2 divide-y divide-slate-100 text-xs">
                <div class="flex justify-between pt-2"><dt class="text-kai-muted">Dari laporan masuk</dt><dd class="font-bold text-kai-navy">{{ $mttr['dari_lapor'] }} jam</dd></div>
                <div class="flex justify-between pt-2"><dt class="text-kai-muted">Tercepat</dt><dd class="font-bold text-kai-navy">{{ $mttr['tercepat_jam'] }} jam</dd></div>
                <div class="flex justify-between pt-2"><dt class="text-kai-muted">Terlama</dt><dd class="font-bold text-kai-navy">{{ $mttr['terlama_jam'] }} jam</dd></div>
            </dl>
        </section>

        <section class="kai-card p-5 lg:col-span-2">
            <h2 class="kai-section-title text-base mb-3">Top 10 aset paling sering bermasalah</h2>
            <div class="kai-table-wrap">
                <table class="kai-table">
                    <thead>
                        <tr>
                            <th>Kode Sarpras</th>
                            <th>Nama Aset</th>
                            <th>Rangkaian</th>
                            <th class="text-right">Total Tiket</th>
                            <th class="text-right">Aktif</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($topAssets as $row)
                            <tr>
                                <td class="font-mono font-bold text-kai-navy">{{ $row['kode'] }}</td>
                                <td class="font-medium text-slate-800">{{ $row['nama'] }}</td>
                                <td>{{ $row['rangkaian'] ?? '-' }}</td>
                                <td class="text-right font-bold text-kai-navy">{{ $row['jumlah'] }}</td>
                                <td class="text-right {{ $row['aktif'] > 0 ? 'font-bold text-rose-600' : 'text-slate-400' }}">{{ $row['aktif'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-kai-muted">Belum ada data kerusakan aset.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    {{-- Pending Part Section --}}
    <section class="kai-card overflow-hidden">
        <header class="flex items-center justify-between border-b border-kai-line bg-slate-50/70 px-5 py-4">
            <div class="flex items-center gap-2">
                <span class="size-2 rounded-full bg-kai-orange"></span>
                <h2 class="kai-section-title text-base font-bold text-kai-navy">Daftar Tiket Tertahan Suku Cadang (Pending Part)</h2>
            </div>
            <span class="rounded-full bg-orange-100 px-2.5 py-0.5 text-xs font-bold text-orange-800">{{ $pendingCount }} tiket</span>
        </header>
        <div class="kai-table-wrap !border-0 !rounded-none !shadow-none">
            <table class="kai-table">
                <thead>
                    <tr>
                        <th>Nomor Tiket</th>
                        <th>Kode Sarpras</th>
                        <th>Keterangan Pending Part</th>
                        <th>Tertahan</th>
                        <th>Unit Kerja</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pendingParts as $part)
                        <tr>
                            <td class="font-mono font-bold text-kai-navy">
                                <a href="{{ route('tickets.show', $part['id']) }}" class="hover:text-kai-orange hover:underline">{{ $part['nomor_tiket'] }}</a>
                            </td>
                            <td class="font-mono text-slate-700">{{ $part['kode_sarpras'] }}</td>
                            <td class="text-slate-700">{{ \Illuminate\Support\Str::limit($part['keterangan'] ?? '-', 60) }}</td>
                            <td>
                                <span class="rounded-full bg-orange-50 px-2.5 py-0.5 text-xs font-bold text-orange-700 ring-1 ring-orange-200">{{ $part['durasi'] }}</span>
                            </td>
                            <td class="text-slate-600">{{ $part['unit'] ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-kai-muted">Tidak ada tiket tertahan suku cadang.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Temuan Kritis & Eskalasi Aktif --}}
    <section class="kai-card overflow-hidden">
        <header class="flex items-center justify-between border-b border-kai-line bg-slate-50/70 px-5 py-4">
            <div class="flex items-center gap-2">
                <span class="size-2 rounded-full bg-rose-500"></span>
                <h2 class="kai-section-title text-base font-bold text-kai-navy">Temuan Kritis &amp; Eskalasi Aktif</h2>
            </div>
            <a href="{{ route('tickets.index') }}" class="text-xs font-bold text-kai-orange hover:text-kai-orange-deep">Semua tiket</a>
        </header>
        <div class="divide-y divide-kai-line">
            @forelse ($kritis as $ticket)
                <a href="{{ route('tickets.show', $ticket) }}" class="flex items-start gap-3.5 px-5 py-4 transition-colors hover:bg-slate-50/80">
                    <span class="mt-0.5 shrink-0 rounded-md px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider
                        {{ $ticket->is_escalated ? 'bg-orange-100 text-orange-700 ring-1 ring-orange-200' : 'bg-rose-100 text-rose-700 ring-1 ring-rose-200' }}">
                        {{ $ticket->is_escalated ? 'Eskalasi' : 'Critical' }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold text-kai-navy">{{ $ticket->judul_keluhan }}</p>
                        <p class="mt-1 text-xs text-kai-muted">
                            {{ $ticket->nomor_tiket }} · {{ $ticket->aset?->kode_sarpras }} · {{ str_replace('_', ' ', $ticket->status_tiket) }} · Teknisi: {{ $ticket->teknisi?->nama_lengkap ?? 'Belum ditugaskan' }}
                        </p>
                    </div>
                    <span class="shrink-0 text-xs text-kai-muted">{{ $ticket->batas_sla?->diffForHumans() }}</span>
                </a>
            @empty
                <div class="px-5 py-10 text-center text-sm text-kai-muted">Tidak ada temuan critical aktif.</div>
            @endforelse
        </div>
    </section>
</div>
@endsection
