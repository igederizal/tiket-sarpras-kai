@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div
    class="space-y-6"
    @if ($user->role !== 'dc')
    x-data="{
        tickets: @js($tickets),
        url: @js(route('dashboard.active-tickets')),
        timer: null,
        async refresh() {
            if (document.hidden) return;
            try {
                const response = await fetch(this.url, { headers: { Accept: 'application/json' } });
                if (response.ok) this.tickets = await response.json();
            } catch (error) {}
        },
        init() { this.timer = setInterval(() => this.refresh(), 60000); },
        destroy() { clearInterval(this.timer); },
    }"
    @endif
>
    <section class="kai-hero px-6 py-8 sm:px-8 sm:py-10">
        <div class="relative z-[1] flex flex-wrap items-center justify-between gap-6">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide text-orange-200 backdrop-blur-sm">
                    <span class="size-2 rounded-full bg-kai-orange"></span>
                    PORTAL OPERASIONAL SARPRAS
                </div>
                <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-white sm:text-3xl lg:text-4xl">
                    Selamat datang, {{ $user->nama_lengkap }}
                </h1>
                <p class="mt-2 text-sm text-slate-200">
                    {{ $user->unitKerja?->wilayah_daop }} <span class="mx-1 text-white/40">/</span> {{ $user->unitKerja?->nama_unit }} <span class="mx-1 text-white/40">/</span> <span class="rounded bg-white/15 px-2 py-0.5 text-xs font-bold uppercase tracking-wider text-orange-300">{{ $user->role }}</span>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                @if (in_array($user->role, ['tka', 'kupt'], true))
                    <a href="{{ route('tickets.create') }}" class="kai-btn kai-btn-primary shadow-lg shadow-orange-950/20">Buat Laporan</a>
                @endif
                <a href="{{ route('daily-checks.index') }}" class="kai-btn border border-white/25 bg-white/10 text-white backdrop-blur-sm hover:bg-white/20">{{ $user->role === 'tka' ? 'Lihat Pemeriksaan Harian' : 'Pemeriksaan Harian' }}</a>
                <a href="{{ route('scan.index') }}" class="kai-btn border border-white/25 bg-white/10 text-white backdrop-blur-sm hover:bg-white/20">Scan QR Aset</a>
            </div>
        </div>
    </section>

    @if ($user->role !== 'dc')
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
        @foreach ([
            ['label' => 'Open', 'value' => $statusCounts['open'], 'filter' => 'open', 'tone' => 'text-sky-700'],
            ['label' => 'On Progress', 'value' => $statusCounts['on_progress'], 'filter' => 'on_progress', 'tone' => 'text-blue-700'],
            ['label' => 'Pending', 'value' => $statusCounts['pending'], 'filter' => 'pending', 'tone' => 'text-amber-700'],
            ['label' => 'Closed Hari Ini', 'value' => $closedToday, 'filter' => 'selesai', 'tone' => 'text-emerald-700'],
        ] as $card)
            <a href="{{ route('tickets.index', ['status' => $card['filter']]) }}" class="kai-stat-card flex flex-col justify-between hover:shadow-md">
                <p class="text-[11px] font-bold uppercase tracking-wider {{ $card['tone'] }}">{{ $card['label'] }}</p>
                <p class="mt-3 text-3xl font-extrabold tracking-tight text-kai-navy">{{ $card['value'] }}</p>
            </a>
        @endforeach
    </div>
    @endif

    @if ($dailyCheck)
        <section class="kai-card p-5">
            <h2 class="text-sm font-bold uppercase tracking-wide text-slate-600">Progres Daily Check Hari Ini</h2>
            <p class="mt-2 text-sm text-slate-700">
                Rangkaian diperiksa: <strong>{{ $dailyCheck['rangkaian'] }}</strong>
                · Sarana baik: <strong>{{ $dailyCheck['baik'] }}</strong>
                · Temuan: <strong>{{ $dailyCheck['temuan'] }}</strong>
            </p>
        </section>
    @endif

    @if ($user->role === 'dc')
        <section class="kai-card p-5">
            <h2 class="text-sm font-bold uppercase tracking-wide text-slate-600">Ringkasan Temuan Hari Ini</h2>
            <p class="mt-2 text-sm text-slate-700">
                Sarana dengan temuan: <strong>{{ $dailyFindingCount }}</strong>
            </p>
        </section>
    @endif

    @if ($user->role !== 'dc')
    <section class="kai-card overflow-hidden">
        <header class="flex items-center justify-between border-b border-kai-line bg-slate-50/70 px-5 py-4">
            <h2 class="kai-section-title text-base font-bold text-kai-navy">Tiket Aktif</h2>
            <a href="{{ route('tickets.index', ['status' => 'aktif']) }}" class="inline-flex items-center gap-1 text-xs font-bold text-kai-orange hover:text-kai-orange-deep">Lihat semua</a>
        </header>
        <div class="divide-y divide-kai-line/80">
            <template x-for="ticket in tickets" :key="ticket.id">
                <div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4" :class="ticket.status === 'open' && ticket.teknisi === 'Belum ada teknisi' ? 'bg-amber-50/60' : ''">
                    <div class="flex items-start gap-3.5 min-w-0">
                        <span class="mt-0.5 shrink-0 rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-slate-700" x-text="ticket.urgensi"></span>
                        <div class="min-w-0">
                            <a :href="ticket.url" class="truncate text-sm font-bold text-kai-navy hover:text-kai-orange" x-text="ticket.judul_keluhan"></a>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-kai-muted">
                                <span class="font-mono font-medium text-slate-700" x-text="ticket.nomor_tiket"></span>
                                <template x-if="ticket.nomor_ka">
                                    <span x-text="ticket.nomor_ka + ' ' + (ticket.nama_ka || '') + ' · ' + (ticket.nomor_sarana || '')"></span>
                                </template>
                                <span x-text="ticket.sarana"></span>
                                <span x-text="'Penanggung jawab: ' + ticket.teknisi"></span>
                            </div>
                        </div>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-3">
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold uppercase text-slate-700" x-text="ticket.status"></span>
                        <span class="text-xs" :class="{
                            'text-rose-600 font-bold': ticket.sla.level === 'lewat',
                            'text-amber-600 font-semibold': ticket.sla.level === 'mendesak',
                            'text-slate-500': ticket.sla.level === 'normal'
                        }" x-text="ticket.sla.label"></span>
                        <form x-show="ticket.can_claim" :action="ticket.claim_url" method="POST">
                            @csrf
                            <button class="kai-btn kai-btn-primary text-xs">Ambil</button>
                        </form>
                        <form x-show="ticket.can_assign" :action="ticket.assign_url" method="POST" class="flex gap-1">
                            @csrf
                            <select name="teknisi_id" class="rounded border border-slate-300 text-xs">
                                @foreach ($teknisiList as $teknisi)
                                    <option value="{{ $teknisi->id }}">{{ $teknisi->nama_lengkap }}</option>
                                @endforeach
                            </select>
                            <button class="kai-btn kai-btn-dark text-xs">Tugaskan</button>
                        </form>
                    </div>
                </div>
            </template>
            <div x-show="tickets.length === 0" class="px-5 py-12 text-center">
                <p class="text-sm font-bold text-kai-navy">Tidak ada tiket aktif</p>
                <p class="mt-1 text-xs text-kai-muted">Semua keluhan sarana & prasarana saat ini telah tertangani dengan baik.</p>
            </div>
        </div>
    </section>
    @endif
</div>
@endsection
