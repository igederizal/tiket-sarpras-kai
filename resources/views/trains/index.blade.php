@extends('layouts.app')

@section('title', 'Formasi KA')

@section('content')
<div class="space-y-4">
    <div class="kai-page-head"><div><p class="kai-eyebrow">Operasional kereta</p><h1 class="kai-page-title">Daftar KA dan Formasi</h1></div></div>
    @foreach ($trains as $train)
        <section class="kai-card p-5">
            <h2 class="font-bold text-kai-navy">{{ $train->nomor_ka }} · {{ $train->nama_ka }}</h2>
            <p class="text-sm text-slate-500">{{ $train->relasi }}</p>
            <form method="POST" action="{{ route('trains.update', $train) }}" class="mt-4 space-y-3">
                @csrf @method('PUT')
                <label class="kai-label">Tanggal berlaku <input type="date" name="berlaku_pada" value="{{ now()->toDateString() }}" required class="kai-field"></label>
                <fieldset class="grid gap-2 sm:grid-cols-2">
                    <legend class="kai-label">Pilih sarana formasi berurutan</legend>
                    @foreach ($assets as $asset)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="aset_ids[]" value="{{ $asset->id }}" @checked($train->formasi->contains('aset_sarpras_id', $asset->id))>
                            {{ $asset->kode_sarpras }} · {{ $asset->nama_aset }}
                        </label>
                    @endforeach
                </fieldset>
                <button class="kai-btn kai-btn-primary">Simpan formasi</button>
            </form>
            <div class="mt-4 border-t pt-3"><h3 class="text-sm font-semibold">Riwayat perubahan</h3>
                <ul class="mt-2 space-y-1 text-xs text-slate-600">
                    @foreach ($train->riwayat->take(10) as $entry)
                        <li>{{ $entry->diubah_pada->format('d/m/Y H:i') }} · {{ $entry->user?->nama_lengkap }} · {{ $entry->aksi }} {{ $entry->aset?->kode_sarpras }} · berlaku {{ $entry->berlaku_pada->format('d/m/Y') }}</li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endforeach
</div>
@endsection
