@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">
    <section class="kai-hero px-6 py-8 sm:px-8">
        <div class="relative z-[1]">
            <h1 class="mt-2 text-2xl font-extrabold text-white sm:text-3xl">Ringkasan Sistem</h1>
            <p class="mt-2 text-sm text-slate-200">Kelola master data, pengguna, dan unit kerja.</p>
        </div>
    </section>

    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        @foreach ([
            ['label' => 'Unit Kerja', 'value' => $unitCount, 'url' => route('admin.unit-kerja.index')],
            ['label' => 'KA', 'value' => $trainCount, 'url' => route('trains.index')],
            ['label' => 'Aset', 'value' => $assetCount, 'url' => route('aset.index')],
            ['label' => 'Tiket Aktif', 'value' => $activeTicketCount],
        ] as $card)
            @if (isset($card['url']))
                <a href="{{ $card['url'] }}" class="kai-stat-card block transition duration-150 hover:-translate-y-0.5 hover:border-kai-orange/40 hover:shadow-md">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-kai-muted">{{ $card['label'] }}</p>
                    <p class="mt-3 text-3xl font-extrabold text-kai-navy">{{ $card['value'] }}</p>
                </a>
            @else
                <div class="kai-stat-card">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-kai-muted">{{ $card['label'] }}</p>
                    <p class="mt-3 text-3xl font-extrabold text-kai-navy">{{ $card['value'] }}</p>
                </div>
            @endif
        @endforeach
    </div>

    <section class="kai-card p-5">
        <h2 class="text-sm font-bold uppercase tracking-wide text-slate-600">Pengguna per Role</h2>
        <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-5">
            @foreach (['admin', 'management', 'kupt', 'tka', 'dc'] as $role)
                <a href="{{ route('admin.users.index', ['role' => $role]) }}" class="rounded-lg bg-slate-50 p-3 transition duration-150 hover:bg-orange-50 hover:ring-1 hover:ring-kai-orange/30">
                    <p class="text-xs font-semibold uppercase text-slate-500">{{ $role }}</p>
                    <p class="mt-1 text-2xl font-extrabold text-kai-navy">{{ $roleCounts[$role] ?? 0 }}</p>
                </a>
            @endforeach
        </div>
    </section>

    <section class="flex flex-wrap gap-2">
        <a href="{{ route('admin.users.create') }}" class="kai-btn kai-btn-primary">Tambah Pengguna</a>
        <a href="{{ route('admin.users.index') }}" class="kai-btn kai-btn-dark">Impor Pengguna</a>
        <a href="{{ route('admin.unit-kerja.index') }}#tambah-unit" class="kai-btn kai-btn-dark">Tambah Unit Kerja</a>
        <a href="{{ route('trains.index') }}" class="kai-btn kai-btn-dark">Impor Formasi KA</a>
    </section>

    @if (array_sum($attention) > 0)
        <section class="kai-card p-5">
            <h2 class="text-sm font-bold uppercase tracking-wide text-slate-600">Perlu Perhatian</h2>
            <div class="mt-3 grid gap-3 sm:grid-cols-3">
                @if ($attention['password'] > 0)
                    <a href="{{ route('admin.users.index') }}" class="rounded-lg border border-amber-200 bg-amber-50 p-4 transition hover:border-amber-300 hover:bg-amber-100">
                        <p class="text-sm font-bold text-amber-900">{{ $attention['password'] }} pengguna masih memakai password awal</p>
                        <p class="mt-1 text-xs font-semibold text-amber-700">Kelola pengguna →</p>
                    </a>
                @endif
                @if ($attention['formation'] > 0)
                    <a href="{{ route('trains.index') }}" class="rounded-lg border border-amber-200 bg-amber-50 p-4 transition hover:border-amber-300 hover:bg-amber-100">
                        <p class="text-sm font-bold text-amber-900">{{ $attention['formation'] }} KA belum memiliki formasi</p>
                        <p class="mt-1 text-xs font-semibold text-amber-700">Kelola formasi →</p>
                    </a>
                @endif
                @if ($attention['unit'] > 0)
                    <a href="{{ route('admin.users.index') }}" class="rounded-lg border border-amber-200 bg-amber-50 p-4 transition hover:border-amber-300 hover:bg-amber-100">
                        <p class="text-sm font-bold text-amber-900">{{ $attention['unit'] }} pengguna tanpa unit kerja</p>
                        <p class="mt-1 text-xs font-semibold text-amber-700">Kelola pengguna →</p>
                    </a>
                @endif
            </div>
        </section>
    @endif
</div>
@endsection
