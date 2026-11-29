<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="kode_sarpras" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Kode Sarpras</label>
        <input id="kode_sarpras" name="kode_sarpras" required maxlength="50" value="{{ old('kode_sarpras', $asset->kode_sarpras) }}" placeholder="Contoh: CC206-13-01" class="kai-field font-mono">
    </div>

    <div>
        <label for="nama_aset" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Nama Aset</label>
        <input id="nama_aset" name="nama_aset" required maxlength="150" value="{{ old('nama_aset', $asset->nama_aset) }}" placeholder="Nama sarana / prasarana" class="kai-field">
    </div>

    <div>
        <label for="kategori_id" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Kategori</label>
        <select id="kategori_id" name="kategori_id" required class="kai-field">
            <option value="">Pilih kategori</option>
            @foreach ($kategoris as $kategori)
                <option value="{{ $kategori->id }}" @selected((int) old('kategori_id', $asset->kategori_id) === (int) $kategori->id)>
                    {{ $kategori->kode_kategori }} · {{ $kategori->nama_kategori }}
                </option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="unit_induk_id" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Unit Kerja Induk</label>
        <select id="unit_induk_id" name="unit_induk_id" required class="kai-field">
            @foreach ($units as $unit)
                <option value="{{ $unit->id }}" @selected((int) old('unit_induk_id', $asset->unit_induk_id ?? auth()->user()->unit_kerja_id) === (int) $unit->id)>
                    {{ $unit->kode_unit }} · {{ $unit->nama_unit }}
                </option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="kode_rangkaian" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Kode Rangkaian (opsional)</label>
        <input id="kode_rangkaian" name="kode_rangkaian" maxlength="50" value="{{ old('kode_rangkaian', $asset->kode_rangkaian) }}" placeholder="Contoh: KA-ARGO-01" class="kai-field font-mono">
    </div>

    <div>
        <label for="status_kondisi" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Status Kondisi</label>
        <select id="status_kondisi" name="status_kondisi" required class="kai-field">
            @foreach ([
                'bagus' => 'Bagus (Siap Operasi)',
                'cacat_minor' => 'Cacat Minor',
                'butuh_perbaikan' => 'Butuh Perbaikan',
                'dalam_perbaikan' => 'Dalam Perbaikan',
                'afkir' => 'Afkir (Nonaktif)',
            ] as $val => $label)
                <option value="{{ $val }}" @selected(old('status_kondisi', $asset->status_kondisi) === $val)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="sm:col-span-2">
        <label for="jadwal_perawatan_berikutnya" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Jadwal Perawatan Berikutnya</label>
        <input id="jadwal_perawatan_berikutnya" name="jadwal_perawatan_berikutnya" type="date" value="{{ old('jadwal_perawatan_berikutnya', $asset->jadwal_perawatan_berikutnya?->format('Y-m-d')) }}" class="kai-field">
    </div>

    <div class="sm:col-span-2">
        <label for="spesifikasi_singkat" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Spesifikasi Singkat</label>
        <textarea id="spesifikasi_singkat" name="spesifikasi_singkat" rows="3" maxlength="2000" class="kai-field">{{ old('spesifikasi_singkat', $asset->spesifikasi_singkat) }}</textarea>
    </div>
</div>
