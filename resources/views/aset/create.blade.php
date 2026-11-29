@extends('layouts.app')

@section('title', 'Tambah Aset')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <div>
        <p class="kai-eyebrow">Master data sarpras</p>
        <h1 class="kai-page-title mt-1">Tambah Aset Baru</h1>
        <p class="kai-page-subtitle">QR token dibuat otomatis setelah aset disimpan.</p>
    </div>

    <form method="POST" action="{{ route('aset.store') }}" class="kai-card space-y-5 p-5 sm:p-6">
        @csrf
        @include('aset._form')

        <div class="flex justify-end gap-2 border-t border-kai-line pt-4">
            <a href="{{ route('aset.index') }}" class="kai-btn kai-btn-ghost">Batal</a>
            <button type="submit" class="kai-btn kai-btn-primary">Simpan Aset</button>
        </div>
    </form>
</div>
@endsection
