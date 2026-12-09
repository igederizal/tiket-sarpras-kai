@extends('layouts.app')

@section('title', 'Buat Tiket')

@section('content')
<div
    x-data="ticketForm({
        autocompleteUrl: @js(route('aset.autocomplete')),
        checkUrl: @js(route('tickets.check-active')),
        submitUrl: @js(route('tickets.store')),
        assetKey: @js(old('aset_id', $asset?->kode_sarpras)),
        assetLabel: @js($asset?->displayName()),
        nipp: @js($user->nipp),
        nama: @js($user->nama_lengkap),
        draftKey: @js('kai.draft.ticket.'.$user->id),
        priorities: @js(\App\Services\TicketService::IMPACT_PRIORITY),
    })"
    class="space-y-4"
    @formation-asset-selected.window="setAssetFromFormation($event.detail)"
>
    <div x-show="offline" x-cloak class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-800">
        Koneksi terputus. Isian dan foto tersimpan otomatis sebagai <b>Draft Offline</b> di perangkat ini.
    </div>

    <div x-show="draftNotice" x-cloak class="rounded-xl border border-sky-300 bg-sky-50 p-3 text-sm text-sky-900">
        <p x-text="draftNotice"></p>
        <ul x-show="submitErrors.length" class="mt-1 list-disc pl-5 text-xs">
            <template x-for="error in submitErrors" :key="error">
                <li x-text="error"></li>
            </template>
        </ul>
    </div>

    <div class="kai-page-head">
        <div>
            <p class="kai-eyebrow">Layanan pemeliharaan sarpras</p>
            <h1 class="kai-page-title mt-1">Buat Laporan Temuan</h1>
            <p class="kai-page-subtitle">Pelapor: <span class="font-semibold text-kai-navy">{{ $user->nama_lengkap }}</span> · NIPP {{ $user->nipp }}</p>
        </div>
        <button type="button" x-on:click="openScanner" class="kai-btn kai-btn-dark">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7V4h3M20 7V4h-3M4 17v3h3M20 17v3h-3"/><rect x="8" y="8" width="8" height="8" rx="1"/></svg>
            Scan QR Aset
        </button>
    </div>

    @if ($activeTicket)
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
            Perhatian: aset ini sudah punya tiket aktif <b>{{ $activeTicket->nomor_tiket }}</b> ({{ $activeTicket->status_tiket }}).
        </div>
    @endif

    <div id="scan-overlay" x-show="scannerOpen" x-cloak class="fixed inset-0 z-50 flex flex-col bg-black/90 p-4 sm:items-center sm:justify-center">
        <div class="w-full max-w-sm">
            <div class="mb-2 flex items-center justify-between text-white">
                <p class="text-sm font-bold">Arahkan kamera ke QR aset</p>
                <button type="button" x-on:click="stopScanner" class="rounded border border-white/30 px-2 py-1 text-xs">Tutup</button>
            </div>
            <div id="qr-reader" class="overflow-hidden rounded-xl bg-white"></div>
            <p x-show="scannerError" x-text="scannerError" class="mt-2 text-center text-xs text-rose-300"></p>
            <p class="mt-2 text-center text-xs text-slate-400">QR aset dari label atau URL stiker dapat dipindai.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data"
          x-on:submit.prevent="submitForm()" class="space-y-4">
        @csrf

        <section class="space-y-4 kai-card p-5 sm:p-6">
            <div class="kai-divider-heading">Informasi temuan</div>
            <div class="mb-2 grid gap-3 sm:grid-cols-2" x-data="ticketTrainPicker({
                trains: @js($trains),
                assetUrl: @js(route('trains.assets', ['keretaApi' => '__ID__'])),
            })">
                <input type="hidden" name="kereta_api_id" :value="manual ? '' : trainId">
                <input type="hidden" name="nomor_ka" :value="manual ? '' : (selectedTrain()?.nomor_ka || '')">
                <input type="hidden" name="nama_ka" :value="manual ? '' : (selectedTrain()?.nama_ka || '')">
                <input type="hidden" name="nomor_sarana" :value="serial">
                <input type="hidden" name="sarana_manual" :value="manual ? '1' : ''">
                <div>
                    <label class="kai-label" for="kereta_api_id">Nomor KA</label>
                    <select id="kereta_api_id" x-ref="trainSelect" class="kai-field">
                        <option value="">Pilih KA</option>
                        @foreach ($trains as $train)
                            <option value="{{ $train->id }}">{{ $train->nomor_ka }} · {{ $train->nama_ka }}</option>
                        @endforeach
                    </select>
                    <p class="kai-field mt-2 bg-slate-50" x-text="selectedTrain()?.nama_ka || 'Nama KA terisi otomatis'"></p>
                </div>
                <div x-show="trainId && ! manual" x-cloak>
                    <label class="kai-label" for="nomor_sarana_formasi">Nomor sarana formasi</label>
                    <select id="nomor_sarana_formasi" x-ref="assetSelect" class="kai-field">
                        <option value="">Pilih sarana</option>
                    </select>
                </div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="manual"> Sarana tidak ada di daftar</label>
                <div x-show="manual" x-cloak>
                    <label class="kai-label" for="nomor_sarana_manual">Nomor sarana manual</label>
                    <input id="nomor_sarana_manual" x-model="serial" class="kai-field" placeholder="Contoh: K1 XL 0 99 99">
                </div>
            </div>
            <div>
                <label class="kai-label" for="aset-select">Kode / nama aset <span class="text-orange-600">*</span></label>
                <select id="aset-select" name="aset_id" class="kai-field"></select>
                @error('aset_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror

                <template x-if="selectedAsset">
                    <div class="mt-2 rounded-lg bg-slate-50 p-3 text-xs text-slate-600">
                        <p class="font-semibold text-slate-800" x-text="selectedAsset.kode_sarpras + (selectedAsset.nama_aset && selectedAsset.nama_aset !== selectedAsset.kode_sarpras ? ' - ' + selectedAsset.nama_aset : '')"></p>
                        <p x-text="selectedAsset.unit + ' - kondisi: ' + selectedAsset.status_kondisi"></p>
                    </div>
                </template>

                <template x-if="duplicate">
                    <div class="mt-2 rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
                        <p class="font-bold">Tiket aktif terdeteksi</p>
                        <p x-text="duplicate.nomor_tiket + ' (' + duplicate.status_tiket + ') - ' + duplicate.judul_keluhan"></p>
                        <template x-for="ticket in duplicate.summaries || []" :key="ticket.nomor_tiket"><p x-text="ticket.nomor_tiket + ' · ' + (ticket.komponen || '-') + ' · ' + ticket.lokasi_temuan + ' · ' + ticket.judul_keluhan"></p></template>
                        <a class="mt-1 inline-block font-semibold underline" x-bind:href="duplicate.url">Buka tiket tersebut</a>
                        <label class="mt-2 flex items-center gap-2 font-semibold">
                            <input type="checkbox" name="konfirmasi_duplikat" value="1" x-model="confirmDuplicate" class="size-4 rounded border-rose-300">
                            Tetap buat tiket baru
                        </label>
                    </div>
                </template>
            </div>

            <div>
                <label class="kai-label" for="komponen-select">Komponen <span class="text-orange-600">*</span></label>
                <select id="komponen-select" name="komponen" class="kai-field" required>
                    <option value="">Pilih komponen</option>
                    @foreach (\App\Models\Ticket::KOMPONEN_OPTIONS as $komponen)
                        <option value="{{ $komponen }}" @selected(old('komponen') === $komponen)>{{ $komponen }}</option>
                    @endforeach
                </select>
                <div x-show="form.komponen === 'Lainnya'" x-cloak class="mt-2">
                    <label class="kai-label" for="komponen_lainnya">Nama komponen</label>
                    <input id="komponen_lainnya" name="komponen_lainnya" x-model="form.komponen_lainnya" maxlength="100"
                           placeholder="Contoh: Karpet lantai" class="kai-field">
                </div>
                @error('komponen') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                @error('komponen_lainnya') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="kai-label" for="judul_keluhan">Judul keluhan <span class="text-orange-600">*</span></label>
                <input id="judul_keluhan" name="judul_keluhan" x-model="form.judul_keluhan" maxlength="200" required placeholder="Ringkas masalah yang ditemukan"
                       class="kai-field">
            </div>

            <div>
                <label class="kai-label" for="deskripsi_temuan">Deskripsi temuan <span class="text-orange-600">*</span></label>
                <textarea id="deskripsi_temuan" name="deskripsi_temuan" x-model="form.deskripsi_temuan" rows="4" required maxlength="3000" placeholder="Jelaskan kondisi, gejala, dan tindakan awal bila ada..."
                          class="kai-field resize-y"></textarea>
            </div>

            <div>
                <label class="kai-label" for="lokasi_temuan">Lokasi temuan <span class="text-orange-600">*</span></label>
                <input id="lokasi_temuan" name="lokasi_temuan" x-model="form.lokasi_temuan" required maxlength="200" placeholder="Contoh: Depo Lokomotif, jalur 3"
                       class="kai-field">
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="kai-label" for="dampak_operasi">Dampak operasi</label>
                    <select id="dampak_operasi" name="dampak_operasi" x-model="form.dampak_operasi" class="kai-field">
                        <option value="normal">Normal</option>
                        <option value="pembatasan_kecepatan">Pembatasan kecepatan</option>
                        <option value="siap_operasi_terbatas">Siap operasi terbatas</option>
                        <option value="tidak_laik_operasi">Tidak laik operasi</option>
                    </select>
                </div>
                <div>
                    <span class="kai-label">Urgensi otomatis / SLA</span>
                    <p class="kai-field" x-text="config.priorities[form.dampak_operasi]?.urgensi + ' / ' + config.priorities[form.dampak_operasi]?.jam + ' jam'"></p>
                </div>
            </div>
        </section>

        <section class="kai-card p-5 sm:p-6">
            <div class="kai-divider-heading">Dokumentasi lapangan</div>
            <label class="kai-label mt-4" for="foto_awal">Foto awal <span class="font-normal text-kai-muted">(watermark otomatis)</span></label>
            <input id="foto_awal" type="file" accept="image/*"
                    x-on:change="handlePhoto($event, 'awal')"
                    class="kai-field border-dashed py-3">
            <label for="foto_kamera" class="kai-btn kai-btn-dark mt-3 inline-flex cursor-pointer">Ambil Foto dari Kamera</label>
            <input id="foto_kamera" type="file" accept="image/*" capture="environment" class="sr-only"
                   x-on:change="handlePhoto($event, 'awal')">
            <p class="mt-2 text-xs text-kai-muted">Di ponsel, tombol kamera membuka kamera belakang jika didukung perangkat.</p>
            <p class="mt-2 flex items-center gap-2 text-xs text-kai-muted"><span class="kai-status-dot"></span>Watermark mencatat waktu, petugas, kode aset, dan koordinat GPS.</p>
            <div class="mt-2 flex flex-wrap gap-2">
                <template x-for="src in previews.awal" :key="src">
                    <img x-bind:src="src" class="size-20 rounded-lg object-cover border border-slate-200" alt="Pratinjau foto awal">
                </template>
            </div>
            <p x-show="photoBusy" x-cloak class="text-xs text-slate-500">Menyiapkan watermark foto...</p>
        </section>

        <div x-show="draftAvailable" x-cloak class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
            <span>Ditemukan draft tersimpan<span x-show="draftHasPhotos"> (termasuk foto)</span>.</span>
            <div class="flex gap-2">
                <button type="button" x-on:click="restoreDraft()" class="rounded-lg bg-sky-600 px-3 py-1.5 text-xs font-semibold text-white">Pulihkan</button>
                <button type="button" x-on:click="syncDraft(false)" :disabled="submitting" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white disabled:opacity-50">Kirim Draft Tersimpan</button>
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            <button type="submit" :disabled="photoBusy || submitting || (duplicate && !confirmDuplicate)"
                    class="rounded-lg bg-orange-500 px-5 py-2.5 text-sm font-bold text-white disabled:opacity-50">
                <span x-show="!submitting">Kirim Tiket</span>
                <span x-show="submitting" x-cloak>Mengirim...</span>
            </button>
            <button type="button" x-on:click="saveDraft(true)" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold">Simpan Draft</button>
            <a href="{{ route('tickets.index') }}" class="rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-500">Batal</a>
        </div>
        <p class="text-xs text-slate-400">Isian dan foto ber-watermark tersimpan otomatis di perangkat (IndexedDB) setiap mengetik, dan dikirim ulang saat koneksi pulih.</p>
    </form>
</div>
@endsection




