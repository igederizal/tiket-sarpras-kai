<?php

namespace App\Exports\Sheets;

use App\Models\TicketLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class LogAktivitasSheet extends BaseSheet implements FromCollection, WithHeadings, WithMapping, WithTitle
{
    public function title(): string
    {
        return 'Log Aktivitas';
    }

    public function collection(): Enumerable
    {
        return TicketLog::query()
            ->with(['ticket:id,nomor_tiket', 'user:id,nama_lengkap,nipp,role'])
            ->when(
                ! $this->user->hasAllUnitsAccess(),
                fn (Builder $q) => $q->whereHas('ticket', fn (Builder $t) => $t->whereHas('aset', fn (Builder $a) => $a->where('unit_induk_id', $this->user->unit_kerja_id)))
            )
            ->orderByDesc('id')
            ->get();
    }

    public function headings(): array
    {
        return [
            'ID Log',
            'Nomor Tiket',
            'Waktu',
            'User',
            'NIPP',
            'Role',
            'Status Sebelum',
            'Status Sesudah',
            'Catatan Aktivitas',
            'Foto Lampiran',
        ];
    }

    public function map($log): array
    {
        return [
            $log->id,
            $log->ticket?->nomor_tiket,
            $log->created_at?->format('Y-m-d H:i:s'),
            $log->user?->nama_lengkap,
            $log->user?->nipp,
            $log->user?->role,
            $log->status_sebelum,
            $log->status_sesudah,
            $log->catatan_aktivitas,
            $log->foto_lampiran,
        ];
    }
}
