@extends('layouts.app')

@section('title', $inspection->nomor_inspeksi)

@section('content')
<div class="space-y-4">
    <div class="kai-card p-5">
        <p class="font-mono text-xs text-slate-400">{{ $inspection->nomor_inspeksi }}</p>
        <h1 class="text-lg font-bold text-kai-navy">{{ $inspection->aset?->kode_sarpras }} - {{ $inspection->aset?->nama_aset }}</h1>
        <p class="text-sm text-slate-500">Shift {{ $inspection->shift }} - {{ $inspection->tanggal_inspeksi?->format('d M Y') }} - {{ $inspection->tka?->nama_lengkap }}</p>
        @if ($inspection->catatan)
            <p class="mt-3 rounded-lg bg-slate-50 p-3 text-sm text-slate-600">{{ $inspection->catatan }}</p>
        @endif
    </div>

    <section class="kai-card overflow-hidden">
        <h2 class="border-b border-slate-100 px-4 py-3 text-sm font-bold uppercase tracking-wide text-slate-600">Hasil checklist</h2>
        <ul class="divide-y divide-slate-100">
            @foreach ($inspection->details as $detail)
                <li class="flex items-start justify-between gap-3 px-4 py-3">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-700">{{ $detail->item_checklist }}</p>
                        @if ($detail->keterangan)
                            <p class="text-xs text-slate-500">{{ $detail->keterangan }}</p>
                        @endif
                        @if ($detail->ticket)
                            <a href="{{ route('tickets.show', $detail->ticket) }}" class="text-xs font-semibold text-orange-600">Tiket: {{ $detail->ticket->nomor_tiket }}</a>
                        @endif
                    </div>
                    <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-bold uppercase
                        {{ $detail->hasil === 'baik' ? 'bg-emerald-100 text-emerald-700' : ($detail->hasil === 'tidak_laik' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                        {{ str_replace('_', ' ', $detail->hasil) }}
                    </span>
                </li>
            @endforeach
        </ul>
    </section>

    <a href="{{ route('inspeksi.index') }}" class="inline-block rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold">Kembali ke daftar</a>
</div>
@endsection


