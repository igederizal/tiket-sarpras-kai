@extends('layouts.app')

@section('title', 'Inspeksi Rutin')

@section('content')
<div class="space-y-6">
    <div class="kai-page-head">
        <div>
            <div class="inline-flex items-center gap-2 rounded-full bg-kai-orange/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-kai-orange">
                Preventive Maintenance
            </div>
            <h1 class="kai-page-title mt-2">Inspeksi Rutin Sarpras</h1>
            <p class="kai-page-subtitle">Checklist harian TKA untuk verifikasi fisik aset sarana dan prasarana.</p>
            <p class="mt-2 text-sm text-slate-600">Gunakan inspeksi untuk pemeriksaan berkala. Temuan cacat atau tidak laik dapat membuat tiket otomatis; untuk masalah yang sudah diketahui, gunakan menu Tiket.</p>
        </div>
        @if (auth()->user()->role === 'tka')
        <div>
            <a href="{{ route('inspeksi.create') }}" class="kai-btn kai-btn-primary shadow-sm">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Inspeksi Baru
            </a>
        </div>
        @endif
    </div>

    <div class="space-y-3">
        @forelse ($inspections as $item)
            <a href="{{ route('inspeksi.show', $item) }}" class="group block kai-card p-4.5 transition hover:border-kai-orange/40 hover:shadow-md">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0 space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded bg-kai-navy/10 px-2 py-0.5 font-mono text-xs font-bold text-kai-navy">
                                {{ $item->nomor_inspeksi }}
                            </span>
                            <span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">
                                Shift {{ $item->shift }}
                            </span>
                            <span class="text-xs text-kai-muted">
                                {{ $item->tanggal_inspeksi?->format('d M Y') }}
                            </span>
                        </div>
                        <h2 class="text-base font-bold text-kai-navy transition group-hover:text-kai-orange">
                            {{ $item->aset?->kode_sarpras }} - {{ $item->aset?->nama_aset }}
                        </h2>
                        <div class="flex flex-wrap items-center gap-2 text-xs text-kai-muted">
                            <span>Petugas TKA: <strong class="text-slate-800">{{ $item->tka?->nama_lengkap }}</strong></span>
                            <span>•</span>
                            <span>Unit: {{ $item->aset?->unitKerja?->nama_unit }}</span>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center justify-between gap-3 border-t border-slate-100 pt-2 sm:border-0 sm:pt-0">
                        @include('partials.status-pill', ['status' => $item->status])
                    </div>
                </div>
            </a>
        @empty
            <div class="kai-card px-4 py-16 text-center">
                <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                </div>
                <p class="mt-3 text-base font-bold text-kai-navy">Belum ada data inspeksi</p>
                <p class="mt-1 text-xs text-kai-muted">Lakukan inspeksi harian checklist sarpras secara berkala.</p>
            </div>
        @endforelse
    </div>

    <div>{{ $inspections->links() }}</div>
</div>
@endsection
