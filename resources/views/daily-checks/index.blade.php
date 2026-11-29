@extends('layouts.app')

@section('title', 'Daily Check')

@section('content')
<div class="space-y-4">
    <div class="kai-page-head"><div><p class="kai-eyebrow">Pemeriksaan harian</p><h1 class="kai-page-title">Pilih Rangkaian</h1></div></div>
    <section class="kai-card divide-y divide-slate-100">
        @forelse ($trains as $train)
            <a href="{{ route('daily-checks.show', $train) }}" class="block px-5 py-4 hover:bg-slate-50">
                <p class="font-semibold text-kai-navy">{{ $train->nomor_ka }} · {{ $train->nama_ka }}</p>
            </a>
        @empty
            <p class="px-5 py-8 text-sm text-slate-500">Belum ada rangkaian untuk unit Anda.</p>
        @endforelse
    </section>
</div>
@endsection
