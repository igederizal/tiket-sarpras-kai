@extends('layouts.app')

@section('title', 'Unit Kerja')

@section('content')
<div class="space-y-5">
    <div class="kai-page-head">
        <div>
            <p class="kai-eyebrow">Administrasi organisasi</p>
            <h1 class="kai-page-title mt-1">Unit Kerja</h1>
            <p class="kai-page-subtitle">Kelola struktur wilayah dan unit operasional PT Kereta Api Indonesia.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.unit-kerja.index') }}" class="kai-card flex gap-2 p-3">
        <input name="q" value="{{ request('q') }}" placeholder="Cari kode, nama, atau wilayah"
               class="kai-field">
        <button class="kai-btn kai-btn-dark justify-center">Cari</button>
    </form>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="kai-table-wrap overflow-x-auto lg:col-span-2">
            <table class="kai-table min-w-[700px]">
                <thead>
                    <tr>
                        <th class="px-4 py-2.5">Kode</th>
                        <th class="px-4 py-2.5">Nama Unit</th>
                        <th class="px-4 py-2.5">Tipe</th>
                        <th class="px-4 py-2.5">Wilayah</th>
                        <th class="px-4 py-2.5 text-right">User</th>
                        <th class="px-4 py-2.5 text-right">Aset</th>
                        <th class="px-4 py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-kai-line">
                    @forelse ($units as $unit)
                        <tr>
                            <td class="font-mono font-bold tracking-wide text-kai-navy">{{ $unit->kode_unit }}</td>
                            <td class="font-semibold text-slate-700">{{ $unit->nama_unit }}</td>
                            <td><span class="inline-flex rounded-full bg-kai-navy/5 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-kai-navy">{{ str_replace('_', ' ', $unit->tipe_unit) }}</span></td>
                            <td class="text-slate-600">{{ $unit->wilayah_daop }}</td>
                            <td class="text-right tabular-nums">{{ $unit->users_count }}</td>
                            <td class="text-right tabular-nums">{{ $unit->aset_sarpras_count }}</td>
                            <td class="text-right">
                                <a href="{{ route('admin.unit-kerja.edit', $unit) }}" class="kai-btn kai-btn-ghost !px-3 !py-1.5 !text-xs">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-kai-muted">Tidak ada unit kerja.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="border-t border-kai-line px-4 py-3">{{ $units->links() }}</div>
        </div>

        <form id="tambah-unit" method="POST" action="{{ route('admin.unit-kerja.store') }}" class="space-y-3 kai-card p-5">
            @csrf
            <div class="flex items-center gap-3 border-b border-kai-line pb-3">
                <span class="kai-icon-box"><svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-5h6v5M9 9h.01M15 9h.01M9 12h.01M15 12h.01"/></svg></span>
                <div><h2 class="kai-section-title">Tambah Unit</h2><p class="mt-0.5 text-xs text-kai-muted">Daftarkan unit operasional baru.</p></div>
            </div>
            <label class="kai-label" for="kode_unit">Kode unit</label>
            <input name="kode_unit" value="{{ old('kode_unit') }}" required maxlength="50" placeholder="Kode unit (mis. ST-BD)"
                   class="kai-field">
            @error('kode_unit') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
            <label class="kai-label" for="nama_unit">Nama unit</label>
            <input name="nama_unit" value="{{ old('nama_unit') }}" required maxlength="150" placeholder="Nama unit"
                   class="kai-field">
            @error('nama_unit') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
            <label class="kai-label" for="wilayah_daop">Wilayah</label>
            <input name="wilayah_daop" value="{{ old('wilayah_daop') }}" required maxlength="100" placeholder="Mis. Daop 2 Bandung"
                   class="kai-field">
            @error('wilayah_daop') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
            <label class="kai-label" for="tipe_unit">Tipe unit</label>
            <select name="tipe_unit" class="kai-field">
                @foreach ($tipe as $item)
                    <option value="{{ $item }}" @selected(old('tipe_unit') === $item)>{{ str_replace('_', ' ', $item) }}</option>
                @endforeach
            </select>
            @error('tipe_unit') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
            <button class="kai-btn kai-btn-primary w-full justify-center">Simpan Unit</button>
        </form>
    </div>
</div>
@endsection
