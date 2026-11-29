@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">
    {{-- Hero Section --}}
    <section class="kai-hero px-6 py-8 sm:px-8 sm:py-10">
        <div class="relative z-[1] flex flex-wrap items-center justify-between gap-6">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide text-orange-200 backdrop-blur-sm">
                    <span class="size-2 rounded-full bg-kai-orange"></span>
                    PORTAL OPERASIONAL SARPRAS
                </div>
                <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-white sm:text-3xl lg:text-4xl">
                    Selamat datang, {{ $user->nama_lengkap }}
                </h1>
                <p class="mt-2 text-sm text-slate-200">
                    {{ $user->unitKerja?->wilayah_daop }} <span class="mx-1 text-white/40">/</span> {{ $user->unitKerja?->nama_unit }} <span class="mx-1 text-white/40">/</span> <span class="rounded bg-white/15 px-2 py-0.5 text-xs font-bold uppercase tracking-wider text-orange-300">{{ $user->role }}</span>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                @if ($user->role === 'tka')
                <a href="{{ route('tickets.create') }}" class="kai-btn kai-btn-primary shadow-lg shadow-orange-950/20">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    Buat Laporan
                </a>
                @endif
                <a href="{{ route('scan.index') }}" class="kai-btn border border-white/25 bg-white/10 text-white backdrop-blur-sm hover:bg-white/20">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7V4h3M20 7V4h-3M4 17v3h3M20 17v3h-3"/><rect x="8" y="8" width="8" height="8" rx="1"/></svg>
                    Scan QR Aset
                </a>
                @if ($user->role === 'tka')
                <a href="{{ route('inspeksi.create') }}" class="kai-btn border border-white/25 bg-white/10 text-white backdrop-blur-sm hover:bg-white/20">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    Inspeksi Harian
                </a>
                @endif
            </div>
        </div>
    </section>

    {{-- Stat Cards Grid --}}
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ([
            [
                'label' => 'Tiket Aktif',
                'value' => $stats['aktif'],
                'accent' => false,
                'icon' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>'
            ],
            [
                'label' => 'Prioritas Kritis',
                'value' => $stats['critical'],
                'accent' => true,
                'icon' => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>'
            ],
            [
                'label' => 'Menunggu Tutup',
                'value' => $stats['resolved'],
                'accent' => false,
                'icon' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 14 14"/>'
            ],
            [
                'label' => 'Total Aset',
                'value' => $stats['aset'],
                'accent' => false,
                'icon' => '<rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>'
            ],
            [
                'label' => 'Butuh Perbaikan',
                'value' => $stats['butuh_perbaikan'],
                'accent' => true,
                'icon' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>'
            ],
            [
                'label' => 'Inspeksi Hari Ini',
                'value' => $stats['inspeksi_hari_ini'],
                'accent' => false,
                'icon' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>'
            ],
        ] as $card)
            <div class="kai-stat-card {{ $card['accent'] ? 'accent' : '' }} flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <p class="text-[11px] font-bold uppercase tracking-wider {{ $card['accent'] ? 'text-kai-orange-deep' : 'text-kai-muted' }}">
                        {{ $card['label'] }}
                    </p>
                    <div class="size-6 text-slate-400 {{ $card['accent'] ? '!text-kai-orange' : '' }}">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">{!! $card['icon'] !!}</svg>
                    </div>
                </div>
                <p class="mt-3 text-3xl font-extrabold tracking-tight {{ $card['accent'] ? 'text-kai-orange-deep' : 'text-kai-navy' }}">
                    {{ $card['value'] }}
                </p>
            </div>
        @endforeach
    </div>

    {{-- Main Content Section: Prioritas Penanganan --}}
    <section class="kai-card overflow-hidden">
        <header class="flex items-center justify-between border-b border-kai-line bg-slate-50/70 px-5 py-4">
            <div class="flex items-center gap-2.5">
                <span class="size-2 rounded-full bg-kai-orange"></span>
                <h2 class="kai-section-title text-base font-bold text-kai-navy">Prioritas Penanganan</h2>
            </div>
            <a href="{{ route('tickets.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-kai-orange hover:text-kai-orange-deep">
                Lihat Semua Tiket
                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
            </a>
        </header>

        <div class="divide-y divide-kai-line/80">
            @forelse ($tickets as $ticket)
                <a href="{{ route('tickets.show', $ticket) }}" class="flex items-center justify-between gap-4 px-5 py-4 transition-colors hover:bg-slate-50/80">
                    <div class="flex items-start gap-3.5 min-w-0">
                        <span class="mt-0.5 shrink-0 rounded-md px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider
                            {{ $ticket->urgensi === 'critical' ? 'bg-rose-100 text-rose-700 ring-1 ring-rose-200' : ($ticket->urgensi === 'high' ? 'bg-orange-100 text-orange-700 ring-1 ring-orange-200' : 'bg-slate-100 text-slate-700') }}">
                            {{ $ticket->urgensi }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-kai-navy group-hover:text-kai-orange">{{ $ticket->judul_keluhan }}</p>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-kai-muted">
                                <span class="font-mono font-medium text-slate-700">{{ $ticket->nomor_tiket }}</span>
                                <span>·</span>
                                <span>{{ $ticket->aset?->kode_sarpras }} - {{ $ticket->aset?->nama_aset }}</span>
                                <span>·</span>
                                <span>Teknisi: {{ $ticket->teknisi?->nama_lengkap ?? 'Belum ditugaskan' }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        @include('partials.status-pill', ['status' => $ticket->status_tiket])
                        <span class="text-xs text-kai-muted">{{ $ticket->created_at?->diffForHumans() }}</span>
                    </div>
                </a>
            @empty
                <div class="px-5 py-12 text-center">
                    <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </div>
                    <p class="mt-3 text-sm font-bold text-kai-navy">Tidak ada tiket aktif</p>
                    <p class="mt-1 text-xs text-kai-muted">Semua keluhan sarana & prasarana saat ini telah tertangani dengan baik.</p>
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
