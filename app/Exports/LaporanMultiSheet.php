<?php

namespace App\Exports;

use App\Exports\Sheets\DataTiketSheet;
use App\Exports\Sheets\LogAktivitasSheet;
use App\Exports\Sheets\PendingPartSheet;
use App\Exports\Sheets\RekapKondisiAsetSheet;
use App\Models\User;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class LaporanMultiSheet implements Export, WithMultipleSheets
{
    /**
     * @param array<string, mixed> $filters
     */
    public function __construct(
        private readonly User $user,
        private readonly array $filters = [],
    ) {
    }

    public function sheets(): array
    {
        return [
            'Rekap Kondisi Aset' => new RekapKondisiAsetSheet($this->user),
            'Data Tiket & SLA' => new DataTiketSheet($this->user, $this->filters),
            'Pending Part' => new PendingPartSheet($this->user),
            'Log Aktivitas' => new LogAktivitasSheet($this->user),
        ];
    }
}
