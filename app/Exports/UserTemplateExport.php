<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class UserTemplateExport implements Export, WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new UserTemplateSheet,
            new UserPetunjukSheet,
        ];
    }
}

class UserTemplateSheet implements FromArray, ShouldAutoSize, WithEvents, WithTitle
{
    public function array(): array
    {
        return [
            [
                'nipp', 'nama_lengkap', 'email', 'no_hp', 'role',
                'unit_kerja', 'spesialisasi_tka',
            ],
            [
                '40001', 'Andi Prasetyo', 'andi.prasetyo@kai.id',
                '081240004001', 'kupt', 'DEPO-LOK-JNG', '',
            ],
            [
                '50001', 'Dian Lestari', 'dian.lestari@kai.id',
                '081250005001', 'dc', 'DEPO-LOK-JNG', '',
            ],
        ];
    }

    public function title(): string
    {
        return 'Template Import User';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $sheet->getStyle('A1:G1')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '252271']],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);

                $sheet->freezePane('A2');
            },
        ];
    }
}

class UserPetunjukSheet implements FromArray, ShouldAutoSize, WithEvents, WithTitle
{
    public function array(): array
    {
        $rows = [
            ['PETUNJUK IMPOR USER'],
            ['', ''],
            [
                'NAMA KOLOM', 'KETERANGAN',
            ],
            [
                'nipp', 'Wajib diisi dan unik. Nomor Induk Pegawai, misal: 40001.',
            ],
            [
                'nama_lengkap', 'Wajib diisi. Nama lengkap pengguna.',
            ],
            [
                'email', 'Wajib diisi dan unik. Format alamat email yang valid.',
            ],
            [
                'no_hp', 'Opsional. Nomor HP.',
            ],
            [
                'role', 'Wajib. Pilihan: admin, management, kupt, tka, dc.',
            ],
            [
                'unit_kerja', 'Wajib. Isi NAMA unit kerja persis seperti data di sistem (bukan kode).',
            ],
            [
                'spesialisasi_tka', 'Opsional. Diisi hanya bila role = tka, misal: Mekanik.',
            ],
            [
                '', '',
            ],
            ['ROLE YANG SAH', ''],
            ['role', 'deskripsi', ''],
        ];

        foreach (['admin', 'management', 'kupt', 'tka', 'dc'] as $role) {
            $rows[] = [$role, 'Hak akses '.$role.'.'];
        }

        return $rows;
    }

    public function title(): string
    {
        return 'Petunjuk';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $event->sheet->getDelegate()->getStyle('A1:B1')
                    ->applyFromArray([
                        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '252271']],
                    ]);
            },
        ];
    }
}
