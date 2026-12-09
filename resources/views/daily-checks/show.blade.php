@extends('layouts.app')
@section('title', 'Pemeriksaan harian '.$keretaApi->nomor_ka)
@section('content')
<div class="space-y-4">
    <div class="kai-page-head"><div><p class="kai-eyebrow">{{ $tanggal }}</p><h1 class="kai-page-title">{{ $keretaApi->nomor_ka }} · {{ $keretaApi->nama_ka }}</h1></div></div>
    <div class="kai-card p-4 font-semibold">{{ $lolos ? 'Lolos pemeriksaan' : 'Belum lolos pemeriksaan' }}</div>
    @if ($legacy)<p>Data lama tidak memiliki snapshot formasi; kelengkapan pemeriksaan tidak dapat dipastikan.</p>@endif
    @forelse ($formations as $formation)
        @php $item = $check?->items->firstWhere('aset_sarpras_id', $formation->aset_sarpras_id); $canEdit = in_array(auth()->user()->role, ['dc', 'kupt']) && (int) $formation->aset->unit_induk_id === (int) auth()->user()->unit_kerja_id; @endphp
        <section class="kai-card p-4">
            <h2 class="font-semibold text-kai-navy">{{ $formation->aset->kode_sarpras }} · {{ $formation->aset->nama_aset }}</h2>
            @if ($item)
                <p class="mt-2 text-sm">Hasil: {{ $item->hasil }} · Petugas: {{ $item->petugas?->nama_lengkap ?? 'Tidak diketahui' }}</p>
                @if ($legacy && $item->deskripsi_temuan)<p>Temuan lama: {{ $item->deskripsi_temuan }}</p>@endif
                @foreach ($findings[$item->id] ?? [] as $finding)
                    <div class="mt-3 border-t pt-3"><p>{{ $finding->lokasi }}: {{ $finding->deskripsi }}</p>
                        @if ($finding->selesai_pada)
                            <p>Selesai: {{ $finding->catatan_penyelesaian }}</p>
                            @if ($finding->foto_penyelesaian)<a href="{{ asset('storage/'.$finding->foto_penyelesaian) }}">Foto penyelesaian</a>@endif
                        @elseif ($canEdit)
                            <form method="POST" action="{{ route('daily-checks.findings.resolve', $finding->id) }}" enctype="multipart/form-data" class="mt-2 space-y-2">@csrf
                                <label class="kai-label">Catatan penyelesaian <textarea name="catatan_penyelesaian" required class="kai-field"></textarea></label>
                                <label class="kai-label">Foto penyelesaian (opsional) <input type="file" name="foto_penyelesaian" accept="image/*" class="kai-field"></label>
                                <button class="kai-btn kai-btn-primary">Selesaikan temuan</button>
                            </form>
                        @else <p>Belum selesai</p> @endif
                    </div>
                @endforeach
                @if ($item->hasil === 'temuan' && empty($findings[$item->id]))<p>Temuan lama belum memiliki rincian penyelesaian.</p>@endif
            @elseif ($canEdit)
                <form method="POST" action="{{ route('daily-checks.items.store', $keretaApi) }}" class="mt-3 space-y-3" x-data="{ hasil: 'baik', findings: [{lokasi:'', deskripsi:''}] }">@csrf
                    <input type="hidden" name="tanggal" value="{{ $tanggal }}"><input type="hidden" name="aset_sarpras_id" value="{{ $formation->aset_sarpras_id }}">
                    <label class="kai-label">Hasil <select name="hasil" x-model="hasil" class="kai-field"><option value="baik">Baik</option><option value="temuan">Temuan</option></select></label>
                    <template x-if="hasil === 'temuan'"><div class="space-y-3"><template x-for="(finding, i) in findings" :key="i"><div class="space-y-2">
                        <label class="kai-label">Lokasi / komponen <input :name="`findings[${i}][lokasi]`" x-model="finding.lokasi" required class="kai-field"></label>
                        <label class="kai-label">Deskripsi <textarea :name="`findings[${i}][deskripsi]`" x-model="finding.deskripsi" required class="kai-field"></textarea></label>
                        <button type="button" x-show="findings.length > 1" @click="findings.splice(i, 1)">Hapus temuan</button>
                    </div></template><button type="button" @click="findings.push({lokasi:'', deskripsi:''})">Tambah temuan</button></div></template>
                    <button class="kai-btn kai-btn-primary">Simpan pemeriksaan</button>
                </form>
            @else <p class="mt-2">Belum diperiksa.</p> @endif
        </section>
    @empty <p>Formasi belum tersedia; pemeriksaan belum dapat dinyatakan lolos.</p> @endforelse
</div>
@endsection
