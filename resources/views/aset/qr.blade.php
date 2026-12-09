<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f172a">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <title>{{ $asset->kode_sarpras }} Ã‚Â· KAI Sarpras</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-kai-mist text-slate-800">
    <header class="bg-slate-900 px-4 py-3 text-white">
        <div class="mx-auto flex max-w-3xl items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="grid size-9 place-items-center rounded-lg bg-orange-500 font-black">KAI</span>
                <div>
                    <p class="text-xs uppercase tracking-wide text-slate-400">Scan QR Sarpras</p>
                    <p class="text-sm font-semibold">{{ $asset->kode_sarpras }}</p>
                </div>
            </div>
            @auth
                <a href="{{ route('dashboard') }}" class="rounded-lg border border-slate-700 px-3 py-2 text-xs font-semibold">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="rounded-lg bg-orange-500 px-3 py-2 text-xs font-bold">Masuk</a>
            @endauth
        </div>
    </header>

    <main class="mx-auto max-w-3xl space-y-4 px-4 py-5">
        <section class="kai-card p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="font-mono text-lg font-black">{{ $asset->kode_sarpras }}</p>
                    <p class="text-sm text-slate-600">{{ $asset->nama_aset }}</p>
                </div>
                @include('partials.status-pill', ['status' => $asset->status_kondisi])
            </div>

            <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                <div><dt class="text-xs uppercase text-slate-400">Kategori</dt><dd>{{ $asset->kategori?->nama_kategori }}</dd></div>
                <div><dt class="text-xs uppercase text-slate-400">Unit induk</dt><dd>{{ $asset->unitInduk?->nama_unit }}</dd></div>
                <div><dt class="text-xs uppercase text-slate-400">Rangkaian</dt><dd>{{ $asset->kode_rangkaian ?: '-' }}</dd></div>
                <div><dt class="text-xs uppercase text-slate-400">Perawatan berikutnya</dt><dd>{{ $asset->jadwal_perawatan_berikutnya?->format('d M Y') ?? '-' }}</dd></div>
            </dl>

            @if ($asset->spesifikasi_singkat)
                <p class="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-600">{{ $asset->spesifikasi_singkat }}</p>
            @endif
        </section>

        @if ($activeTicket && auth()->check() && in_array(auth()->user()->role, ['tka', 'kupt'], true))
            <section class="rounded-xl border border-rose-200 bg-rose-50 p-4">
                <p class="text-sm font-bold text-rose-700">Perhatian: tiket aktif</p>
                <p class="mt-1 text-sm text-rose-700">{{ $activeTicket->nomor_tiket }} Ã‚Â· {{ ucfirst(str_replace('_', ' ', $activeTicket->status_tiket)) }} Ã‚Â· {{ $activeTicket->judul_keluhan }}</p>
            </section>
        @endif

        @auth
            <section class="grid gap-2 sm:grid-cols-2">
                @if (in_array(auth()->user()->role, ['tka', 'kupt'], true))
                    <a href="{{ route('tickets.create', ['aset' => $asset->kode_sarpras]) }}" class="rounded-xl bg-orange-500 px-4 py-3 text-center text-sm font-bold text-white">+ Laporkan Kerusakan</a>
                @endif
                @if (in_array(auth()->user()->role, ['dc', 'kupt', 'tka'], true))
                    <a href="{{ route('daily-checks.index') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-3 text-center text-sm font-semibold">{{ auth()->user()->role === 'tka' ? 'Lihat Pemeriksaan Harian' : 'Pemeriksaan Harian' }}</a>
                @endif
                @if (in_array(auth()->user()->role, ['admin', 'kupt', 'tka', 'dc'], true))
                <a href="{{ route('aset.show', $asset) }}" class="rounded-xl border border-slate-300 bg-white px-4 py-3 text-center text-sm font-semibold">Detail & Riwayat</a>
                @endif
            </section>
        @else
            <section class="kai-card p-5 text-center">
                <p class="text-sm text-slate-600">Masuk dengan NIPP untuk melaporkan kerusakan atau memulai inspeksi.</p>
                <a href="{{ route('login') }}" class="mt-3 inline-block rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-bold text-white">Masuk</a>
            </section>
        @endauth
    </main>
</body>
</html>


