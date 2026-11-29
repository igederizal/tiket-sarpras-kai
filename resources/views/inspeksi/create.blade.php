@extends('layouts.app')

@section('title', 'Inspeksi Baru')

@section('content')
<div class="space-y-4" x-data="{ hasil: {} }">
    <div>
        <h1 class="text-xl font-bold text-kai-navy">Checklist Inspeksi Harian</h1>
        <p class="text-sm text-slate-500">Isi hasil per item. Item cacat / tidak laik otomatis membuat tiket.</p>
    </div>

    @if ($asset)
        <div class="kai-card p-4">
            <p class="font-mono text-sm font-bold">{{ $asset->kode_sarpras }}</p>
            <p class="text-sm text-slate-600">{{ $asset->nama_aset }}</p>
            <p class="text-xs text-slate-400">{{ $asset->unitInduk?->nama_unit }}</p>
        </div>
    @endif

    <form method="POST" action="{{ route('inspeksi.store') }}" class="space-y-4">
        @csrf
        <section class="space-y-3 kai-card p-4">
            <div>
                <label class="mb-1 block text-sm font-semibold" for="aset_id">Kode sarpras</label>
                <input id="aset_id" name="aset_id" required value="{{ old('aset_id', $asset?->kode_sarpras) }}" placeholder="CC206-13-01"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 font-mono text-sm">
                @error('aset_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-semibold" for="shift">Shift</label>
                    <select id="shift" name="shift" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                        <option value="pagi" @selected(old('shift', 'pagi') === 'pagi')>Pagi</option>
                        <option value="siang" @selected(old('shift') === 'siang')>Siang</option>
                        <option value="malam" @selected(old('shift') === 'malam')>Malam</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-semibold" for="lokasi">Lokasi</label>
                    <input id="lokasi" name="lokasi" value="{{ old('lokasi', $asset?->unitInduk?->nama_unit) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                </div>
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold" for="catatan">Catatan umum</label>
                <textarea id="catatan" name="catatan" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">{{ old('catatan') }}</textarea>
            </div>
        </section>

        <section class="kai-card overflow-hidden">
            <h2 class="border-b border-slate-100 px-4 py-3 text-sm font-bold uppercase tracking-wide text-slate-600">Item checklist</h2>
            <ul class="divide-y divide-slate-100">
                @foreach ($checklist as $index => $item)
                    <li class="px-4 py-3">
                        <p class="mb-2 text-sm font-semibold">{{ $index + 1 }}. {{ $item }}</p>
                        <div class="flex flex-wrap gap-3 text-xs font-semibold">
                            @foreach (['baik' => 'Baik', 'cacat_minor' => 'Cacat', 'tidak_laik' => 'Tidak laik'] as $value => $label)
                                <label class="flex items-center gap-1.5">
                                    <input type="radio" name="hasil[{{ $index }}]" value="{{ $value }}"
                                           @checked(old('hasil.'.$index, 'baik') === $value) x-on:change="hasil[{{ $index }}] = '{{ $value }}'"
                                           class="size-3.5">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                        <input name="keterangan[{{ $index }}]" value="{{ old('keterangan.'.$index) }}" placeholder="Keterangan (wajib jika cacat/tidak laik)"
                               class="mt-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </li>
                @endforeach
            </ul>
        </section>

        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
            Item yang ditandai <b>cacat</b> atau <b>tidak laik</b> akan membuat tiket baru dengan sumber <b>inspeksi_rutin</b>. Tiket tidak akan dibuat jika sudah ada tiket aktif dengan keluhan yang sama pada aset tersebut.
        </div>

        <div class="flex gap-2">
            <button class="rounded-lg bg-orange-500 px-5 py-2.5 text-sm font-bold text-white">Simpan Inspeksi</button>
            <a href="{{ route('inspeksi.index') }}" class="rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-500">Batal</a>
        </div>
    </form>
</div>
@endsection


