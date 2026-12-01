<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#2d2b70">
    <title>@yield('title', 'Dashboard') · KAI Sarpras</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,300;0,14..32,400;0,14..32,500;0,14..32,600;0,14..32,700;1,14..32,700&family=Poppins:wght@600;700;800;900&display=swap" rel="stylesheet">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-kai-mist antialiased">
<div x-data="{ offline: !navigator.onLine, mobileMenu: false }" x-on:online.window="offline = false" x-on:offline.window="offline = true" class="min-h-screen">

    {{-- Offline banner --}}
    <div x-show="offline" x-cloak class="relative z-50 flex items-center justify-center gap-2 bg-amber-500 px-4 py-2 text-center text-xs font-bold text-white">
        <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M1 1l22 22M16.72 11.06A10.94 10.94 0 0 1 19 12.55M5 12.55a10.94 10.94 0 0 1 5.17-2.39M10.71 5.05A16 16 0 0 1 22.56 9M1.42 9a15.91 15.91 0 0 1 4.7-2.88M8.53 16.11a6 6 0 0 1 6.95 0M12 20h.01"/></svg>
        Mode offline · draft tiket dapat tersimpan di perangkat
    </div>

    {{-- Top bar mobile --}}
    <header class="sticky top-0 z-30 border-b border-white/10 bg-kai-navy text-white shadow-lg shadow-kai-navy/20 lg:hidden">
        <div class="flex items-center justify-between gap-3 px-4 py-3">
            <div class="flex items-center gap-3">
                {{-- KAI Logo badge --}}
                <div class="flex h-8 w-11 items-center justify-center rounded-lg bg-white/10 ring-1 ring-white/20">
                    <span class="text-sm font-black italic tracking-tighter text-white">K<span class="text-[#f26924]">A</span>I</span>
                </div>
                <div>
                    <p class="text-[11px] font-bold leading-tight text-white">Sarpras Ticketing</p>
                    <p class="text-[10px] text-white/60">{{ auth()->user()->nama_lengkap }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                @if (in_array(auth()->user()->role, ['dc', 'kupt', 'tka'], true))
                    <a href="{{ route('scan.index') }}" class="flex items-center gap-1.5 rounded-lg bg-kai-orange px-3 py-2 text-xs font-bold shadow-sm shadow-kai-orange/30 hover:bg-kai-orange-deep">
                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 7V4h3M20 7V4h-3M4 17v3h3M20 17v3h-3"/><rect x="8" y="8" width="8" height="8" rx="1"/></svg>
                    Scan
                    </a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="rounded-lg border border-white/20 bg-white/5 px-3 py-2 text-xs font-semibold hover:bg-white/10">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <div class="mx-auto flex max-w-[1600px]">
        {{-- Sidebar desktop --}}
        <aside class="hidden w-72 shrink-0 flex-col lg:sticky lg:top-0 lg:flex lg:h-screen">
            {{-- Brand header --}}
            <div class="relative flex items-center gap-3 overflow-hidden bg-kai-navy px-5 py-5">
                {{-- Decorative circles --}}
                <span class="pointer-events-none absolute -right-10 -top-10 size-32 rounded-full border-[20px] border-white/[0.04]"></span>
                <span class="pointer-events-none absolute -bottom-8 -right-4 size-20 rounded-full border-[12px] border-kai-orange/10"></span>
                {{-- KAI badge --}}
                <div class="relative flex h-10 w-14 shrink-0 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20 shadow-inner">
                    <span class="text-lg font-black italic tracking-tighter text-white">K<span class="text-[#f26924]">A</span>I</span>
                </div>
                <div class="min-w-0">
                    <p class="text-[13px] font-bold leading-tight text-white">Sarpras Ticketing</p>
                    <p class="text-[11px] leading-snug text-white/55">PT Kereta Api Indonesia</p>
                </div>
            </div>

            {{-- User card --}}
            <div class="flex items-center gap-3 border-b border-white/5 bg-kai-navy/90 px-5 py-3.5">
                {{-- Avatar initials --}}
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-kai-orange/15 ring-1 ring-kai-orange/30">
                    <span class="text-xs font-bold text-kai-orange">{{ strtoupper(substr(auth()->user()->nama_lengkap, 0, 2)) }}</span>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold leading-tight text-white">{{ auth()->user()->nama_lengkap }}</p>
                    <p class="text-[11px] text-white/50">NIPP {{ auth()->user()->nipp }}</p>
                </div>
                <span class="shrink-0 rounded-md bg-kai-orange/20 px-2 py-0.5 text-[10px] font-black uppercase tracking-wide text-kai-orange">{{ auth()->user()->role }}</span>
            </div>

            {{-- Unit info --}}
            <div class="border-b border-slate-100 bg-slate-50 px-5 py-2.5">
                <p class="truncate text-[11px] text-kai-muted">{{ auth()->user()->unitKerja?->wilayah_daop }} · {{ auth()->user()->unitKerja?->nama_unit }}</p>
            </div>

            {{-- Navigation --}}
            <nav class="flex-1 overflow-y-auto px-3 py-4" aria-label="Navigasi utama">
                @php
                    $role = auth()->user()->role;
                    $dashboardLink = [
                        'route'  => 'dashboard',
                        'label'  => 'Dashboard',
                        'active' => request()->routeIs('dashboard'),
                        'icon'   => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
                    ];
                    $links = [$dashboardLink];

                    if ($role === 'management') {
                        $links[] = [
                            'route'  => 'reports.index',
                            'label'  => 'Laporan',
                            'active' => request()->routeIs('reports.*'),
                            'icon'   => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
                        ];
                    }

                    if (in_array($role, ['kupt', 'tka'], true)) {
                        $links[] = [
                            'route'  => 'tickets.index',
                            'label'  => 'Tiket',
                            'active' => request()->routeIs('tickets.*'),
                            'icon'   => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
                        ];
                    }

                    if (in_array($role, ['dc', 'kupt'], true)) {
                        $links[] = [
                            'route'  => 'daily-checks.index',
                            'label'  => 'Daily Check',
                            'active' => request()->routeIs('daily-checks.index', 'daily-checks.show'),
                            'icon'   => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
                        ];
                    }
                    if (in_array($role, ['tka', 'kupt'], true)) {
                        $links[] = [
                            'route'  => 'inspeksi.index',
                            'label'  => 'Inspeksi Rutin',
                            'active' => request()->routeIs('inspeksi.*'),
                            'icon'   => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
                        ];
                    }
                    if (in_array($role, ['dc', 'kupt', 'tka'], true)) {
                        $links[] = [
                            'route'  => 'scan.index',
                            'label'  => 'Pindai QR Aset',
                            'active' => request()->routeIs('scan.*'),
                            'icon'   => '<path d="M4 7V4h3M20 7V4h-3M4 17v3h3M20 17v3h-3"/><rect x="8" y="8" width="8" height="8" rx="1"/>',
                        ];
                    }

                    $settings = [];
                    if ($role === 'kupt') {
                        $settings[] = [
                            'route'  => 'daily-checks.rekap',
                            'label'  => 'Rekap Daily Check',
                            'active' => request()->routeIs('daily-checks.rekap'),
                            'icon'   => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
                        ];
                    }
                    if (in_array($role, ['admin', 'kupt'], true)) {
                        $settings[] = [
                            'route'  => 'aset.index',
                            'label'  => 'Aset & Stamformasi',
                            'active' => request()->routeIs('aset.*', 'trains.*'),
                            'icon'   => '<rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="16" y2="17"/>',
                        ];
                    }
                    if ($role === 'admin') {
                        $settings[] = [
                            'route'  => 'admin.users.index',
                            'label'  => 'Manajemen User',
                            'active' => request()->routeIs('admin.users.*'),
                            'icon'   => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
                        ];
                        $settings[] = [
                            'route'  => 'admin.unit-kerja.index',
                            'label'  => 'Unit Kerja',
                            'active' => request()->routeIs('admin.unit-kerja.*'),
                            'icon'   => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
                        ];
                    }
                    if ($role === 'kupt') {
                        $settings[] = [
                            'route'  => 'reports.index',
                            'label'  => 'Laporan',
                            'active' => request()->routeIs('reports.*'),
                            'icon'   => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
                        ];
                    }
                @endphp

                @foreach ($links as $link)
                    <a href="{{ route($link['route']) }}" class="kai-nav-link {{ $link['active'] ? 'is-active' : '' }}">
                        <svg class="size-[18px] shrink-0 {{ $link['active'] ? 'text-kai-orange' : 'text-kai-muted' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">{!! $link['icon'] !!}</svg>
                        {{ $link['label'] }}
                    </a>
                @endforeach

                @if ($settings !== [])
                    <div class="my-3 border-t border-slate-100"></div>
                    <p class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Pengaturan</p>
                    @foreach ($settings as $link)
                        <a href="{{ route($link['route']) }}" class="kai-nav-link {{ $link['active'] ? 'is-active' : '' }}">
                            <svg class="size-[18px] shrink-0 {{ $link['active'] ? 'text-kai-orange' : 'text-kai-muted' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">{!! $link['icon'] !!}</svg>
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                @endif
            </nav>

            {{-- Sidebar footer --}}
            <div class="border-t border-slate-100 bg-slate-50 p-4 space-y-2">
                <a href="{{ route('password.edit') }}" class="kai-nav-link text-xs hover:bg-slate-100">
                    <svg class="size-4 shrink-0 text-kai-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    Ubah Password
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="kai-nav-link w-full text-xs text-rose-600 hover:bg-rose-50 hover:text-rose-700">
                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main content --}}
        <main class="min-w-0 flex-1 px-4 pb-28 pt-6 sm:px-6 lg:px-8 lg:pb-14 lg:pt-8">
            {{-- Flash messages --}}
            @if (session('status'))
                <div class="mb-6 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-sm text-emerald-800 shadow-sm">
                    <svg class="mt-0.5 size-4 shrink-0 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm text-rose-800 shadow-sm">
                    <svg class="mt-0.5 size-4 shrink-0 text-rose-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <div>
                        <p class="font-semibold">Periksa kembali data Anda:</p>
                        <ul class="mt-1 list-disc pl-4 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    {{-- Bottom nav mobile --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-4px_20px_rgba(37,34,113,0.08)] backdrop-blur-md lg:hidden">
        <div class="grid grid-cols-5 divide-x divide-slate-100">
            @php
                $role = auth()->user()->role;
                $mobile = [
                    ['route' => 'dashboard', 'label' => 'Beranda', 'active' => request()->routeIs('dashboard'), 'icon' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>'],
                ];
                if ($role === 'management') {
                    $mobile[] = ['route' => 'reports.index', 'label' => 'Laporan', 'active' => request()->routeIs('reports.*'), 'icon' => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>'];
                }
                if (in_array($role, ['kupt', 'tka'], true)) {
                    $mobile[] = ['route' => 'tickets.index', 'label' => 'Tiket', 'active' => request()->routeIs('tickets.*'), 'icon' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>'];
                }
                if (in_array($role, ['dc', 'kupt', 'tka'], true)) {
                    $mobile[] = ['route' => 'scan.index', 'label' => 'Scan QR', 'active' => request()->routeIs('scan.*'), 'icon' => '<path d="M4 7V4h3M20 7V4h-3M4 17v3h3M20 17v3h-3"/><rect x="8" y="8" width="8" height="8" rx="1"/>'];
                }
                if (in_array($role, ['tka', 'kupt'], true)) {
                    $mobile[] = ['route' => 'inspeksi.index', 'label' => 'Inspeksi', 'active' => request()->routeIs('inspeksi.*'), 'icon' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>'];
                }
                if (in_array($role, ['dc', 'kupt'], true)) {
                    $mobile[] = ['route' => 'daily-checks.index', 'label' => 'Daily Check', 'active' => request()->routeIs('daily-checks.index', 'daily-checks.show'), 'icon' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>'];
                }
            @endphp
            @foreach ($mobile as $item)
                <a href="{{ route($item['route']) }}"
                   class="flex flex-col items-center justify-center gap-1 py-2.5 text-[10px] font-semibold transition-colors {{ $item['active'] ? 'text-kai-orange' : 'text-kai-muted' }}">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $item['active'] ? '2.2' : '1.75' }}" stroke-linecap="round" stroke-linejoin="round">{!! $item['icon'] !!}</svg>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </div>
    </nav>
    <div class="fixed bottom-20 right-3 z-30 flex flex-col items-end gap-2 lg:hidden" x-data="{ open: false }">
        <div x-show="open" x-cloak class="flex flex-col items-end gap-2">
            @if (in_array(auth()->user()->role, ['management', 'kupt'], true))
                <a href="{{ route('reports.index') }}" class="rounded-lg bg-kai-navy px-3 py-2 text-xs font-semibold text-white shadow">Laporan</a>
            @endif
            @if (auth()->user()->role === 'admin')
                <a href="{{ route('admin.users.index') }}" class="rounded-lg bg-kai-navy px-3 py-2 text-xs font-semibold text-white shadow">Pengguna</a>
                <a href="{{ route('admin.unit-kerja.index') }}" class="rounded-lg bg-kai-navy px-3 py-2 text-xs font-semibold text-white shadow">Unit</a>
            @endif
            @if (in_array(auth()->user()->role, ['dc', 'kupt'], true))
                <a href="{{ route('daily-checks.index') }}" class="rounded-lg bg-kai-navy px-3 py-2 text-xs font-semibold text-white shadow">Daily Check</a>
            @endif
            @if (auth()->user()->role === 'kupt')
                <a href="{{ route('daily-checks.rekap') }}" class="rounded-lg bg-kai-navy px-3 py-2 text-xs font-semibold text-white shadow">Rekap DC</a>
            @endif
            <a href="{{ route('password.edit') }}" class="rounded-lg bg-kai-navy px-3 py-2 text-xs font-semibold text-white shadow">Password</a>
        </div>
        <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open" aria-label="Aksi cepat"
            class="grid h-12 w-12 place-items-center rounded-full bg-kai-navy text-white shadow-lg transition hover:bg-kai-navy-soft">
            <svg class="h-5 w-5 transition" x-bind:class="open && 'rotate-45'" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
        </button>
    </div>
</div>
@stack('scripts')
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(() => {}));
    }
</script>
</body>
</html>
