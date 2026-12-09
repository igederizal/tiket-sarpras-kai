@extends('layouts.app')

@section('title', 'Daftar Tiket')

@section('content')
<div class="space-y-6">
    <div class="kai-page-head">
        <div>
            <div class="inline-flex items-center gap-2 rounded-full bg-kai-orange/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-kai-orange">
                Manajemen Insiden
            </div>
            <h1 class="kai-page-title mt-2">Daftar Tiket Sarpras</h1>
            <p class="kai-page-subtitle">Pantau progres penanganan kerusakan, eskalasi, dan pemenuhan SLA.</p>
            <p class="mt-2 text-sm text-slate-600">Gunakan tiket untuk melaporkan kerusakan dalam perjalanan. Untuk pemeriksaan DC, gunakan menu Pemeriksaan Harian.</p>
        </div>
        @if (in_array(auth()->user()->role, ['tka', 'kupt'], true))
        <div>
            <a href="{{ route('tickets.create') }}" class="kai-btn kai-btn-primary shadow-sm">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Buat Tiket Baru
            </a>
        </div>
        @endif
    </div>

    {{-- Filter Bar --}}
    <form method="GET" class="kai-card flex flex-col gap-3 p-3.5 sm:flex-row">
        <div class="relative min-w-0 flex-1">
            <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-kai-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input name="q" value="{{ request('q') }}" placeholder="Cari nomor tiket, judul, atau kode aset"
                   class="kai-field pl-9.5">
        </div>
        <div class="sm:w-44">
            <select name="komponen" class="kai-field">
                <option value="">Semua komponen</option>
                @foreach ($komponenOptions as $komponen)
                    <option value="{{ $komponen }}" @selected(request('komponen') === $komponen)>{{ $komponen }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:w-44">
            <select name="status" class="kai-field">
                <option value="aktif" @selected($active === 'aktif')>Tiket Aktif</option>
                <option value="selesai" @selected($active === 'selesai')>Closed</option>
                <option value="semua" @selected($active === 'semua')>Semua Tiket</option>
            </select>
        </div>
        <button class="kai-btn kai-btn-dark justify-center">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
            Filter
        </button>
    </form>

    {{-- Tiket List --}}
    <div class="space-y-3">
        @forelse ($tickets as $ticket)
            <a href="{{ route('tickets.show', $ticket) }}" class="group block kai-card p-4.5 transition hover:border-kai-orange/40 hover:shadow-md">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0 space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded bg-kai-navy/10 px-2 py-0.5 font-mono text-xs font-bold text-kai-navy">
                                {{ $ticket->nomor_tiket }}
                            </span>
                            <span class="rounded px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider
                                {{ $ticket->urgensi === 'critical' ? 'bg-rose-100 text-rose-700 ring-1 ring-rose-200' : ($ticket->urgensi === 'high' ? 'bg-orange-100 text-orange-700 ring-1 ring-orange-200' : 'bg-slate-100 text-slate-700') }}">
                                {{ $ticket->urgensi }}
                            </span>
                            @if ($ticket->isSlaBreached())
                                <span class="rounded bg-rose-50 px-2 py-0.5 text-[10px] font-bold uppercase text-rose-700 ring-1 ring-rose-300">
                                    SLA Lewat
                                </span>
                            @endif
                        </div>
                        <h2 class="text-base font-bold text-kai-navy transition group-hover:text-kai-orange">
                            {{ $ticket->judul_keluhan }}
                        </h2>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-kai-muted">
                            @if ($ticket->nomor_ka || $ticket->nomor_sarana)
                                <span class="font-semibold text-kai-navy">{{ trim(($ticket->nomor_ka ?? '').' '.($ticket->nama_ka ?? '')) }} · {{ $ticket->nomor_sarana }}</span>
                                <span>•</span>
                            @endif
                            @if ($ticket->aset)
                                <span class="font-medium text-slate-800">{{ $ticket->aset->displayName() }}</span>
                                <span>•</span>
                            @endif
                            <span>Komponen: <strong class="text-slate-800">{{ $ticket->komponen ?: '-' }}</strong></span>
                            <span>•</span>
                            <span>Unit: {{ $ticket->aset?->unitInduk?->nama_unit ?? $ticket->pelapor?->unitKerja?->nama_unit }}</span>
                            <span>•</span>
                            <span>Teknisi: <strong class="text-slate-800">{{ $ticket->teknisi?->nama_lengkap ?? 'Belum ditugaskan' }}</strong></span>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center justify-between gap-3 border-t border-slate-100 pt-2 sm:flex-col sm:items-end sm:border-0 sm:pt-0">
                        @include('partials.status-pill', ['status' => $ticket->status_tiket])
                        @if ($ticket->status_tiket === 'open' && $ticket->teknisi_id === null && auth()->user()->role === 'tka')
                            <form method="POST" action="{{ route('tickets.claim', $ticket) }}">
                                @csrf
                                <button class="kai-btn kai-btn-primary text-xs">Ambil tiket</button>
                            </form>
                        @endif
                        <span class="text-xs text-slate-400">{{ $ticket->created_at?->diffForHumans() }}</span>
                    </div>
                </div>
            </a>
        @empty
            <div class="kai-card px-4 py-16 text-center">
                <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                </div>
                <p class="mt-3 text-base font-bold text-kai-navy">Belum ada tiket</p>
                <p class="mt-1 text-xs text-kai-muted">Tidak ditemukan tiket berdasarkan kriteria pencarian.</p>
            </div>
        @endforelse
    </div>

    <div>{{ $tickets->links() }}</div>
</div>
@endsection
