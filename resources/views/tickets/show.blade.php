@extends('layouts.app')

@section('title', $ticket->nomor_tiket)

@section('content')
<div class="space-y-4">
    <div class="kai-card p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="font-mono text-xs text-slate-400">{{ $ticket->nomor_tiket }}</p>
                <h1 class="text-lg font-bold text-kai-navy">{{ $ticket->judul_keluhan }}</h1>
                <p class="text-sm text-slate-500">{{ $ticket->aset?->kode_sarpras }} - {{ $ticket->aset?->nama_aset }}</p>
            </div>
            <div class="flex flex-col items-end gap-1">
                @include('partials.status-pill', ['status' => $ticket->status_tiket])
                <span class="text-[10px] font-bold uppercase {{ $ticket->urgensi === 'critical' ? 'text-rose-600' : 'text-slate-500' }}">{{ $ticket->urgensi }}</span>
            </div>
        </div>

        <dl class="mt-4 grid grid-cols-2 gap-3 text-sm lg:grid-cols-4">
            @foreach ([
                ['Sumber', str_replace('_', ' ', $ticket->sumber_tiket)],
                ['Pelapor', $ticket->pelapor?->nama_lengkap],
                ['Teknisi', $ticket->teknisi?->nama_lengkap ?? '-'],
                ['Dampak operasi', str_replace('_', ' ', $ticket->dampak_operasi)],
                ['Lokasi', $ticket->lokasi_temuan],
                ['Batas SLA', $ticket->batas_sla?->format('d M Y H:i') ?? '-'],
                ['Mulai kerja', $ticket->waktu_mulai_kerja?->format('d M Y H:i') ?? '-'],
                ['Selesai dikerjakan (resolved)', $ticket->waktu_resolved?->format('d M Y H:i') ?? '-'],
                ['Diverifikasi / ditutup', $ticket->waktu_closed?->format('d M Y H:i') ?? '-'],
            ] as $row)
                <div>
                    <dt class="text-xs uppercase text-slate-400">{{ $row[0] }}</dt>
                    <dd class="font-medium text-slate-700">{{ $row[1] }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-700">{{ $ticket->deskripsi_temuan }}</div>

        @if ($ticket->keterangan_pending_part)
            <p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Pending part: {{ $ticket->keterangan_pending_part }}</p>
        @endif
        @if ($ticket->alasan_penolakan)
            <p class="mt-3 rounded-lg bg-rose-50 p-3 text-sm text-rose-700">Alasan penolakan: {{ $ticket->alasan_penolakan }}</p>
        @endif

        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach (['foto_awal' => 'Foto awal', 'foto_akhir' => 'Foto akhir'] as $field => $label)
                @if ($ticket->{$field})
                    <figure>
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($ticket->{$field}) }}" alt="{{ $label }}" class="w-full rounded-lg border border-slate-200 object-cover">
                        <figcaption class="mt-1 text-xs text-slate-500">{{ $label }}</figcaption>
                    </figure>
                @endif
            @endforeach
        </div>
    </div>

    @if ($activeTicket)
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
            Ada tiket aktif lain untuk aset ini: <b>{{ $activeTicket->nomor_tiket }}</b>.
        </div>
    @endif

    @php
        $nextStep = match ($ticket->status_tiket) {
            'open' => 'Admin menugaskan tiket kepada teknisi atau menolak laporan.',
            'assigned' => 'Teknisi yang ditugaskan memulai pekerjaan dengan mengubah status ke In progress.',
            'in_progress' => 'Teknisi melanjutkan pekerjaan, memilih Pending part jika menunggu suku cadang, atau Resolved setelah selesai.',
            'pending_part' => 'Teknisi melanjutkan pekerjaan saat suku cadang tersedia atau menandai Resolved jika pekerjaan sudah selesai.',
            'resolved' => 'Admin atau manajemen memverifikasi hasil dan memilih Closed, atau mengembalikan tiket ke In progress.',
            'closed' => 'Tiket telah diverifikasi dan ditutup.',
            'rejected' => 'Tiket telah ditolak.',
            default => 'Periksa riwayat tiket untuk informasi lebih lanjut.',
        };
    @endphp
    <section class="rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-900">
        <h2 class="font-bold">Langkah berikutnya</h2>
        <p class="mt-1">{{ $nextStep }}</p>
        @if (empty($availableTransitions) && ! in_array($ticket->status_tiket, ['closed', 'rejected'], true))
            <p class="mt-1 text-xs">Tidak ada perubahan status yang tersedia untuk akun Anda saat ini.</p>
        @endif
    </section>

    @if (! empty($availableTransitions))
        <section class="kai-card p-4">
            <h2 class="mb-3 text-sm font-bold uppercase tracking-wide text-slate-600">Ubah status</h2>
            <form method="POST" action="{{ route('tickets.status', $ticket) }}" enctype="multipart/form-data"
                  x-data="{ busy: false, status: @js(old('status_tiket', $availableTransitions[0])) }" x-on:submit.prevent="busy = true; window.KAI.watermarkFiles($refs.foto, { nipp: @js(auth()->user()->nipp), nama: @js(auth()->user()->nama_lengkap), kode_sarpras: @js($ticket->aset->kode_sarpras) }).then(() => { busy = false; $el.submit(); })"
                  class="space-y-3">
                @csrf
                @method('PATCH')
                <div class="grid gap-3 sm:grid-cols-2">
                    <select name="status_tiket" x-model="status" required class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                        @foreach ($availableTransitions as $transition)
                            <option value="{{ $transition }}">{{ match ($transition) {
                                'assigned' => 'Assigned (tugaskan / alihkan)',
                                'in_progress' => $ticket->status_tiket === 'resolved' ? 'In progress (Reopen)' : 'In progress',
                                'pending_part' => 'Pending part',
                                'resolved' => 'Resolved',
                                'closed' => 'Closed (verifikasi akhir)',
                                'rejected' => 'Rejected',
                            } }}</option>
                        @endforeach
                    </select>
                    <input name="catatan" placeholder="Catatan aktivitas" class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                </div>
                @if (auth()->user()->role === 'admin')
                    <div x-show="status === 'assigned'" x-cloak>
                        <select name="teknisi_id" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                            <option value="">Pilih teknisi TKA</option>
                            @foreach ($teknisiList as $teknisi)
                                <option value="{{ $teknisi->id }}" @selected((int) $ticket->teknisi_id === (int) $teknisi->id)>{{ $teknisi->nama_lengkap }} ({{ $teknisi->nipp }})</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div x-show="status === 'pending_part'" x-cloak><input name="keterangan_pending_part" placeholder="Keterangan pending part" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"></div>
                <div x-show="status === 'rejected'" x-cloak><input name="alasan_penolakan" placeholder="Alasan penolakan" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"></div>
                <input x-ref="foto" id="foto_akhir" name="foto_akhir" type="file" accept="image/*" capture="environment"
                       class="w-full rounded-lg border border-dashed border-slate-300 px-3 py-2.5 text-sm">
                <button x-bind:disabled="busy" class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-bold text-white disabled:opacity-50">Simpan status</button>
            </form>
        </section>
    @endif

    @if (auth()->user()->role === 'tka' && $ticket->status_tiket === 'in_progress' && (int) $ticket->teknisi_id === auth()->id())
        <section class="kai-card p-4">
            <h2 class="mb-2 text-sm font-bold uppercase tracking-wide text-slate-600">Oper Shift (Handover)</h2>
            @if ($teknisiList->isEmpty())
                <p class="text-sm text-slate-500">Belum ada TKA lain di unit ini.</p>
            @else
                <form method="POST" action="{{ route('tickets.handover', $ticket) }}" class="space-y-3">
                    @csrf
                    <select name="ke_teknisi_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                        <option value="">Pilih teknisi tujuan</option>
                        @foreach ($teknisiList as $teknisi)
                            <option value="{{ $teknisi->id }}">{{ $teknisi->nama_lengkap }} ({{ $teknisi->nipp }})</option>
                        @endforeach
                    </select>
                    <textarea name="progres_terakhir" rows="3" required placeholder="Progres pekerjaan terakhir" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"></textarea>
                    <button class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-bold text-white">Serahkan</button>
                </form>
            @endif
        </section>
    @endif

    @php
        $pendingHandover = $ticket->handovers->firstWhere('status_handover', 'menunggu_terima');
    @endphp
    @if ($pendingHandover && $pendingHandover->ke_teknisi_id === auth()->id())
        <section class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
            <p class="text-sm font-semibold text-emerald-800">Anda menerima handover dari {{ $pendingHandover->dariTeknisi?->nama_lengkap }}</p>
            <p class="mt-1 text-xs text-emerald-700">Progres: {{ $pendingHandover->progres_terakhir }}</p>
            <form method="POST" action="{{ route('tickets.handover.accept', $ticket) }}" class="mt-2">
                @csrf
                <button class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-bold text-white">Terima tiket</button>
            </form>
        </section>
    @endif

    <section class="kai-card overflow-hidden">
        <h2 class="border-b border-slate-100 px-4 py-3 text-sm font-bold uppercase tracking-wide text-slate-600">Audit trail</h2>
        <ul class="divide-y divide-slate-100">
            @forelse ($ticket->logs as $log)
                <li class="flex items-start gap-3 px-4 py-3">
                    <span class="mt-1.5 size-2 shrink-0 rounded-full bg-orange-400"></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm text-slate-700">{{ $log->catatan_aktivitas }}</p>
                        <p class="text-xs text-slate-400">
                            {{ $log->user?->nama_lengkap }} - {{ $log->created_at?->format('d M Y H:i') }}
                            @if ($log->status_sebelum || $log->status_sesudah)
                                - {{ $log->status_sebelum ?? '-' }} &rarr; {{ $log->status_sesudah }}
                            @endif
                        </p>
                    </div>
                </li>
            @empty
                <li class="px-4 py-4 text-sm text-slate-500">Belum ada aktivitas.</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection


