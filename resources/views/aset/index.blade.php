@extends('layouts.app')

@section('title', 'Daftar Aset')

@section('content')
<div x-data="{ q: @js(request('q', '')), ids: [], all: false, importOpen: false }" class="space-y-6">
    <div class="kai-page-head">
        <div>
            <div class="inline-flex items-center gap-2 rounded-full bg-kai-orange/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-kai-orange">
                Master Data Sarpras
            </div>
            <h1 class="kai-page-title mt-2">Aset Sarana &amp; Prasarana</h1>
            <p class="kai-page-subtitle">Inventarisasi armada, fasilitas stasiun, jalur, dan pencetakan label QR Code.</p>
        </div>
        @if (auth()->user()->role === 'admin')
            <div class="flex flex-wrap gap-2.5">
                <a href="{{ route('aset.create') }}" class="kai-btn kai-btn-primary shadow-sm">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    Tambah Aset
                </a>
                <a href="{{ route('aset.template-import') }}" class="kai-btn kai-btn-ghost">
                    <svg class="size-4 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 15v4a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-4"/></svg>
                    Template Excel
                </a>
                <button type="button" x-on:click="importOpen = true" class="kai-btn kai-btn-dark">
                    <svg class="size-4 text-orange-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 16V4m0 0L8 8m4-4 4 4M5 14v5h14v-5"/></svg>
                    Import Excel
                </button>
            </div>
        @endif
    </div>

    @if (session('import_stats'))
        @php($stats = session('import_stats'))
        <div class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-3.5 text-sm text-sky-900 shadow-sm">
            <p class="font-bold">Ringkasan Import Data Excel</p>
            <p class="mt-1">{{ $stats['imported'] }} aset berhasil ditambahkan · {{ count($stats['duplicates']) }} duplikat dilewati · {{ count($stats['errors']) }} baris perlu dicek.</p>
        </div>
    @endif

    {{-- Filter Search --}}
    <form method="GET" action="{{ route('aset.index') }}" class="kai-card flex flex-col gap-3 p-3.5 sm:flex-row">
        <div class="relative min-w-0 flex-1">
            <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-kai-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input name="q" x-model="q" value="{{ request('q') }}" placeholder="Cari kode sarpras, nama aset, atau tipe spesifikasi..." class="kai-field pl-9.5">
        </div>
        <button class="kai-btn kai-btn-dark justify-center sm:min-w-32">
            Cari Aset
        </button>
    </form>

    {{-- Batch Action Cetak QR Form --}}
    @if (auth()->user()->role === 'kupt')
    <form method="GET" action="{{ route('aset.cetak-qr') }}" target="_blank">
    @endif
        <div class="kai-table-wrap">
            @if (auth()->user()->role === 'kupt')
            <div class="flex items-center justify-between border-b border-kai-line bg-slate-50/80 px-4 py-3">
                <div class="flex items-center gap-2">
                    <input type="checkbox" x-model="all" x-on:change="ids = all ? {{ $assets->pluck('id') }} : []" class="size-4 rounded border-slate-300 text-kai-orange focus:ring-kai-orange">
                    <span class="text-xs font-semibold text-slate-700">Pilih Semua di Halaman Ini</span>
                </div>
                <div>
                    <button type="submit" class="kai-btn kai-btn-ghost text-xs" :disabled="ids.length === 0">
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7V4h3M20 7V4h-3M4 17v3h3M20 17v3h-3"/><rect x="8" y="8" width="8" height="8" rx="1"/></svg>
                        Cetak QR Terpilih (<span x-text="ids.length"></span>)
                    </button>
                </div>
            </div>
            @endif
            <table class="kai-table">
                <thead>
                    <tr>
                        @if (auth()->user()->role === 'kupt')<th class="w-10"></th>@endif
                        <th>Kode Sarpras</th>
                        <th>Nama Aset</th>
                        <th>Kategori</th>
                        <th>Unit Kerja</th>
                        <th>Kondisi</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($assets as $aset)
                        <tr class="hover:bg-slate-50/70">
                            @if (auth()->user()->role === 'kupt')
                            <td>
                                <input type="checkbox" name="ids[]" value="{{ $aset->id }}" x-model="ids" class="size-4 rounded border-slate-300 text-kai-orange focus:ring-kai-orange">
                            </td>
                            @endif
                            <td>
                                <span class="font-mono text-xs font-bold text-kai-navy">{{ $aset->kode_sarpras }}</span>
                            </td>
                            <td>
                                <div class="font-semibold text-slate-900">{{ $aset->nama_aset }}</div>
                                @if($aset->kode_rangkaian)
                                    <div class="text-[11px] text-kai-muted">Rangkaian: {{ $aset->kode_rangkaian }}</div>
                                @endif
                            </td>
                            <td>{{ $aset->kategori?->nama_kategori }}</td>
                            <td>{{ $aset->unitInduk?->nama_unit ?? '-' }}</td>
                            <td>
                                @include('partials.status-pill', ['status' => $aset->status_kondisi])
                            </td>
                            <td class="text-right">
                                <a href="{{ route('aset.show', $aset) }}" class="inline-flex items-center gap-1 text-xs font-bold text-kai-orange hover:text-kai-orange-deep">
                                    Detail
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->role === 'kupt' ? 7 : 6 }}" class="px-4 py-12 text-center text-kai-muted">Belum ada aset terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @if (auth()->user()->role === 'kupt')</form>@endif

    <div>{{ $assets->links() }}</div>

    {{-- Import Modal --}}
    @if (auth()->user()->role === 'admin')
    <div x-show="importOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm">
        <div class="kai-card max-w-md w-full p-6" x-on:click.outside="importOpen = false">
            <h3 class="text-lg font-bold text-kai-navy">Import Data Aset</h3>
            <p class="mt-1 text-xs text-kai-muted">Upload berkas Excel (.xlsx) dengan kolom kode_sarpras, nama_aset, kategori, kondisi, dll.</p>
            <form method="POST" action="{{ route('aset.import') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="kai-field text-xs">
                <div class="flex justify-end gap-2">
                    <button type="button" x-on:click="importOpen = false" class="kai-btn kai-btn-ghost">Batal</button>
                    <button type="submit" class="kai-btn kai-btn-primary">Upload &amp; Proses</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
@endsection
