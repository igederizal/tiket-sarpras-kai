@extends('layouts.app')

@section('title', 'Manajemen User')

@section('content')
<div class="space-y-5">
    <div class="kai-page-head">
        <div>
            <p class="kai-eyebrow">Administrasi sistem</p>
            <h1 class="kai-page-title mt-1">Manajemen Pengguna</h1>
            <p class="kai-page-subtitle">Kelola hak akses, status akun, dan penempatan unit kerja petugas.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.users.create') }}" class="kai-btn kai-btn-primary"><span class="text-base leading-none">+</span> Tambah Pengguna</a>
            <a href="{{ route('admin.users.template-import') }}" class="kai-btn kai-btn-dark">Unduh Template Excel</a>
        </div>
    </div>

    @if (session('import_errors'))
        <section class="kai-card p-4">
            <h2 class="text-sm font-bold text-rose-700">Baris impor yang ditolak</h2>
            <ul class="mt-2 space-y-1 text-sm text-slate-700">
                @foreach (session('import_errors') as $error)
                    <li>Baris {{ $error['baris'] }}: {{ $error['alasan'] }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    <form method="POST" action="{{ route('admin.users.import') }}" enctype="multipart/form-data" class="kai-card flex flex-wrap items-end gap-2 p-4">
        @csrf
        <label class="kai-label min-w-64 flex-1">Impor Pengguna dari Excel
            <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="kai-field">
        </label>
        <button class="kai-btn kai-btn-primary">Impor</button>
        @error('file') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
    </form>

    <form method="GET" action="{{ route('admin.users.index') }}" class="kai-card flex flex-wrap gap-2 p-3">
        <input name="q" value="{{ request('q') }}" placeholder="Cari NIPP, nama, atau email"
               class="kai-field min-w-0 flex-1">
        <select name="role" class="kai-field w-auto min-w-36">
            <option value="">Semua role</option>
            @foreach ($roles as $role)
                <option value="{{ $role }}" @selected(request('role') === $role)>{{ ucfirst($role) }}</option>
            @endforeach
        </select>
        <button class="kai-btn kai-btn-dark justify-center">Terapkan</button>
    </form>

    <div class="kai-table-wrap overflow-x-auto">
        <table class="kai-table min-w-[850px]">
            <thead>
                <tr>
                    <th class="px-4 py-2.5">NIPP</th>
                    <th class="px-4 py-2.5">Nama</th>
                    <th class="px-4 py-2.5">Role</th>
                    <th class="px-4 py-2.5">Spesialisasi</th>
                    <th class="px-4 py-2.5">Unit Kerja</th>
                    <th class="px-4 py-2.5">Status</th>
                    <th class="px-4 py-2.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-kai-line">
                @forelse ($users as $item)
                    <tr class="{{ $item->is_active ? '' : 'opacity-60' }}">
                        <td class="font-mono font-bold tracking-wide text-kai-navy">{{ $item->nipp }}</td>
                        <td>
                            <p class="font-semibold text-slate-800">{{ $item->nama_lengkap }}</p>
                            <p class="mt-0.5 text-xs text-slate-400">{{ $item->email }}</p>
                        </td>
                        <td>
                            <span class="inline-flex rounded-full bg-kai-navy/5 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-kai-navy">{{ $item->role }}</span>
                        </td>
                        <td class="text-slate-600">{{ $item->spesialisasi_tka ?? '—' }}</td>
                        <td class="max-w-56 text-slate-600">{{ $item->unitKerja?->nama_unit ?? '—' }}</td>
                        <td>
                            @if ($item->is_active)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700"><span class="size-1.5 rounded-full bg-emerald-500"></span>Aktif</span>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-500"><span class="size-1.5 rounded-full bg-slate-400"></span>Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('admin.users.edit', $item) }}" class="kai-btn kai-btn-ghost !px-3 !py-1.5 !text-xs">Kelola</a>
                                <form method="POST" action="{{ route('admin.users.toggle-active', $item) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $item->is_active ? 'bg-rose-50 text-rose-700 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                        {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-12 text-center text-kai-muted">Belum ada pengguna sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $users->links() }}</div>
</div>
@endsection
