<?php

namespace App\Services;

use App\Jobs\SendTicketNotification;
use App\Models\EmailNotification;
use App\Models\Ticket;
use App\Models\User;
use Throwable;

class NotificationService
{
    public function ticketCreated(Ticket $ticket): void
    {
        if ($ticket->urgensi !== 'critical') {
            return;
        }

        $recipients = $this->recipients('manajemen', $ticket);
        $admins = $this->recipients('admin', $ticket);

        foreach ($recipients->merge($admins)->unique('id') as $user) {
            $this->send($ticket, $user, 'critical_baru', 'Tiket critical baru',
                "Tiket critical {$ticket->nomor_tiket} pada aset {$ticket->aset?->kode_sarpras} baru saja dilaporkan dan membutuhkan perhatian segera.");
        }
    }

    public function ticketAssigned(Ticket $ticket): void
    {
        $teknisi = $ticket->teknisi;

        if (! $teknisi) {
            return;
        }

        $this->send($ticket, $teknisi, 'assigned', 'Tiket ditugaskan kepada Anda',
            "Tiket {$ticket->nomor_tiket} telah ditugaskan kepada Anda. Segera periksa detail temuan dan mulai pengerjaan.");
    }

    public function ticketResolved(Ticket $ticket): void
    {
        $recipients = $this->recipients('admin', $ticket)
            ->merge($this->recipients('manajemen', $ticket))
            ->merge($ticket->pelapor ? collect([$ticket->pelapor]) : collect());

        foreach ($recipients->unique('id') as $user) {
            $this->send($ticket, $user, 'resolved', 'Tiket selesai dikerjakan (resolved)',
                "Tiket {$ticket->nomor_tiket} pada aset {$ticket->aset?->kode_sarpras} telah ditandai resolved oleh {$ticket->teknisi?->nama_lengkap}. Menunggu verifikasi akhir admin.");
        }
    }

    public function ticketEscalated(Ticket $ticket, int $jam): void
    {
        foreach ($this->recipients('manajemen', $ticket) as $user) {
            $this->send($ticket, $user, 'eskalasi', 'Eskalasi SLA tiket critical',
                "Tiket critical {$ticket->nomor_tiket} sudah berstatus open lebih dari {$jam} jam dan belum ditangani. Tiket telah ditandai eskalaasi dan membutuhkan tindakan manajemen.");
        }
    }

    public function ticketHandover(Ticket $ticket, User $dari, User $ke, string $progres): void
    {
        $this->send(
            $ticket,
            $ke,
            'handover',
            'Permintaan serah terima (handover) tiket',
            "{$dari->nama_lengkap} mengajukan serah terima tiket {$ticket->nomor_tiket} ({$ticket->aset?->kode_sarpras}) kepada Anda. Progres terakhir: {$progres}"
        );
    }

    private function recipients(string $role, Ticket $ticket)
    {
        return User::query()
            ->where('role', $role)
            ->where('is_active', true)
            ->where(function ($query) use ($ticket) {
                $query->where('unit_kerja_id', $ticket->aset?->unit_induk_id)
                    ->orWhereHas('unitKerja', fn ($unit) => $unit->where('tipe_unit', 'pusat'));
            })
            ->get();
    }

    private function send(Ticket $ticket, User $user, string $tipe, string $judul, string $keterangan): void
    {
        try {
            $record = EmailNotification::query()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'to_email' => $user->email,
                'tipe' => $tipe,
                'subject' => '['.strtoupper($tipe).'] '.$judul.' - '.$ticket->nomor_tiket,
                'body' => $keterangan,
                'status' => 'pending',
            ]);

            SendTicketNotification::dispatch($record->id);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
