@extends('layouts.app')

@section('title', 'Pindai QR')

@section('content')
<div x-data="qrScanner({ scanUrl: @js(url('/scan')) })" class="space-y-4">
    <div>
        <h1 class="text-xl font-bold text-kai-navy">Pindai QR Aset</h1>
        <p class="text-sm text-slate-500">Arahkan kamera ke stiker QR pada aset.</p>
    </div>

    <div id="qr-reader" class="overflow-hidden rounded-xl border border-slate-300 bg-black"></div>

    <p x-show="error" x-text="error" x-cloak class="text-sm text-rose-600"></p>
    <p x-show="status" x-text="status" class="text-sm text-slate-600"></p>

    <div class="flex flex-wrap gap-2">
        <button type="button" x-on:click="start" class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-bold text-white">Mulai kamera</button>
        <button type="button" x-on:click="stop" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold">Berhenti</button>
    </div>

    @if (auth()->user()->role === 'kupt')
    <div class="kai-card p-4">
        <label class="mb-1 block text-sm font-semibold" for="manual">Input kode sarpras manual</label>
        <form method="GET" action="{{ route('aset.index') }}" class="flex gap-2">
            <input id="manual" name="q" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 font-mono text-sm">
            <button class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white">Cari</button>
        </form>
    </div>
    @endif

    
</div>
@endsection



