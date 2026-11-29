@extends('layouts.app')

@section('title', 'Edit Unit Kerja')

@section('content')
<div class="space-y-5">
    <div class="kai-page-head">
        <div>
            <p class="kai-eyebrow">Administrasi organisasi</p>
            <h1 class="kai-page-title mt-1">Edit Unit Kerja</h1>
            <p class="kai-page-subtitle">Perbarui informasi unit <span class="font-mono font-semibold text-kai-navy">{{ $unit->kode_unit }}</span>.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.unit-kerja.update', $unit) }}" class="space-y-4 kai-card p-5 sm:p-6">
        @csrf
        @method('PATCH')

        <div class="kai-divider-heading">Informasi unit</div>
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label class="kai-label" for="kode_unit">Kode unit</label>
                <input id="kode_unit" name="kode_unit" value="{{ old('kode_unit', $unit->kode_unit) }}" required maxlength="50"
                       class="kai-field">
                @error('kode_unit') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="kai-label" for="nama_unit">Nama unit</label>
                <input id="nama_unit" name="nama_unit" value="{{ old('nama_unit', $unit->nama_unit) }}" required maxlength="150"
                       class="kai-field">
                @error('nama_unit') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="kai-label" for="wilayah_daop">Wilayah</label>
                <input id="wilayah_daop" name="wilayah_daop" value="{{ old('wilayah_daop', $unit->wilayah_daop) }}" required maxlength="100"
                       class="kai-field">
                @error('wilayah_daop') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="kai-label" for="tipe_unit">Tipe unit</label>
                <select id="tipe_unit" name="tipe_unit" class="kai-field">
                    @foreach ($tipe as $item)
                        <option value="{{ $item }}" @selected(old('tipe_unit', $unit->tipe_unit) === $item)>{{ str_replace('_', ' ', $item) }}</option>
                    @endforeach
                </select>
                @error('tipe_unit') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            <button class="kai-btn kai-btn-primary">Simpan Perubahan</button>
            <a href="{{ route('admin.unit-kerja.index') }}" class="kai-btn kai-btn-ghost">Batal</a>
        </div>
    </form>
</div>
@endsection
