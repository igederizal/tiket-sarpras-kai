@extends('layouts.app')

@section('title', 'Rekap Daily Check')

@section('content')
<div class="space-y-4">
    <div class="kai-page-head"><div><p class="kai-eyebrow">{{ $tanggal }}</p><h1 class="kai-page-title">Rekap Daily Check</h1></div></div>
    <form method="GET" class="kai-card p-4"><label class="kai-label">Tanggal <input type="date" name="tanggal" value="{{ $tanggal }}" class="kai-field"></label><button class="kai-btn kai-btn-dark mt-2">Tampilkan</button></form>
    <section class="kai-card divide-y divide-slate-100">
        @forelse ($checks as $check)
            <div class="px-5 py-4">
                <p class="font-semibold text-kai-navy">{{ $check['nomor_ka'] }} · {{ $check['nama_ka'] }}</p>
                <p class="text-sm text-slate-500">Petugas: {{ $check['petugas'] }} · Baik: {{ $check['baik'] }} · Temuan: {{ $check['temuan'] }}</p>
            </div>
        @empty
            <p class="px-5 py-8 text-sm text-slate-500">Belum ada daily check pada tanggal ini.</p>
        @endforelse
    </section>
</div>
@endsection
