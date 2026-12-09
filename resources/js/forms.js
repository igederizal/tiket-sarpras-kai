import Alpine from 'alpinejs';
import { saveDraftRecord, loadDraftRecord, removeDraftRecord } from './draft-store';

function fileToDataUrl(file) {
    return new Promise((resolve) => {
        const reader = new FileReader();
        reader.onload = () => resolve(reader.result);
        reader.onerror = () => resolve(null);
        reader.readAsDataURL(file);
    });
}

function dataUrlToFile(dataUrl, name) {
    const [header, base64] = dataUrl.split(',');
    const mime = (header.match(/data:(.*?);/) || [])[1] || 'image/jpeg';
    const binary = atob(base64 || '');
    const bytes = new Uint8Array(binary.length);

    for (let i = 0; i < binary.length; i++) {
        bytes[i] = binary.charCodeAt(i);
    }

    return new File([bytes], name, { type: mime });
}

Alpine.data('ticketForm', (config) => ({
    config,
    form: {
        judul_keluhan: '',
        deskripsi_temuan: '',
        lokasi_temuan: '',
        dampak_operasi: 'normal',
        komponen: '',
        komponen_lainnya: '',
    },
    selectedAsset: null,
    duplicate: null,
    confirmDuplicate: false,
    offline: !navigator.onLine,
    draftAvailable: false,
    draftHasPhotos: false,
    draftNotice: '',
    submitErrors: [],
    previews: { awal: [] },
    photoData: { awal: [] },
    photoBusy: false,
    submitting: false,
    scannerOpen: false,
    scannerError: '',
    scanner: null,
    select: null,
    komponenSelect: null,
    draftTimer: null,
    draftDebounce: null,

    setAssetFromFormation(asset) {
        if (!asset?.kode_sarpras) {
            return;
        }

        this.select.addOption({
            kode_sarpras: asset.kode_sarpras,
            nama_aset: asset.nama_aset || '',
        });
        this.select.setValue(asset.kode_sarpras, true);
        this.form.aset_id = asset.kode_sarpras;
        this.checkDuplicate(asset.kode_sarpras);
        this.queueDraft();
    },

    init() {
        this.offline = !navigator.onLine;

        this.select = new window.TomSelect('#aset-select', {
            valueField: 'kode_sarpras',
            labelField: 'kode_sarpras',
            searchField: ['kode_sarpras', 'nama_aset'],
            loadThrottle: 300,
            maxOptions: 20,
            placeholder: 'Ketik kode sarpras atau nama aset...',
            render: {
                option: (item, escape) => {
                    const kode = escape(item.kode_sarpras || '');
                    const nama = escape(item.nama_aset || '');
                    const namaBerbeda = item.nama_aset && item.nama_aset !== item.kode_sarpras;

                    return `<div class="py-2 px-2"><div class="font-mono font-bold">${kode}</div>${namaBerbeda ? `<div class="text-xs text-slate-500">${nama}</div>` : ''}</div>`;
                },
                option_create: (data, escape) => `<div class="create py-2 px-2">Cari: <strong>${escape(data.input)}</strong></div>`,
            },
            load: async (query, callback) => {
                try {
                    const res = await fetch(this.config.autocompleteUrl + '?q=' + encodeURIComponent(query), { headers: { Accept: 'application/json' } });
                    const json = await res.json();
                    callback(json.data || []);
                } catch (e) {
                    callback();
                }
            },
            onChange: (value) => {
                this.form.aset_id = value;
                this.checkDuplicate(value);
                this.queueDraft();
            },
        });

        this.komponenSelect = new window.TomSelect('#komponen-select', {
            create: false,
            maxItems: 1,
            allowEmptyOption: true,
            placeholder: 'Pilih komponen...',
            onChange: (value) => {
                this.form.komponen = value;
                if (value !== 'Lainnya') {
                    this.form.komponen_lainnya = '';
                }
            },
        });

        if (this.config.assetKey) {
            this.select.addOption({ kode_sarpras: this.config.assetKey, nama_aset: this.config.assetLabel || '' });
            this.select.setValue(this.config.assetKey, true);
            this.checkDuplicate(this.config.assetKey);
        }

        this.form.aset_id = this.select.getValue();
        this.form.komponen = this.komponenSelect.getValue();

        ['judul_keluhan', 'deskripsi_temuan', 'lokasi_temuan', 'dampak_operasi', 'komponen', 'komponen_lainnya'].forEach((field) => {
            this.$watch('form.' + field, () => this.queueDraft());
        });

        this.$watch('offline', (value) => {
            if (value) {
                this.saveDraft(true);
                this.draftNotice = 'Koneksi terputus. Laporan tersimpan sebagai Draft Offline di perangkat ini.';
            } else if (this.draftAvailable) {
                this.syncDraft(true);
            }
        });

        this.loadDraft();

        this.draftTimer = setInterval(() => this.saveDraft(false), 20000);
    },

    async checkDuplicate(value) {
        this.duplicate = null;
        this.confirmDuplicate = false;

        if (!value) {
            return;
        }

        try {
            const res = await fetch(this.config.checkUrl + '?kode_sarpras=' + encodeURIComponent(value), { headers: { Accept: 'application/json' } });

            if (!res.ok) {
                return;
            }

            const json = await res.json();
            this.selectedAsset = json.aset;
            this.duplicate = json.duplikat ? json.ticket : null;
            if (this.duplicate) this.duplicate.summaries = json.tickets || [];
        } catch (e) {
            // offline: lewati pemeriksaan server
        }
    },

    async handlePhoto(event, kind) {
        const input = event.target;

        if (!input.files.length) {
            return;
        }

        this.photoBusy = true;

        try {
            const { files } = await window.KAI.watermarkFiles(input, {
                nipp: this.config.nipp,
                nama: this.config.nama,
                kode_sarpras: this.form.aset_id || this.config.assetKey,
            });

            const dataUrls = [];

            for (const file of files) {
                const dataUrl = await fileToDataUrl(file);
                if (dataUrl) {
                    dataUrls.push(dataUrl);
                }
            }

            this.photoData[kind] = dataUrls;
            this.previews[kind] = dataUrls.length ? dataUrls : files.map((file) => URL.createObjectURL(file));
            await this.saveDraft(true);
        } finally {
            this.photoBusy = false;
        }
    },

    draftPayload() {
        const aset = this.form.aset_id || (this.select ? this.select.getValue() : null);
        const photos = { awal: this.photoData.awal };

        return {
            form: { ...this.form, aset_id: aset },
            aset,
            photos,
            savedAt: Date.now(),
        };
    },

    hasContent(payload) {
        if (!payload) {
            return false;
        }

        const f = payload.form || {};

        return Boolean(payload.aset)
            || (payload.photos && (payload.photos.awal || []).length > 0)
            || ['judul_keluhan', 'deskripsi_temuan', 'lokasi_temuan'].some((key) => (f[key] || '').trim() !== '');
    },

    async saveDraft(force) {
        if (!force && this.offline === false && !this.hasContent(this.draftPayload())) {
            return;
        }

        const payload = this.draftPayload();

        if (!this.hasContent(payload)) {
            return;
        }

        await saveDraftRecord(this.config.draftKey, payload);
        this.draftAvailable = true;
        this.draftHasPhotos = (payload.photos.awal || []).length > 0;
    },

    queueDraft() {
        clearTimeout(this.draftDebounce);
        this.draftDebounce = setTimeout(() => this.saveDraft(true), 800);
    },

    async loadDraft() {
        try {
            const record = await loadDraftRecord(this.config.draftKey);

            if (record && this.hasContent(record)) {
                this.pendingDraft = record;
                this.draftAvailable = true;
                this.draftHasPhotos = ((record.photos || {}).awal || []).length > 0;
            }
        } catch (e) {
            this.draftAvailable = false;
        }
    },

    applyDraft(record) {
        if (!record) {
            return;
        }

        this.form = { ...this.form, ...(record.form || {}) };

        if (this.komponenSelect) {
            this.komponenSelect.setValue(this.form.komponen || '', true);
        }

        const aset = record.aset || (record.form || {}).aset_id;
        if (aset) {
            this.select.addOption({ kode_sarpras: aset, nama_aset: '' });
            this.select.setValue(aset, true);
            this.form.aset_id = aset;
        }

        const photos = ((record.photos || {}).awal || []);
        if (photos.length) {
            this.photoData.awal = photos;
            this.previews.awal = photos;
        }
    },

    async restoreDraft() {
        try {
            const record = this.pendingDraft || await loadDraftRecord(this.config.draftKey);
            this.applyDraft(record);
            this.draftAvailable = false;
            this.draftNotice = 'Draft dipulihkan. Periksa kembali sebelum mengirim.';
        } catch (e) {
            // draft rusak, abaikan
        }
    },

    buildFormData() {
        const data = new FormData();
        const aset = this.form.aset_id || (this.select ? this.select.getValue() : '');

        data.append('aset_id', aset || '');
        data.append('judul_keluhan', this.form.judul_keluhan || '');
        data.append('deskripsi_temuan', this.form.deskripsi_temuan || '');
        data.append('lokasi_temuan', this.form.lokasi_temuan || '');
        data.append('dampak_operasi', this.form.dampak_operasi || 'normal');
        data.append('komponen', this.form.komponen || '');
        data.append('komponen_lainnya', this.form.komponen === 'Lainnya' ? (this.form.komponen_lainnya || '') : '');

        ['kereta_api_id', 'nomor_ka', 'nama_ka', 'nomor_sarana', 'sarana_manual'].forEach((field) => {
            const input = this.$el.querySelector('input[type="hidden"][name="' + field + '"]');
            if (input && input.value !== '') {
                data.append(field, input.value);
            }
        });

        if (this.confirmDuplicate) {
            data.append('konfirmasi_duplikat', '1');
        }

        (this.photoData.awal || []).forEach((dataUrl, index) => {
            data.append('foto_awal', dataUrlToFile(dataUrl, `foto-awal-${index + 1}.jpg`));
        });

        return data;
    },

    async postTicket() {
        const response = await fetch(this.config.submitUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            },
            body: this.buildFormData(),
        });

        const json = await response.json().catch(() => ({}));

        return { response, json };
    },

    async submitForm() {
        if (this.duplicate && !this.confirmDuplicate) {
            return;
        }

        if (this.photoBusy || this.submitting) {
            return;
        }

        this.submitErrors = [];

        if (!navigator.onLine) {
            await this.saveDraft(true);
            this.draftNotice = 'Koneksi terputus. Laporan tersimpan sebagai Draft Offline di perangkat ini.';
            return;
        }

        await this.saveDraft(true);
        this.submitting = true;

        try {
            const { response, json } = await this.postTicket();

            if (response.ok && json.redirect) {
                await removeDraftRecord(this.config.draftKey);
                window.location.href = json.redirect;
                return;
            }

            if (response.status === 422) {
                this.submitErrors = Object.values(json.errors || {}).flat();
                this.draftNotice = 'Periksa kembali isian Anda. Draft tetap tersimpan di perangkat.';
                return;
            }

            this.draftNotice = 'Gagal mengirim laporan. Tersimpan sebagai Draft Offline — kirim ulang saat koneksi stabil.';
        } catch (e) {
            this.draftNotice = 'Koneksi gagal. Laporan tersimpan sebagai Draft Offline di perangkat ini.';
        } finally {
            this.submitting = false;
        }
    },

    async syncDraft(auto) {
        if (this.submitting) {
            return;
        }

        if (!navigator.onLine) {
            this.draftNotice = 'Masih offline. Draft tetap tersimpan di perangkat.';
            return;
        }

        try {
            const record = this.pendingDraft || await loadDraftRecord(this.config.draftKey);

            if (!record || !this.hasContent(record)) {
                this.draftNotice = 'Tidak ada draft tersimpan.';
                return;
            }

            this.applyDraft(record);
            this.pendingDraft = record;
            this.submitting = true;

            const { response, json } = await this.postTicket();

            if (response.ok && json.redirect) {
                await removeDraftRecord(this.config.draftKey);
                window.location.href = json.redirect;
                return;
            }

            if (response.status === 422) {
                this.submitErrors = Object.values(json.errors || {}).flat();
                this.draftNotice = 'Draft terkirim namun ditolak validasi. Periksa isian lalu kirim ulang.';
                return;
            }

            this.draftNotice = 'Draft belum berhasil dikirim. Coba lagi nanti.';
        } catch (e) {
            this.draftNotice = 'Gagal mengirim draft. Periksa koneksi Anda.';
        } finally {
            this.submitting = false;
            if (auto) {
                this.draftAvailable = true;
            }
        }
    },

    openScanner() {
        this.scannerOpen = true;
        this.scannerError = '';

        this.$nextTick(async () => {
            try {
                this.scanner = window.KAI.initScanner('qr-reader', {
                    onDecode: (text) => {
                        const key = window.KAI.extractAsetKey(text);
                        this.select.addOption({ kode_sarpras: key, nama_aset: '' });
                        this.select.setValue(key, true);
                        this.form.aset_id = key;
                        this.checkDuplicate(key);
                        this.queueDraft();
                        this.stopScanner();
                    },
                    onError: (err) => {
                        this.scannerError = err && err.message ? err.message : '';
                    },
                });

                await this.scanner.start();
            } catch (e) {
                this.scannerError = 'Kamera tidak dapat diakses. Gunakan pencarian manual.';
            }
        });
    },

    async stopScanner() {
        this.scannerOpen = false;

        if (this.scanner) {
            await this.scanner.stop();
        }
    },
}));

Alpine.data('ticketTrainPicker', (config) => ({
    trains: config.trains,
    assetUrl: config.assetUrl,
    trainId: '',
    serial: '',
    manual: false,
    assets: [],
    trainSelect: null,
    assetSelect: null,

    init() {
        this.$nextTick(() => {
            this.trainSelect = new window.TomSelect(this.$refs.trainSelect, {
                create: false,
                maxItems: 1,
                allowEmptyOption: true,
                placeholder: 'Ketik nomor atau nama KA...',
                onChange: (value) => {
                    this.trainId = value;
                    this.loadAssets();
                },
            });

            this.assetSelect = new window.TomSelect(this.$refs.assetSelect, {
                create: false,
                maxItems: 1,
                allowEmptyOption: true,
                valueField: 'kode_sarpras',
                labelField: 'label',
                searchField: ['kode_sarpras', 'nama_aset'],
                placeholder: 'Ketik nomor sarana...',
                onChange: (value) => {
                    this.serial = value;
                    const asset = this.assets.find((item) => String(item.kode_sarpras) === String(value));
                    if (asset) {
                        this.$dispatch('formation-asset-selected', asset);
                    }
                },
            });

            this.syncAssetOptions();
        });

        this.$watch('manual', (value) => {
            if (value) {
                this.clearTrain();
            }
        });
    },

    selectedTrain() {
        return this.trains.find((item) => String(item.id) === String(this.trainId)) || null;
    },

    async loadAssets() {
        if (!this.trainId) {
            this.assets = [];
            this.serial = '';
            this.$nextTick(() => this.syncAssetOptions());
            return;
        }

        const trainId = this.trainId;

        try {
            const response = await fetch(this.assetUrl.replace('__ID__', encodeURIComponent(trainId)), { headers: { Accept: 'application/json' } });
            const payload = await response.json();

            if (String(this.trainId) !== String(trainId)) {
                return;
            }

            this.assets = Array.isArray(payload) ? payload : [];
        } catch (error) {
            if (String(this.trainId) !== String(trainId)) {
                return;
            }

            this.assets = [];
        }

        this.serial = '';
        this.$nextTick(() => this.syncAssetOptions());
    },

    syncAssetOptions() {
        if (!this.assetSelect) {
            return;
        }

        this.assetSelect.clearOptions();
        this.assets.forEach((asset) => {
            const label = asset.nama_aset && asset.nama_aset !== asset.kode_sarpras
                ? asset.kode_sarpras + ' · ' + asset.nama_aset
                : asset.kode_sarpras;

            this.assetSelect.addOption({
                kode_sarpras: asset.kode_sarpras,
                nama_aset: asset.nama_aset || '',
                label,
            });
        });
        this.assetSelect.refreshOptions(false);
        this.assetSelect.setValue('', true);
    },

    clearTrain() {
        this.trainId = '';
        this.serial = '';
        this.assets = [];

        if (this.trainSelect) {
            this.trainSelect.setValue('', true);
        }

        this.syncAssetOptions();
    },
}));

Alpine.data('dailyCheckTrainPicker', (config) => ({
    init() {
        this.$nextTick(() => {
            new window.TomSelect(this.$el, {
                create: false,
                maxItems: 1,
                allowEmptyOption: true,
                placeholder: 'Ketik nomor atau nama KA...',
                onChange: (value) => {
                    if (value) {
                        window.location.href = config.url.replace('__ID__', encodeURIComponent(value));
                    }
                },
            });
        });
    },
}));

Alpine.data('qrScanner', () => ({
    scanner: null,
    error: '',
    status: '',
    scanUrl: '',

    async start() {
        this.error = '';
        this.status = 'Membuka kamera...';

        try {
            this.scanner = window.KAI.initScanner('qr-reader', {
                onDecode: (text) => {
                    this.status = 'QR terdeteksi, mengalihkan...';
                    const key = window.KAI.extractAsetKey(text);
                    window.location.href = this.scanUrl + '/' + encodeURIComponent(key);
                },
                onError: () => {},
            });

            await this.scanner.start();
            this.status = 'Memindai...';
        } catch (e) {
            this.error = 'Kamera tidak dapat diakses. Pastikan izin kamera diberikan dan akses via HTTPS atau localhost.';
            this.status = '';
        }
    },

    async stop() {
        if (this.scanner) {
            await this.scanner.stop();
        }

        this.status = 'Berhenti.';
    },
}));
