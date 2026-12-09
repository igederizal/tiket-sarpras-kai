@extends('layouts.app')

@section('title', 'Detail Aset')

@section('content')
<div class="space-y-6">
    <div class="kai-page-head">
        <div>
            <div class="inline-flex items-center gap-2 rounded-full bg-kai-orange/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-kai-orange">
                Detail Inventaris
            </div>
            <h1 class="kai-page-title mt-2">{{ $asset->kode_sarpras }}</h1>
            <p class="kai-page-subtitle">{{ $asset->nama_aset }} · {{ $asset->unitInduk?->nama_unit }}</p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            @if (in_array($user->role, ['tka', 'kupt'], true))
                <a href="{{ route('tickets.create', ['aset' => $asset->kode_sarpras]) }}" class="kai-btn kai-btn-primary">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    Buat Tiket
                </a>
            @endif
            @if ($user->role === 'admin')
                <a href="{{ route('aset.edit', $asset) }}" class="kai-btn kai-btn-dark">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    Edit Aset
                </a>
            @endif
            @if (in_array($user->role, ['tka', 'kupt', 'dc'], true))
                <a href="{{ route('daily-checks.index') }}" class="kai-btn kai-btn-ghost">
                    {{ $user->role === 'tka' ? 'Lihat Pemeriksaan Harian' : 'Pemeriksaan Harian' }}
                </a>
            @endif
        </div>
    </div>

    @if ($activeTicket && in_array($user->role, ['tka', 'kupt'], true))
        <div class="flex items-start justify-between gap-4 rounded-xl border border-rose-200 bg-rose-50 p-4 shadow-sm">
            <div>
                <p class="text-sm font-bold text-rose-800">Aset ini memiliki tiket penanganan aktif</p>
                <p class="mt-1 text-xs text-rose-700">
                    <span class="font-mono font-bold">{{ $activeTicket->nomor_tiket }}</span> · Status: <strong>{{ ucfirst(str_replace('_', ' ', $activeTicket->status_tiket)) }}</strong> · {{ $activeTicket->judul_keluhan }}
                </p>
            </div>
            @if ($user->role === 'kupt' || (int) $activeTicket->teknisi_id === $user->id || (int) $activeTicket->pelapor_id === $user->id || ($activeTicket->status_tiket === 'open' && $activeTicket->teknisi_id === null))
            <a href="{{ route('tickets.show', $activeTicket) }}" class="kai-btn bg-rose-600 text-white text-xs hover:bg-rose-700">
                Lihat Tiket
            </a>
            @endif
        </div>
    @endif

    {{-- Info Card --}}
    <div class="kai-card p-6">
        <div class="flex items-center justify-between border-b border-kai-line pb-4">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-kai-muted">Spesifikasi &amp; Identitas</span>
                <p class="text-lg font-bold text-kai-navy">{{ $asset->nama_aset }}</p>
            </div>
            @include('partials.status-pill', ['status' => $asset->status_kondisi])
        </div>

        <dl class="mt-5 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
            <div>
                <dt class="text-xs font-bold uppercase tracking-wider text-kai-muted">Kategori</dt>
                <dd class="mt-1 font-semibold text-slate-800">{{ $asset->kategori?->nama_kategori }}</dd>
            </div>
            <div>
                <dt class="text-xs font-bold uppercase tracking-wider text-kai-muted">Kelompok</dt>
                <dd class="mt-1 font-semibold text-slate-800">{{ ucfirst($asset->kategori?->kelompok_aset ?? '-') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-bold uppercase tracking-wider text-kai-muted">Unit Kerja Induk</dt>
                <dd class="mt-1 font-semibold text-slate-800">{{ $asset->unitInduk?->nama_unit ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-bold uppercase tracking-wider text-kai-muted">Kode Rangkaian</dt>
                <dd class="mt-1 font-mono font-semibold text-slate-800">{{ $asset->kode_rangkaian ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-bold uppercase tracking-wider text-kai-muted">Jadwal Perawatan</dt>
                <dd class="mt-1 font-semibold text-slate-800">{{ $asset->jadwal_perawatan_berikutnya?->format('d M Y') ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-bold uppercase tracking-wider text-kai-muted">QR Token</dt>
                <dd class="mt-1 font-mono text-xs text-slate-600">{{ substr($asset->qr_token, 0, 8) }}...</dd>
            </div>
        </dl>

        @if ($asset->spesifikasi_singkat)
            <div class="mt-5 rounded-lg bg-slate-50 p-4 border border-slate-100">
                <p class="text-xs font-bold uppercase tracking-wider text-kai-muted mb-1">Catatan Spesifikasi</p>
                <p class="text-sm text-slate-700 leading-relaxed">{{ $asset->spesifikasi_singkat }}</p>
            </div>
        @endif
    </div>

    {{-- Riwayat Tiket --}}
    @if (in_array($user->role, ['tka', 'kupt'], true))
    <section class="kai-card overflow-hidden">
        <header class="flex items-center justify-between border-b border-kai-line bg-slate-50/70 px-5 py-4">
            <h2 class="kai-section-title text-base">Riwayat Tiket Penanganan</h2>
            <span class="text-xs text-kai-muted">{{ $history->count() }} tiket terakhir</span>
        </header>
        <ul class="divide-y divide-kai-line">
            @forelse ($history as $item)
                <li class="flex items-center justify-between gap-4 px-5 py-3.5 transition hover:bg-slate-50/80">
                    <div class="min-w-0">
                        @if ($user->role === 'kupt' || (int) $item->teknisi_id === $user->id || (int) $item->pelapor_id === $user->id || ($item->status_tiket === 'open' && $item->teknisi_id === null))
                        <a href="{{ route('tickets.show', $item) }}" class="font-mono text-sm font-bold text-kai-navy hover:text-kai-orange">
                            {{ $item->nomor_tiket }}
                        </a>
                        @else
                            <span class="font-mono text-sm font-bold text-kai-navy">{{ $item->nomor_tiket }}</span>
                        @endif
                        <p class="truncate text-xs text-slate-600">{{ $item->judul_keluhan }}</p>
                        <p class="mt-0.5 text-[11px] text-kai-muted">Teknisi: {{ $item->teknisi?->nama_lengkap ?? 'Belum ditugaskan' }}</p>
                    </div>
                    <div class="flex flex-col items-end gap-1">
                        @include('partials.status-pill', ['status' => $item->status_tiket])
                        <span class="text-[11px] text-slate-400">{{ $item->created_at?->format('d M Y H:i') }}</span>
                    </div>
                </li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-kai-muted">Belum ada riwayat tiket untuk aset ini.</li>
            @endforelse
        </ul>
    </section>
    @endif
</div>
@endsection
