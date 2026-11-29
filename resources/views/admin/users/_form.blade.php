@php
    $isEdit = $user->exists;
    $action = $isEdit ? route('admin.users.update', $user) : route('admin.users.store');
@endphp
<div class="space-y-5" x-data="{ role: @js(old('role', $user->role ?? 'tka')) }">
    <div class="kai-page-head">
        <div>
            <p class="kai-eyebrow">Administrasi sistem</p>
            <h1 class="kai-page-title mt-1">{{ $isEdit ? 'Pengaturan Pengguna' : 'Tambah Pengguna' }}</h1>
            <p class="kai-page-subtitle">{{ $isEdit ? 'NIPP '.$user->nipp.' · Perbarui identitas, akses, dan penempatan.' : 'Buat akun petugas untuk mengakses sistem ticketing sarpras.' }}</p>
        </div>
    </div>

    <form method="POST" action="{{ $action }}" class="space-y-5 kai-card p-5 sm:p-6">
        @csrf
        @if ($isEdit)
            @method('PATCH')
        @endif

        <div class="kai-divider-heading">Identitas &amp; akses</div>
        <div class="grid gap-x-4 gap-y-3 sm:grid-cols-2">
            <div>
                <label class="kai-label" for="nipp">NIPP</label>
                <input id="nipp" name="nipp" value="{{ old('nipp', $user->nipp) }}" required maxlength="30"
                       class="kai-field">
                @error('nipp') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="kai-label" for="nama_lengkap">Nama lengkap</label>
                <input id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap', $user->nama_lengkap) }}" required maxlength="150"
                       class="kai-field">
                @error('nama_lengkap') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="kai-label" for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255"
                       class="kai-field">
                @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="kai-label" for="no_hp">No. HP</label>
                <input id="no_hp" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}" maxlength="20"
                       class="kai-field">
                @error('no_hp') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="kai-label" for="role">Hak akses</label>
                <select id="role" name="role" x-model="role" class="kai-field">
                    @foreach ($roles as $role)
                        <option value="{{ $role }}" @selected(old('role', $user->role) === $role)>{{ ucfirst($role) }}</option>
                    @endforeach
                </select>
                @error('role') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div x-show="role === 'tka'" x-cloak>
                <label class="kai-label" for="spesialisasi_tka">Spesialisasi TKA</label>
                <input id="spesialisasi_tka" name="spesialisasi_tka" value="{{ old('spesialisasi_tka', $user->spesialisasi_tka) }}" maxlength="50"
                       placeholder="Mekanik / Elektrik / Sinyal"
                       class="kai-field">
                @error('spesialisasi_tka') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label class="kai-label" for="unit_kerja_id">Unit kerja</label>
                <select id="unit_kerja_id" name="unit_kerja_id" class="kai-field">
                    <option value="">- Pilih unit kerja -</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" @selected((int) old('unit_kerja_id', $user->unit_kerja_id) === $unit->id)>{{ $unit->nama_unit }}</option>
                    @endforeach
                </select>
                @error('unit_kerja_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label class="kai-label" for="password">Password {{ $isEdit ? '(kosongkan bila tidak diubah)' : '' }}</label>
                <input id="password" name="password" type="password" minlength="8" @if (! $isEdit) required @endif
                       class="kai-field">
                @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            <button class="kai-btn kai-btn-primary">Simpan Pengguna</button>
            <a href="{{ route('admin.users.index') }}" class="kai-btn kai-btn-ghost">Batal</a>
        </div>
    </form>

    @if ($isEdit)
        <div class="grid gap-4 lg:grid-cols-2">
            <form method="POST" action="{{ route('admin.users.reset-password', $user) }}" class="space-y-3 kai-card p-5">
                @csrf
                @method('PATCH')
                <div class="kai-divider-heading">Reset Password</div>
                <input name="password" type="password" minlength="8" required placeholder="Password baru (min. 8 karakter)"
                       class="kai-field">
                <input name="password_confirmation" type="password" minlength="8" required placeholder="Ulangi password baru"
                       class="kai-field">
                <button class="kai-btn kai-btn-dark">Reset Password</button>
            </form>

            <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}" class="space-y-3 kai-card p-5">
                @csrf
                @method('PATCH')
                <div class="kai-divider-heading">Status Akun</div>
                <p class="text-sm text-slate-500">Status saat ini:
                    <b>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</b>. Akun nonaktif tidak dapat login.
                </p>
                <button class="kai-btn {{ $user->is_active ? 'bg-rose-50 text-rose-700 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                    {{ $user->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}
                </button>
            </form>
        </div>
    @endif
</div>
