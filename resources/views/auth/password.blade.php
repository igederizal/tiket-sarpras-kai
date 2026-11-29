@extends('layouts.app')

@section('title', 'Ubah Password')

@section('content')
<div class="mx-auto max-w-lg space-y-5">
    <div>
        <p class="kai-eyebrow">Keamanan akun</p>
        <h1 class="kai-page-title mt-1">Ubah Password</h1>
        <p class="kai-page-subtitle">Perbarui password akun NIPP {{ auth()->user()->nipp }} secara berkala.</p>
    </div>

    <form method="POST" action="{{ route('password.update') }}" class="kai-card space-y-4 p-5 sm:p-6">
        @csrf
        @method('PATCH')

        <div>
            <label for="current_password" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Password saat ini</label>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="kai-field">
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Password baru (minimal 8 karakter)</label>
            <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="kai-field">
        </div>

        <div>
            <label for="password_confirmation" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Konfirmasi password baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="kai-field">
        </div>

        <div class="flex justify-end gap-2 border-t border-kai-line pt-4">
            <a href="{{ route('dashboard') }}" class="kai-btn kai-btn-ghost">Kembali</a>
            <button type="submit" class="kai-btn kai-btn-primary">Simpan Password</button>
        </div>
    </form>
</div>
@endsection
