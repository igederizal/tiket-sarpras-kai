@extends('layouts.app')

@section('title', 'Daily Check')

@section('content')
<div class="space-y-4">
    <div class="kai-page-head"><div><p class="kai-eyebrow">Pemeriksaan harian</p><h1 class="kai-page-title">Pilih Rangkaian</h1></div></div>
    <section class="kai-card p-5">
        <label class="kai-label" for="daily-check-train">Cari rangkaian
            <select id="daily-check-train" x-data="dailyCheckTrainPicker({ url: @js(route('daily-checks.show', ['keretaApi' => '__ID__'])) })" class="kai-field">
                <option value="">Pilih KA</option>
                @foreach ($trains as $train)
                    <option value="{{ $train->id }}">{{ $train->nomor_ka }} · {{ $train->nama_ka }}</option>
                @endforeach
            </select>
        </label>
    </section>
    <section class="kai-card divide-y divide-slate-100">
        @forelse ($trains as $train)
            <a href="{{ route('daily-checks.show', $train) }}" class="block px-5 py-4 hover:bg-slate-50">
                <p class="font-semibold text-kai-navy">{{ $train->nomor_ka }} · {{ $train->nama_ka }}</p>
            </a>
        @empty
            <p class="px-5 py-8 text-sm text-slate-500">Belum ada rangkaian.</p>
        @endforelse
    </section>
</div>
@endsection
