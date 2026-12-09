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
        'open' => ['on_progress', 'closed'],
        'on_progress' => ['pending', 'closed'],
        'pending' => ['on_progress', 'closed'],
    ];

    public const IMPACT_PRIORITY = [
        'tidak_laik_operasi' => ['urgensi' => 'critical', 'jam' => 4],
        'siap_operasi_terbatas' => ['urgensi' => 'high', 'jam' => 8],
        'pembatasan_kecepatan' => ['urgensi' => 'medium', 'jam' => 24],
        'normal' => ['urgensi' => 'low', 'jam' => 72],
    ];

    public function __construct(private readonly NotificationService $notifications) {}

    public function activeTicketFor(?AsetSarpras $asset, ?int $exceptTicketId = null): ?Ticket
    {
        if (! $asset) {
            return null;
        }

        return Ticket::query()
            ->where('aset_id', $asset->id)
            ->where('status_tiket', '!=', 'closed')
            ->when($exceptTicketId, fn ($q) => $q->whereKeyNot($exceptTicketId))
            ->orderByDesc('id')
            ->first();
    }

    public function availableTransitions(User $actor, Ticket $ticket): array
    {
        if ($ticket->status_tiket === 'closed') {
            return $actor->role === 'kupt' ? ['reopen'] : [];
        }

        if ($ticket->status_tiket === 'open' && $ticket->teknisi_id === null) {
            $unitId = $this->ticketUnitId($ticket);

            if ($actor->role === 'tka' && $actor->is_active && $unitId === (int) $actor->unit_kerja_id) {
                return ['claim'];
            }

            if ($actor->role === 'kupt' && $unitId === (int) $actor->unit_kerja_id) {
                return ['assign'];
            }

            return [];
        }

        $allowed = match ($actor->role) {
            'tka' => (int) $ticket->teknisi_id === (int) $actor->id ? ['on_progress', 'pending'] : [],
            'kupt' => (int) $ticket->teknisi_id === (int) $actor->id ? ['on_progress', 'pending'] : [],
            default => [],
        };

        $available = array_values(array_intersect(self::ALLOWED_TRANSITIONS[$ticket->status_tiket] ?? [], $allowed));

        if ($ticket->status_tiket !== 'closed' && in_array($actor->role, ['tka', 'kupt'], true) && (int) $ticket->teknisi_id === (int) $actor->id) {
            $available[] = 'closed';
        }

        return $available;
    }

    public function create(User $reporter, ?AsetSarpras $asset, array $data, ?UploadedFile $photo = null): Ticket
    {
        return DB::transaction(function () use ($reporter, $asset, $data, $photo) {
            $fotoAwal = $this->storePhoto($photo, $data['foto_awal_path'] ?? null, 'tickets/awal');

            $status = 'open';
            $teknisiId = in_array($reporter->role, ['tka', 'kupt'], true) ? $reporter->id : null;
            $penalizedStatus = $asset && $data['dampak_operasi'] === 'tidak_laik_operasi';
            $priority = self::IMPACT_PRIORITY[$data['dampak_operasi']];

            $ticket = Ticket::query()->create([
                'nomor_tiket' => $this->nextNomorTiket(),
                'aset_id' => $asset?->id,
                'nomor_ka' => $data['nomor_ka'] ?? null,
                'nama_ka' => $data['nama_ka'] ?? null,
                'nomor_sarana' => $data['nomor_sarana'] ?? null,
                'komponen' => $data['komponen'] ?? null,
                'pelapor_id' => $reporter->id,
                'teknisi_id' => $teknisiId,
                'sumber_tiket' => $data['sumber_tiket'] ?? 'laporan_temuan',
                'judul_keluhan' => $data['judul_keluhan'],
                'deskripsi_temuan' => $data['deskripsi_temuan'],
                'lokasi_temuan' => $data['lokasi_temuan'],
                'urgensi' => $priority['urgensi'],
                'dampak_operasi' => $data['dampak_operasi'],
                'status_tiket' => $status,
                'foto_awal' => $fotoAwal,
                'batas_sla' => now()->addHours($priority['jam']),
                'waktu_assigned' => $teknisiId ? now() : null,
            ]);

            if ($penalizedStatus && $asset->status_kondisi !== 'afkir') {
                $asset->forceFill(['status_kondisi' => 'butuh_perbaikan'])->save();
            }

            $this->log($ticket, $reporter, null, $status, $teknisiId
                ? 'Tiket dibuat dan ditugaskan ke teknisi pelapor.'
                : 'Tiket dibuat.');

            $ticket->load(['aset.unitInduk', 'teknisi', 'pelapor']);

            $this->notifications->ticketCreated($ticket);

            if ($ticket->teknisi_id) {
                $this->notifications->ticketAssigned($ticket);
            }

            return $ticket;
        });
    }

    public function claim(User $actor, Ticket $ticket): Ticket
    {
        abort_unless($actor->role === 'tka' && $actor->is_active, 403);
        $this->assertSameUnit($actor, $ticket);

        return DB::transaction(function () use ($actor, $ticket): Ticket {
            $claimed = Ticket::query()
                ->whereKey($ticket->id)
                ->where('status_tiket', 'open')
                ->whereNull('teknisi_id')
                ->update([
                    'teknisi_id' => $actor->id,
                    'waktu_assigned' => now(),
                ]);

            if ($claimed !== 1) {
                throw new TicketActionException('Tiket sudah diambil atau ditugaskan.');
            }

            $ticket->refresh()->loadMissing(['aset.unitInduk', 'pelapor', 'teknisi']);
            $this->log($ticket, $actor, 'open', 'open', "Tiket diambil sendiri oleh {$actor->nama_lengkap}.");
            $this->notifications->ticketAssigned($ticket);

            return $ticket;
        });
    }

    public function takeover(User $actor, Ticket $ticket): Ticket
    {
        abort_unless($actor->role === 'kupt' && $actor->is_active, 403);
        $this->assertSameUnit($actor, $ticket);

        return DB::transaction(function () use ($actor, $ticket): Ticket {
            $current = Ticket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            if ($current->status_tiket === 'closed') {
                throw new TicketActionException('Tiket sudah selesai.');
            }
            $current->update(['teknisi_id' => $actor->id, 'waktu_assigned' => now()]);
            $this->cancelPendingHandovers($current);
            $this->log($current, $actor, $current->status_tiket, $current->status_tiket, "Tiket diambil alih oleh {$actor->nama_lengkap}.");

            return $current;
        });
    }

    public function assign(User $actor, Ticket $ticket, User $technician): Ticket
    {
        abort_unless($actor->role === 'kupt' && $actor->is_active, 403);
        abort_unless($technician->role === 'tka' && $technician->is_active, 422, 'Teknisi tujuan harus TKA aktif.');
        $this->assertSameUnit($actor, $ticket);
        abort_unless((int) $technician->unit_kerja_id === (int) $actor->unit_kerja_id, 403);

        return DB::transaction(function () use ($actor, $ticket, $technician): Ticket {
            $query = Ticket::query()->whereKey($ticket->id)->where('status_tiket', 'open');
            if ($ticket->teknisi_id === null) {
                $query->whereNull('teknisi_id');
            }

            $assigned = $query->update([
                'teknisi_id' => $technician->id,
                'waktu_assigned' => now(),
            ]);

            if ($assigned !== 1) {
                throw new TicketActionException('Tiket sudah diambil atau ditugaskan.');
            }

            $this->cancelPendingHandovers($ticket);
            $ticket->refresh()->loadMissing(['aset.unitInduk', 'pelapor', 'teknisi']);
            $actorNote = $ticket->wasRecentlyCreated ? '' : '';
            $this->log($ticket, $actor, 'open', 'open', "Tiket ditugaskan oleh {$actor->nama_lengkap} kepada {$technician->nama_lengkap}.");
            $this->notifications->ticketAssigned($ticket);

            return $ticket;
        });
    }

    public function reopen(User $actor, Ticket $ticket, string $reason): Ticket
    {
        abort_unless($actor->role === 'kupt', 403);
        abort_unless(trim($reason) !== '', 422, 'Alasan pembukaan kembali wajib diisi.');
        $this->assertSameUnit($actor, $ticket);

        return DB::transaction(function () use ($actor, $ticket, $reason): Ticket {
            $reopened = Ticket::query()
                ->whereKey($ticket->id)
                ->where('status_tiket', 'closed')
                ->update([
                    'status_tiket' => 'on_progress',
                    'waktu_closed' => null,
                    'waktu_mulai_kerja' => $ticket->waktu_mulai_kerja ?? now(),
                ]);

            if ($reopened !== 1) {
                throw new TicketActionException('Tiket tidak dapat dibuka kembali.');
            }

            $ticket->refresh()->loadMissing(['aset.unitInduk', 'pelapor', 'teknisi']);
            if ($ticket->aset && in_array($ticket->aset->status_kondisi, ['bagus', 'cacat_minor'], true)) {
                $ticket->aset->forceFill(['status_kondisi' => 'dalam_perbaikan'])->save();
            }

            $this->log($ticket, $actor, 'closed', 'on_progress', "Dibuka kembali oleh {$actor->nama_lengkap}. Alasan: ".trim($reason));

            return $ticket;
        });
    }

    public function transition(User $actor, Ticket $ticket, string $to, array $data = [], ?UploadedFile $photo = null): Ticket
    {
        if ($actor->role === 'tka' && (int) $ticket->teknisi_id !== (int) $actor->id) {
            throw new TicketActionException('Tiket ini bukan tugas Anda.');
        }

        if ($ticket->status_tiket === 'closed') {
            throw new TicketActionException('Tiket sudah selesai dan tidak dapat diubah.');
        }

        $allowedNext = self::ALLOWED_TRANSITIONS[$ticket->status_tiket] ?? [];
        if ($to === 'closed' && in_array($actor->role, ['tka', 'kupt'], true) && (int) $ticket->teknisi_id === (int) $actor->id) {
            $allowedNext[] = 'closed';
        }
        if (! in_array($to, $allowedNext, true)) {
            throw new TicketActionException("Transisi status dari {$ticket->status_tiket} ke {$to} tidak diizinkan.");
        }

        if (! in_array($to, $this->availableTransitions($actor, $ticket), true)) {
            throw new TicketActionException('Role Anda tidak boleh mengubah tiket ke status tersebut.');
        }

        if ($to === 'pending' && blank($data['keterangan_pending'] ?? null)) {
            throw new TicketActionException('Keterangan pending wajib diisi.');
        }

        if ($to === 'closed' && (blank($data['catatan'] ?? null) || ! $photo)) {
            throw new TicketActionException('Catatan perbaikan dan foto akhir wajib diisi.');
        }

        return DB::transaction(function () use ($actor, $ticket, $to, $data, $photo) {
            $current = Ticket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            if ($current->status_tiket !== $ticket->status_tiket || $current->teknisi_id !== $ticket->teknisi_id) {
                throw new TicketActionException('Tiket sudah berubah. Muat ulang halaman sebelum mencoba lagi.');
            }

            $from = $ticket->status_tiket;
            $fotoAkhir = $this->storePhoto($photo, $data['foto_akhir_path'] ?? null, 'tickets/akhir');
            $ticket->status_tiket = $to;

            match ($to) {
                'on_progress' => $ticket->forceFill([
                    'waktu_mulai_kerja' => $ticket->waktu_mulai_kerja ?? now(),
                ]),
                'pending' => $ticket->forceFill([
                    'keterangan_pending' => $data['keterangan_pending'],
                ]),
                'closed' => $ticket->forceFill([
                    'waktu_closed' => now(),
                    'catatan_perbaikan' => $data['catatan'],
                    'foto_akhir' => $fotoAkhir,
                    'admin_verifikator_id' => $actor->role === 'admin' ? $actor->id : $ticket->admin_verifikator_id,
                ]),
                default => null,
            };

            $updated = Ticket::query()->whereKey($ticket->id)
                ->where('status_tiket', $from)
                ->where('teknisi_id', $ticket->teknisi_id)
                ->update($ticket->getDirty());

            if ($updated !== 1) {
                if ($photo && $fotoAkhir) {
                    Storage::disk('public')->delete($fotoAkhir);
                }

                throw new TicketActionException('Tiket sudah berubah. Muat ulang halaman sebelum mencoba lagi.');
            }

            if (in_array($to, ['pending', 'closed'], true)) {
                $this->cancelPendingHandovers($ticket);
            }

            if ($to === 'closed' && $ticket->aset && ! $this->activeTicketFor($ticket->aset, $ticket->id)) {
                $ticket->aset->forceFill([
                    'status_kondisi' => $ticket->aset->status_kondisi === 'afkir' ? 'afkir' : 'bagus',
                ])->save();
            }

            if ($to === 'on_progress' && $ticket->aset && in_array($ticket->aset->status_kondisi, ['bagus', 'cacat_minor'], true)) {
                $ticket->aset->forceFill(['status_kondisi' => 'dalam_perbaikan'])->save();
            }

            $this->log($ticket, $actor, $from, $to, $data['catatan'] ?? "Status berubah dari {$from} ke {$to}.");

            $ticket->refresh()->loadMissing(['aset.unitInduk', 'pelapor', 'teknisi']);

            if ($to === 'closed') {
                $this->notifications->ticketClosed($ticket);
            }

            return $ticket;
        });
    }

    public function handover(User $actor, Ticket $ticket, int $keTeknisiId, string $progres): TicketHandover
    {
        if ((int) $ticket->teknisi_id !== $actor->id) {
            throw new TicketActionException('Hanya teknisi pemegang tiket yang boleh melakukan handover.');
        }

        if (! in_array($ticket->status_tiket, ['open', 'on_progress'], true)) {
            throw new TicketActionException('Handover hanya untuk tiket berstatus open atau on_progress.');
        }

        if ($keTeknisiId === $actor->id) {
            throw new TicketActionException('Tidak bisa handover ke diri sendiri.');
        }

        $target = User::query()
            ->whereKey($keTeknisiId)
            ->where('role', 'tka')
            ->where('is_active', true)
            ->where('unit_kerja_id', $this->ticketUnitId($ticket))
            ->first();

        if (! $target) {
            throw new TicketActionException('Teknisi tujuan harus TKA aktif di unit aset yang sama.');
        }

        return DB::transaction(function () use ($actor, $ticket, $target, $progres) {
            $ticket = Ticket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            if ((int) $ticket->teknisi_id !== $actor->id || ! in_array($ticket->status_tiket, ['open', 'on_progress'], true)) {
                throw new TicketActionException('Tiket sudah berubah dan tidak dapat diserahterimakan.');
            }

            $ticket->handovers()->where('status_handover', 'menunggu_terima')
                ->where('dari_teknisi_id', '!=', $ticket->teknisi_id)
                ->update(['status_handover' => 'dibatalkan']);

            if (TicketHandover::query()->where('ticket_id', $ticket->id)->where('status_handover', 'menunggu_terima')->exists()) {
                throw new TicketActionException('Sudah ada handover yang menunggu diterima pada tiket ini.');
            }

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
        DB::transaction(function () use ($actor, $ticket) {
            $ticket = Ticket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            $handover = TicketHandover::query()
                ->where('ticket_id', $ticket->id)
                ->where('ke_teknisi_id', $actor->id)
                ->where('status_handover', 'menunggu_terima')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $handover) {
                throw new TicketActionException('Tidak ada handover yang menunggu Anda terima.');
            }

            if (! $actor->is_active || $actor->role !== 'tka'
                || (int) $actor->unit_kerja_id !== $this->ticketUnitId($ticket)
                || ! in_array($ticket->status_tiket, ['open', 'on_progress'], true)
                || (int) $ticket->teknisi_id !== (int) $handover->dari_teknisi_id) {
                throw new TicketActionException('Handover tidak berlaku karena status tiket atau teknisi telah berubah.');
            }

            $handover->forceFill(['status_handover' => 'diterima'])->save();
            $ticket->forceFill(['teknisi_id' => $actor->id])->save();
            $this->log($ticket, $actor, $ticket->status_tiket, $ticket->status_tiket, 'Serah terima diterima, tiket kini dipegang '.$actor->nama_lengkap.'.');
        });
    }

    private function cancelPendingHandovers(Ticket $ticket): void
    {
        $ticket->handovers()->where('status_handover', 'menunggu_terima')
            ->update(['status_handover' => 'dibatalkan']);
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
        return app(DailyNumberService::class)->next('TKT');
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

    private function assertSameUnit(User $actor, Ticket $ticket): void
    {
        if ($actor->hasAllUnitsAccess()) {
            return;
        }

        abort_unless($this->ticketUnitId($ticket) === (int) $actor->unit_kerja_id, 403, 'Tiket di luar unit kerja Anda.');
    }

    private function ticketUnitId(Ticket $ticket): int
    {
        return (int) ($ticket->aset?->unit_induk_id ?? $ticket->pelapor?->unit_kerja_id);
    }
}
