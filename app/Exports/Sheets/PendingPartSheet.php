<?php

namespace App\Exports\Sheets;

use App\Services\AnalyticsService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class PendingPartSheet extends BaseSheet implements FromCollection, WithHeadings, WithMapping, WithTitle
{
    public function title(): string
    {
        return 'Pending Part';
    }

    public function collection(): Collection
    {
        return collect((new AnalyticsService)->pendingPartTickets($this->user, 500));
    }

    public function headings(): array
    {
        return [
            'Nomor Tiket',
            'Kode Sarpras',
            'Nama Aset',
            'Unit Kerja',
            'Keterangan Pending Part',
            'Teknisi',
            'Tertahan Sejak',
            'Durasi (hari)',
            'Durasi (jam)',
        ];
    }

    public function map($row): array
    {
        return [
            $row['nomor_tiket'],
            $row['kode_sarpras'],
            $row['nama_aset'],
            $row['unit'],
            $row['keterangan'],
            $row['teknisi'],
            $row['sejak'],
            $row['hari'],
            $row['total_jam'],
        ];
    }
}
