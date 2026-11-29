<?php

namespace App\Services;

use App\Exceptions\TicketActionException;
use App\Models\AsetSarpras;
use App\Models\Ticket;
use App\Models\TicketHandover;
use App\Models\TicketLog;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TicketService
{
    private const ALLOWED_TRANSITIONS = [
        'open' => ['assigned', 'rejected'],
        'assigned' => ['in_progress', 'pending_part', 'assigned', 'rejected'],
        'in_progress' => ['pending_part', 'resolved', 'assigned', 'rejected'],
        'pending_part' => ['in_progress', 'resolved', 'assigned', 'rejected'],
        'resolved' => ['closed', 'in_progress'],
    ];

    private const SLA_HOURS = [
        'critical' => 4,
        'high' => 8,
        'medium' => 24,
        'low' => 72,
    ];

    public function __construct(private readonly NotificationService $notifications) {}

    public function activeTicketFor(AsetSarpras $asset, ?int $exceptTicketId = null): ?Ticket
    {
        return Ticket::query()
            ->where('aset_id', $asset->id)
            ->whereNotIn('status_tiket', ['closed', 'rejected'])
            ->when($exceptTicketId, fn ($q) => $q->whereKeyNot($exceptTicketId))
            ->orderByDesc('id')
            ->first();
    }

    public function availableTransitions(User $actor, Ticket $ticket): array
    {
        $allowed = match ($actor->role) {
            'tka' => (int) $ticket->teknisi_id === (int) $actor->id ? ['in_progress', 'pending_part', 'resolved'] : [],
            'admin' => ['assigned', 'in_progress', 'pending_part', 'resolved', 'closed', 'rejected'],
            'manajemen' => $ticket->status_tiket === 'resolved' ? ['closed', 'in_progress'] : [],
            default => [],
        };

        return array_values(array_intersect(self::ALLOWED_TRANSITIONS[$ticket->status_tiket] ?? [], $allowed));
    }

    public function create(User $reporter, AsetSarpras $asset, array $data, ?UploadedFile $photo = null): Ticket
    {
        return DB::transaction(function () use ($reporter, $asset, $data, $photo) {
            $fotoAwal = $this->storePhoto($photo, $data['foto_awal_path'] ?? null, 'tickets/awal');

            $status = $reporter->role === 'tka' ? 'assigned' : 'open';
            $teknisiId = $reporter->role === 'tka' ? $reporter->id : null;
            $penalizedStatus = $data['dampak_operasi'] === 'tidak_laik_operasi';

            $ticket = Ticket::query()->create([
                'nomor_tiket' => $this->nextNomorTiket(),
                'aset_id' => $asset->id,
                'pelapor_id' => $reporter->id,
                'teknisi_id' => $teknisiId,
                'sumber_tiket' => $data['sumber_tiket'] ?? 'laporan_temuan',
                'judul_keluhan' => $data['judul_keluhan'],
                'deskripsi_temuan' => $data['deskripsi_temuan'],
                'lokasi_temuan' => $data['lokasi_temuan'],
                'urgensi' => $data['urgensi'],
                'dampak_operasi' => $data['dampak_operasi'],
                'status_tiket' => $status,
                'foto_awal' => $fotoAwal,
                'batas_sla' => now()->addHours(self::SLA_HOURS[$data['urgensi']]),
                'waktu_assigned' => $status === 'assigned' ? now() : null,
            ]);

            if ($penalizedStatus && $asset->status_kondisi !== 'afkir') {
                $asset->forceFill(['status_kondisi' => 'butuh_perbaikan'])->save();
            }

            if ($status === 'assigned') {
                $asset->forceFill(['status_kondisi' => $asset->status_kondisi === 'bagus' ? 'dalam_perbaikan' : $asset->status_kondisi])->save();
            }

            $this->log($ticket, $reporter, null, $status, $status === 'assigned'
                ? 'Tiket dibuat dan ditugaskan ke teknisi pelapor.'
                : 'Tiket dibuat, menunggu verifikasi admin.');

            $ticket->load(['aset.unitInduk', 'teknisi', 'pelapor']);

            $this->notifications->ticketCreated($ticket);

            if ($ticket->teknisi_id) {
                $this->notifications->ticketAssigned($ticket);
            }

            return $ticket;
        });
    }

    public function transition(User $actor, Ticket $ticket, string $to, array $data = [], ?UploadedFile $photo = null): Ticket
    {
        $allowed = match ($actor->role) {
            'tka' => ['in_progress', 'pending_part', 'resolved'],
            'admin' => ['assigned', 'in_progress', 'pending_part', 'resolved', 'closed', 'rejected'],
            'manajemen' => $ticket->status_tiket === 'resolved' ? ['closed', 'in_progress'] : [],
            default => [],
        };

        if (! in_array($to, $allowed, true)) {
            throw new TicketActionException('Role Anda tidak boleh mengubah tiket ke status tersebut.');
        }

        if ($actor->role === 'tka' && (int) $ticket->teknisi_id !== (int) $actor->id) {
            throw new TicketActionException('Tiket ini bukan tugas Anda.');
        }

        if (in_array($ticket->status_tiket, ['closed', 'rejected'], true)) {
            throw new TicketActionException('Tiket sudah selesai dan tidak dapat diubah.');
        }

        $allowedNext = self::ALLOWED_TRANSITIONS[$ticket->status_tiket] ?? [];
        if (! in_array($to, $allowedNext, true)) {
            throw new TicketActionException("Transisi status dari {$ticket->status_tiket} ke {$to} tidak diizinkan.");
        }

        $teknisiBaru = null;

        if ($to === 'assigned') {
            $teknisiBaru = User::query()
                ->whereKey($data['teknisi_id'] ?? null)
                ->where('role', 'tka')
                ->where('is_active', true)
                ->where('unit_kerja_id', $ticket->aset->unit_induk_id)
                ->first();

            if (! $teknisiBaru) {
                throw new TicketActionException('Teknisi tujuan harus TKA aktif di unit aset yang sama.');
            }
        }

        return DB::transaction(function () use ($actor, $ticket, $to, $data, $photo, $teknisiBaru) {
            $from = $ticket->status_tiket;
            $fotoAkhir = $this->storePhoto($photo, $data['foto_akhir_path'] ?? null, 'tickets/akhir');
            $ticket->status_tiket = $to;

            match ($to) {
                'assigned' => $ticket->forceFill([
                    'teknisi_id' => $teknisiBaru->id,
                    'admin_verifikator_id' => $actor->role === 'admin' ? $actor->id : $ticket->admin_verifikator_id,
                    'waktu_assigned' => now(),
                ]),
                'in_progress' => $ticket->forceFill([
                    'waktu_mulai_kerja' => $ticket->waktu_mulai_kerja ?? now(),
                    'waktu_resolved' => $from === 'resolved' ? null : $ticket->waktu_resolved,
                    'keterangan_pending_part' => null,
                ]),
                'pending_part' => $ticket->forceFill([
                    'keterangan_pending_part' => $data['keterangan_pending_part'] ?? null,
                ]),
                'resolved' => $ticket->forceFill([
                    'waktu_resolved' => now(),
                    'catatan_perbaikan' => $data['catatan'] ?? $ticket->catatan_perbaikan,
                    'foto_akhir' => $fotoAkhir ?? $ticket->foto_akhir,
                ]),
                'closed' => $ticket->forceFill([
                    'waktu_closed' => now(),
                    'admin_verifikator_id' => $actor->role === 'admin' ? $actor->id : $ticket->admin_verifikator_id,
                ]),
                'rejected' => $ticket->forceFill([
                    'alasan_penolakan' => $data['alasan_penolakan'] ?? 'Ditolak admin.',
                    'admin_verifikator_id' => $actor->role === 'admin' ? $actor->id : $ticket->admin_verifikator_id,
                ]),
                default => null,
            };

            $ticket->save();

            if ($to === 'closed' && ! $this->activeTicketFor($ticket->aset, $ticket->id)) {
                $ticket->aset->forceFill([
                    'status_kondisi' => $ticket->aset->status_kondisi === 'afkir' ? 'afkir' : 'bagus',
                ])->save();
            }

            if ($to === 'in_progress' && in_array($ticket->aset->status_kondisi, ['bagus', 'cacat_minor'], true)) {
                $ticket->aset->forceFill(['status_kondisi' => 'dalam_perbaikan'])->save();
            }

            $this->log($ticket, $actor, $from, $to, $data['catatan'] ?? "Status berubah dari {$from} ke {$to}.");

            $ticket->refresh()->loadMissing(['aset.unitInduk', 'pelapor', 'teknisi']);

            if ($to === 'assigned') {
                $this->notifications->ticketAssigned($ticket);
            }

            if ($to === 'resolved') {
                $this->notifications->ticketResolved($ticket);
            }

            return $ticket;
        });
    }

    public function handover(User $actor, Ticket $ticket, int $keTeknisiId, string $progres): TicketHandover
    {
        if ((int) $ticket->teknisi_id !== $actor->id) {
            throw new TicketActionException('Hanya teknisi pemegang tiket yang boleh melakukan handover.');
        }

        if ($ticket->status_tiket !== 'in_progress') {
            throw new TicketActionException('Handover hanya untuk tiket berstatus in_progress.');
        }

        $target = User::query()
            ->whereKey($keTeknisiId)
            ->where('role', 'tka')
            ->where('is_active', true)
            ->where('unit_kerja_id', $ticket->aset->unit_induk_id)
            ->first();

        if (! $target) {
            throw new TicketActionException('Teknisi tujuan harus TKA aktif di unit aset yang sama.');
        }

        if (TicketHandover::query()->where('ticket_id', $ticket->id)->where('status_handover', 'menunggu_terima')->exists()) {
            throw new TicketActionException('Sudah ada handover yang menunggu diterima pada tiket ini.');
        }

        return DB::transaction(function () use ($actor, $ticket, $target, $progres) {
            $handover = TicketHandover::query()->create([
                'ticket_id' => $ticket->id,
                'dari_teknisi_id' => $actor->id,
                'ke_teknisi_id' => $target->id,
                'progres_terakhir' => $progres,
                'status_handover' => 'menunggu_terima',
                'waktu_handover' => now(),
            ]);

            $this->log($ticket, $actor, $ticket->status_tiket, $ticket->status_tiket, "Handover diajukan ke {$target->nama_lengkap}: {$progres}");

            $ticket->loadMissing('aset');
            $this->notifications->ticketHandover($ticket, $actor, $target, $progres);

            return $handover;
        });
    }

    public function acceptLatestHandover(User $actor, Ticket $ticket): void
    {
        $handover = TicketHandover::query()
            ->where('ticket_id', $ticket->id)
            ->where('ke_teknisi_id', $actor->id)
            ->where('status_handover', 'menunggu_terima')
            ->latest('id')
            ->first();

        if (! $handover) {
            throw new TicketActionException('Tidak ada handover yang menunggu Anda terima.');
        }

        DB::transaction(function () use ($actor, $ticket, $handover) {
            $handover->forceFill(['status_handover' => 'diterima'])->save();
            $ticket->forceFill(['teknisi_id' => $actor->id])->save();
            $this->log($ticket, $actor, $ticket->status_tiket, $ticket->status_tiket, 'Serah terima diterima, tiket kini dipegang '.$actor->nama_lengkap.'.');
        });
    }

    public function log(Ticket $ticket, User $user, ?string $before, ?string $after, string $note, ?string $photo = null): TicketLog
    {
        return $ticket->logs()->create([
            'user_id' => $user->id,
            'status_sebelum' => $before,
            'status_sesudah' => $after,
            'catatan_aktivitas' => $note,
            'foto_lampiran' => $photo,
            'created_at' => now(),
        ]);
    }

    public function nextNomorTiket(): string
    {
        $prefix = 'TKT-'.now()->format('Ymd').'-';

        $last = Ticket::query()
            ->where('nomor_tiket', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('nomor_tiket')
            ->value('nomor_tiket');

        $sequence = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    private function storePhoto(?UploadedFile $file, ?string $existingPath, string $folder): ?string
    {
        if ($file) {
            return $file->store($folder, 'public');
        }

        if ($existingPath && str_starts_with($existingPath, $folder.'/') && Storage::disk('public')->exists($existingPath)) {
            return $existingPath;
        }

        return null;
    }
}
