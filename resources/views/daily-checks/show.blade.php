@extends('layouts.app')

@section('title', 'Daily Check '.$keretaApi->nomor_ka)

@section('content')
<div class="space-y-4">
    <div class="kai-page-head">
        <div>
            <p class="kai-eyebrow">{{ $tanggal }}</p>
            <h1 class="kai-page-title">{{ $keretaApi->nomor_ka }} · {{ $keretaApi->nama_ka }}</h1>
        </div>
    </div>

    @foreach ($formations as $formation)
        @php $item = $check?->items->firstWhere('aset_sarpras_id', $formation->aset_sarpras_id); @endphp
        <section class="kai-card p-4">
            <h2 class="font-semibold text-kai-navy">{{ $formation->aset->kode_sarpras }} · {{ $formation->aset->nama_aset }}</h2>
            @if ($item)
                <p class="mt-2 text-sm text-slate-600">Hasil: {{ $item->hasil }}@if ($item->ticket_id) · Tiket #{{ $item->ticket_id }}@endif</p>
            @else
                <form method="POST" action="{{ route('daily-checks.items.store', $keretaApi) }}" enctype="multipart/form-data" class="mt-3 grid gap-3 sm:grid-cols-2">
                    @csrf
                    <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                    <input type="hidden" name="aset_sarpras_id" value="{{ $formation->aset_sarpras_id }}">
                    <label class="kai-label">Hasil
                        <select name="hasil" x-data="{}" x-on:change="$dispatch('daily-hasil-change', { value: $el.value })" class="kai-field">
                            <option value="baik">Baik</option>
                            <option value="temuan">Temuan</option>
                        </select>
                    </label>
                    <label class="kai-label">Dampak operasional
                        <select name="dampak_operasi" class="kai-field">
                            <option value="normal">Normal</option>
                            <option value="pembatasan_kecepatan">Pembatasan kecepatan</option>
                            <option value="siap_operasi_terbatas">Siap operasi terbatas</option>
                            <option value="tidak_laik_operasi">Tidak laik operasi</option>
                        </select>
                    </label>
                    <label class="kai-label sm:col-span-2">Deskripsi temuan <textarea name="deskripsi_temuan" rows="2" class="kai-field"></textarea></label>
                    <label class="kai-label sm:col-span-2">Foto awal (opsional) <input type="file" name="foto_awal" accept="image/*" class="kai-field"></label>
                    <button class="kai-btn kai-btn-primary">Simpan</button>
                </form>
            @endif
        </section>
    @endforeach
</div>
@endsection
