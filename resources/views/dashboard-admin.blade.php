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
            ['label' => 'Unit Kerja', 'value' => $unitCount],
            ['label' => 'KA', 'value' => $trainCount],
            ['label' => 'Aset', 'value' => $assetCount],
            ['label' => 'Tiket Aktif', 'value' => $activeTicketCount],
        ] as $card)
            <div class="kai-stat-card">
                <p class="text-[11px] font-bold uppercase tracking-wider text-kai-muted">{{ $card['label'] }}</p>
                <p class="mt-3 text-3xl font-extrabold text-kai-navy">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>

    <section class="kai-card p-5">
        <h2 class="text-sm font-bold uppercase tracking-wide text-slate-600">Pengguna per Role</h2>
        <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-5">
            @foreach (['admin', 'management', 'kupt', 'tka', 'dc'] as $role)
                <div class="rounded-lg bg-slate-50 p-3">
                    <p class="text-xs font-semibold uppercase text-slate-500">{{ $role }}</p>
                    <p class="mt-1 text-2xl font-extrabold text-kai-navy">{{ $roleCounts[$role] ?? 0 }}</p>
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection
