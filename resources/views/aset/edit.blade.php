@extends('layouts.app')

@section('title', 'Edit Aset')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <div>
        <p class="kai-eyebrow">Master data sarpras</p>
        <h1 class="kai-page-title mt-1">Edit Aset · {{ $asset->kode_sarpras }}</h1>
        <p class="kai-page-subtitle">Perbarui informasi inventaris, status kondisi, atau jadwal perawatan.</p>
    </div>

    <form method="POST" action="{{ route('aset.update', $asset) }}" class="kai-card space-y-5 p-5 sm:p-6">
        @csrf
        @method('PATCH')
        @include('aset._form')

        <div class="flex justify-end gap-2 border-t border-kai-line pt-4">
            <a href="{{ route('aset.show', $asset) }}" class="kai-btn kai-btn-ghost">Batal</a>
            <button type="submit" class="kai-btn kai-btn-primary">Simpan Perubahan</button>
        </div>
    </form>
</div>
@endsection
