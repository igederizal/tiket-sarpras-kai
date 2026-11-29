<?php

namespace App\Exports\Sheets;

use App\Models\AsetSarpras;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class RekapKondisiAsetSheet extends BaseSheet implements FromCollection, WithHeadings, WithMapping, WithTitle
{
    public function title(): string
    {
        return 'Rekap Kondisi Aset';
    }

    public function collection(): Enumerable
    {
        return AsetSarpras::query()
            ->with(['kategori:id,nama_kategori,kelompok_aset', 'unitInduk:id,nama_unit,wilayah_daop'])
            ->when(! $this->user->hasAllUnitsAccess(), fn (Builder $q) => $q->where('unit_induk_id', $this->user->unit_kerja_id))
            ->orderBy('kode_sarpras')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Kode Sarpras',
            'Nama Aset',
            'Kategori',
            'Kelompok',
            'Kode Rangkaian',
            'Unit Induk',
            'Wilayah',
            'Status Kondisi',
            'Perawatan Berikutnya',
            'QR Token',
        ];
    }

    public function map($aset): array
    {
        return [
            $aset->kode_sarpras,
            $aset->nama_aset,
            $aset->kategori?->nama_kategori,
            $aset->kategori?->kelompok_aset,
            $aset->kode_rangkaian,
            $aset->unitInduk?->nama_unit,
            $aset->unitInduk?->wilayah_daop,
            $aset->status_kondisi,
            $aset->jadwal_perawatan_berikutnya?->format('Y-m-d'),
            $aset->qr_token,
        ];
    }
}
