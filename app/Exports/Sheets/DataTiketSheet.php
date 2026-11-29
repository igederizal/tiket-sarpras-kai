<?php

namespace App\Exports\Sheets;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class DataTiketSheet extends BaseSheet implements FromCollection, WithHeadings, WithMapping, WithTitle
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        User $user,
        private readonly array $filters = [],
    ) {
        parent::__construct($user);
    }

    public function title(): string
    {
        return 'Data Tiket & SLA';
    }

    public function collection(): Enumerable
    {
        return Ticket::query()
            ->with([
                'aset:id,kode_sarpras,nama_aset,kode_rangkaian',
                'pelapor:id,nama_lengkap,nipp',
                'teknisi:id,nama_lengkap,nipp',
                'adminVerifikator:id,nama_lengkap',
            ])
            ->when($this->user->role !== 'manajemen', fn (Builder $q) => $q->whereHas('aset', fn (Builder $a) => $a->where('unit_induk_id', $this->user->unit_kerja_id)))
            ->when(! empty($this->filters['dari']), fn (Builder $q) => $q->whereDate('created_at', '>=', $this->filters['dari']))
            ->when(! empty($this->filters['sampai']), fn (Builder $q) => $q->whereDate('created_at', '<=', $this->filters['sampai']))
            ->when(! empty($this->filters['status']), fn (Builder $q) => $q->where('status_tiket', $this->filters['status']))
            ->orderByDesc('created_at')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Nomor Tiket',
            'Kode Sarpras',
            'Nama Aset',
            'Rangkaian',
            'Sumber',
            'Judul Keluhan',
            'Urgensi',
            'Dampak Operasi',
            'Status',
            'Pelapor',
            'Teknisi',
            'Verifikator',
            'Batas SLA',
            'Waktu Assigned',
            'Waktu Mulai',
            'Waktu Resolved',
            'Waktu Closed',
            'Durasi Kerja (jam)',
            'Durasi Total (jam)',
            'SLA Terlampaui',
            'Eskalasi',
            'Dibuat',
        ];
    }

    public function map($ticket): array
    {
        $durasiKerja = ($ticket->waktu_mulai_kerja && $ticket->waktu_resolved)
            ? round($ticket->waktu_mulai_kerja->diffInMinutes($ticket->waktu_resolved) / 60, 2)
            : null;

        $durasiTotal = $ticket->waktu_resolved
            ? round($ticket->created_at->diffInMinutes($ticket->waktu_resolved) / 60, 2)
            : null;

        $terlampaui = false;

        if ($ticket->batas_sla) {
            $terlampaui = in_array($ticket->status_tiket, ['closed', 'rejected'], true)
                ? (($ticket->waktu_resolved ?? $ticket->waktu_closed) > $ticket->batas_sla)
                : (now() > $ticket->batas_sla);
        }

        return [
            $ticket->nomor_tiket,
            $ticket->aset?->kode_sarpras,
            $ticket->aset?->nama_aset,
            $ticket->aset?->kode_rangkaian,
            $ticket->sumber_tiket,
            $ticket->judul_keluhan,
            $ticket->urgensi,
            $ticket->dampak_operasi,
            $ticket->status_tiket,
            $ticket->pelapor?->nama_lengkap,
            $ticket->teknisi?->nama_lengkap,
            $ticket->adminVerifikator?->nama_lengkap,
            $ticket->batas_sla?->format('Y-m-d H:i'),
            $ticket->waktu_assigned?->format('Y-m-d H:i'),
            $ticket->waktu_mulai_kerja?->format('Y-m-d H:i'),
            $ticket->waktu_resolved?->format('Y-m-d H:i'),
            $ticket->waktu_closed?->format('Y-m-d H:i'),
            $durasiKerja,
            $durasiTotal,
            $terlampaui ? 'YA' : 'TIDAK',
            $ticket->is_escalated ? 'YA' : 'TIDAK',
            $ticket->created_at?->format('Y-m-d H:i'),
        ];
    }
}
