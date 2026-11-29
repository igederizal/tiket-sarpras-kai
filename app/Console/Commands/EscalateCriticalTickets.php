<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class EscalateCriticalTickets extends Command
{
    protected $signature = 'tickets:escalate-critical {--jam=1 : Batas jam tiket open sebelum dieskalasi}';

    protected $description = 'Eskalasi tiket critical yang masih open melebihi batas jam dan kirim email ke manajemen';

    public function handle(NotificationService $notifications): int
    {
        $jam = (int) $this->option('jam');

        $tickets = Ticket::query()
            ->with(['aset.unitInduk', 'pelapor', 'teknisi'])
            ->where('urgensi', 'critical')
            ->where('status_tiket', 'open')
            ->where('is_escalated', false)
            ->where('created_at', '<=', now()->subHours($jam))
            ->get();

        $escalated = 0;

        foreach ($tickets as $ticket) {
            $ticket->forceFill(['is_escalated' => true])->save();

            $ticket->logs()->create([
                'user_id' => $ticket->pelapor_id,
                'status_sebelum' => 'open',
                'status_sesudah' => 'open',
                'catatan_aktivitas' => "Eskalasi otomatis: tiket critical open lebih dari {$jam} jam.",
                'created_at' => now(),
            ]);

            $notifications->ticketEscalated($ticket, $jam);

            $this->line("Eskalasi: {$ticket->nomor_tiket} ({$ticket->aset?->kode_sarpras})");
            $escalated++;
        }

        $this->info("Selesai. {$escalated} tiket dieskalasi.");

        return self::SUCCESS;
    }
}
