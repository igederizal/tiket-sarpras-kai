@extends('layouts.app')

@section('title', 'Pusat Laporan Eksekutif')

@section('content')
<div class="space-y-6">
    <div class="kai-page-head">
        <div>
            <div class="inline-flex items-center gap-2 rounded-full bg-kai-orange/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-kai-orange">
                Executive Reporting
            </div>
            <h1 class="kai-page-title mt-2">Pusat Laporan Sarpras</h1>
            <p class="kai-page-subtitle">Rekapitulasi kesiapan armada, analisis MTTR, audit kepatuhan SLA, dan ekspor berkas resmi.</p>
        </div>
    </div>

    {{-- Filter Form --}}
    <form method="GET" action="{{ route('reports.index') }}" class="kai-card grid grid-cols-1 gap-4 p-4 sm:grid-cols-4">
        <div>
            <label for="dari" class="kai-label">Dari Tanggal</label>
            <input id="dari" name="dari" type="date" value="{{ request('dari') }}" class="kai-field">
        </div>
        <div>
            <label for="sampai" class="kai-label">Sampai Tanggal</label>
            <input id="sampai" name="sampai" type="date" value="{{ request('sampai') }}" class="kai-field">
        </div>
        <div>
            <label for="status" class="kai-label">Status Tiket</label>
            <select id="status" name="status" class="kai-field">
                <option value="">Semua Status</option>
                @foreach (['open', 'pending', 'on_progress', 'closed'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ strtoupper(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end">
            <button type="submit" class="kai-btn kai-btn-dark w-full justify-center">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                Terapkan Filter
            </button>
        </div>
    </form>
    <p class="text-sm text-slate-600">Filter berlaku untuk sheet Data Tiket &amp; SLA di Excel dan daftar tiket kritis di PDF. Ringkasan, kesiapan, MTTR, pending, dan log menggunakan seluruh data yang dapat Anda akses.</p>

    @php($filterQuery = array_filter(request()->only(['dari', 'sampai', 'status'])))

    {{-- Export Cards --}}
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="kai-card p-5 transition hover:shadow-md sm:p-6">
            <div class="flex items-start gap-4">
                <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-200">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                </div>
                <div>
                    <h2 class="kai-section-title text-base font-bold text-kai-navy">Laporan Excel Multi-Sheet</h2>
                    <p class="mt-1 text-xs text-kai-muted">
                        Terdiri dari 4 Sheet: Rekapitulasi Kondisi Aset, Data Tiket & SLA, Pending, dan Log Aktivitas Lengkap.
                    </p>
                    <a href="{{ route('reports.excel', $filterQuery) }}" class="kai-btn kai-btn-dark mt-4">
                        <svg class="size-4 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        Unduh Berkas .xlsx
                    </a>
                </div>
            </div>
        </div>

        <div class="kai-card p-5 transition hover:shadow-md sm:p-6">
            <div class="flex items-start gap-4">
                <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600 ring-1 ring-rose-200">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M10 12h4"/><path d="M10 16h4"/></svg>
                </div>
                <div>
                    <h2 class="kai-section-title text-base font-bold text-kai-navy">Laporan Eksekutif PDF</h2>
                    <p class="mt-1 text-xs text-kai-muted">
                        Dokumen resmi berkop PT Kereta Api Indonesia (Persero) lengkap dengan statistik kesiapan, temuan kritis, dan kolom tanda tangan.
                    </p>
                    <a href="{{ route('reports.pdf', $filterQuery) }}" class="kai-btn kai-btn-primary mt-4">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        Unduh Berkas .pdf
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Ringkasan Metrik --}}
    <section class="kai-card p-5 sm:p-6">
        <h2 class="kai-section-title text-base font-bold text-kai-navy mb-4">Ringkasan Indikator Kesiapan Operasi</h2>
        <div class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
            @foreach ([
                ['Total Aset', $summary['total_aset'], false],
                ['Kesiapan Armada', $summary['kesiapan_total'].'%', true],
                ['Tiket Aktif', $summary['tiket_aktif'], false],
                ['Kritis Aktif', $summary['tiket_critical_aktif'], true],
                ['Eskalasi Insiden', $summary['tiket_eskalasi'], false],
                ['SLA Terlampaui', $summary['sla_terlampaui'], true],
                ['MTTR Rata-rata', $mttr['akhir'].' Jam', false],
                ['Tiket Closed', $summary['tiket_closed'], false],
            ] as $row)
                <div class="kai-card p-3.5 {{ $row[2] ? 'border-orange-200 bg-orange-50/40' : 'bg-slate-50/60' }}">
                    <p class="text-[10px] font-bold uppercase tracking-wider {{ $row[2] ? 'text-kai-orange-deep' : 'text-kai-muted' }}">{{ $row[0] }}</p>
                    <p class="mt-1.5 text-xl font-extrabold tracking-tight {{ $row[2] ? 'text-kai-orange-deep' : 'text-kai-navy' }}">{{ $row[1] }}</p>
                </div>
            @endforeach
        </div>

        <div class="mt-6 border-t border-slate-100 pt-5">
            <h3 class="kai-section-title text-sm mb-3">Kesiapan Berdasarkan Kategori Sarpras</h3>
            <div class="kai-table-wrap">
                <table class="kai-table">
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th class="text-right">Total Aset</th>
                            <th class="text-right">Kondisi Bagus</th>
                            <th class="text-right">Perlu Perbaikan</th>
                            <th class="text-right">Tingkat Kesiapan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($readinessKategori as $row)
                            <tr>
                                <td class="font-semibold text-kai-navy">{{ $row['nama'] }}</td>
                                <td class="text-right">{{ $row['total'] }}</td>
                                <td class="text-right font-medium text-emerald-700">{{ $row['bagus'] }}</td>
                                <td class="text-right font-medium text-rose-700">{{ $row['perlu'] }}</td>
                                <td class="text-right">
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold {{ $row['kesiapan'] >= 85 ? 'text-emerald-700' : 'text-kai-orange' }}">
                                        {{ $row['kesiapan'] }}%
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-6 border-t border-slate-100 pt-5">
            <h3 class="kai-section-title text-sm mb-3">Rekap Tiket per Komponen</h3>
            <div class="kai-table-wrap">
                <table class="kai-table">
                    <thead>
                        <tr>
                            <th>Komponen</th>
                            <th class="text-right">Jumlah Tiket</th>
                            <th class="text-right">Tiket Aktif</th>
                            <th class="text-right">Tiket Selesai</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($ticketsPerKomponen as $row)
                            <tr>
                                <td class="font-semibold text-kai-navy">{{ $row['komponen'] }}</td>
                                <td class="text-right">{{ $row['jumlah'] }}</td>
                                <td class="text-right font-medium text-kai-orange">{{ $row['aktif'] }}</td>
                                <td class="text-right font-medium text-emerald-700">{{ $row['jumlah'] - $row['aktif'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-slate-500">Belum ada data komponen tiket.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
@endsection
