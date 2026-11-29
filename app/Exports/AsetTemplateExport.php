<?php

namespace App\Exports;

use App\Models\KategoriSarpras;
use App\Models\UnitKerja;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class AsetTemplateExport implements Export, WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new AsetTemplateSheet,
            new AsetReferenceSheet,
        ];
    }
}

class AsetTemplateSheet implements FromArray, ShouldAutoSize, WithEvents, WithTitle
{
    public function array(): array
    {
        return [
            ['kode_sarpras', 'nama_aset', 'kode_kategori', 'kode_unit_induk', 'kode_rangkaian', 'spesifikasi_singkat', 'status_kondisi'],
            ['CC206-13-99', 'Lokomotif CC206 13 99', 'LOK', 'DEPO-LOK-JNG', 'CC206-13', 'Lokomotif diesel elektrik 1500 HP', 'bagus'],
            ['SINYAL-MGR-99', 'Sinyal Elektrik Manggarai 99', 'SNT', 'RESOR-JR-MGR', '', 'Sinyal muka LED, sistem elektrik', 'cacat_minor'],
        ];
    }

    public function title(): string
    {
        return 'Template Import Aset';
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

                $notes = [
                    'A1' => 'Wajib diisi dan unik. Baris dengan kode yang sudah ada akan dilewati (duplikat).',
                    'B1' => 'Wajib diisi. Nama aset/sarpras.',
                    'C1' => 'Wajib. Lihat sheet "Referensi Kode". Contoh: LOK, KRT, JRB, SNT, FST.',
                    'D1' => 'Wajib. Lihat sheet "Referensi Kode". Contoh: PUSAT, DAOP-1, DEPO-LOK-JNG.',
                    'E1' => 'Opsional. Kode rangkaian, mis. CC206-13. Boleh dikosongkan.',
                    'F1' => 'Opsional. Spesifikasi singkat aset.',
                    'G1' => 'Opsional. Pilihan: bagus, cacat_minor, butuh_perbaikan, dalam_perbaikan, afkir. Kosong = bagus.',
                ];

                foreach ($notes as $cell => $note) {
                    $sheet->getComment($cell)->getText()->createTextRun($note);
                }
            },
        ];
    }
}

class AsetReferenceSheet implements FromArray, ShouldAutoSize, WithEvents, WithTitle
{
    public function title(): string
    {
        return 'Referensi Kode';
    }

    public function array(): array
    {
        $rows = [
            ['KODE KATEGORI (kolom kode_kategori)'],
            ['kode_kategori', 'nama_kategori', 'kelompok_aset'],
        ];

        $kategori = KategoriSarpras::query()->orderBy('kode_kategori')->get(['kode_kategori', 'nama_kategori', 'kelompok_aset']);

        if ($kategori->isEmpty()) {
            $rows[] = ['(belum ada data kategori di database)', '', ''];
        } else {
            foreach ($kategori as $item) {
                $rows[] = [$item->kode_kategori, $item->nama_kategori, $item->kelompok_aset];
            }
        }

        $rows[] = ['', '', ''];
        $rows[] = ['KODE UNIT KERJA (kolom kode_unit_induk)'];
        $rows[] = ['kode_unit', 'nama_unit', 'tipe_unit'];

        $units = UnitKerja::query()->orderBy('kode_unit')->get(['kode_unit', 'nama_unit', 'tipe_unit']);

        if ($units->isEmpty()) {
            $rows[] = ['(belum ada data unit kerja di database)', '', ''];
        } else {
            foreach ($units as $item) {
                $rows[] = [$item->kode_unit, $item->nama_unit, $item->tipe_unit];
            }
        }

        $rows[] = ['', '', ''];
        $rows[] = ['STATUS KONDISI (kolom status_kondisi)'];
        $rows[] = ['nilai', 'keterangan', ''];

        foreach ([
            'bagus' => 'Kondisi baik, siap operasi (default bila kosong).',
            'cacat_minor' => 'Ada cacat ringan, masih dapat dioperasikan.',
            'butuh_perbaikan' => 'Perlu perbaikan, belum laik operasi.',
            'dalam_perbaikan' => 'Sedang dalam proses perbaikan.',
            'afkir' => 'Sudah tidak laik pakai / dikeluarkan dari operasi.',
        ] as $value => $keterangan) {
            $rows[] = [$value, $keterangan, ''];
        }

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $highest = $sheet->getHighestRow();

                for ($row = 1; $row <= $highest; $row++) {
                    $value = (string) $sheet->getCell('A'.$row)->getValue();
                    $isSectionTitle = $value !== '' && ! str_contains($value, ' ') === false && str_contains($value, '(');

                    if ($isSectionTitle) {
                        $sheet->mergeCells('A'.$row.':C'.$row);
                        $sheet->getStyle('A'.$row.':C'.$row)->applyFromArray([
                            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FF6F00']],
                        ]);
                    }

                    if (in_array($value, ['kode_kategori', 'kode_unit', 'nilai'], true)) {
                        $sheet->getStyle('A'.$row.':C'.$row)->applyFromArray([
                            'font' => ['bold' => true],
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                        ]);
                    }
                }
            },
        ];
    }
}
