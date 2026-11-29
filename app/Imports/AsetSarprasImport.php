<?php

namespace App\Imports;

use App\Models\AsetSarpras;
use App\Models\KategoriSarpras;
use App\Models\UnitKerja;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class AsetSarprasImport implements ToCollection, WithHeadingRow
{
    public const KONDISI = ['bagus', 'cacat_minor', 'butuh_perbaikan', 'dalam_perbaikan', 'afkir'];

    private int $imported = 0;

    /** @var array<int, string> */
    private array $duplicates = [];

    /** @var array<int, string> */
    private array $errors = [];

    public function __construct(private readonly ?int $allowedUnitId = null) {}

    public function collection(Collection $rows): void
    {
        $kategori = KategoriSarpras::query()->pluck('id', 'kode_kategori');
        $units = UnitKerja::query()->pluck('id', 'kode_unit');
        $existing = AsetSarpras::query()->pluck('kode_sarpras')->flip()->all();
        $seen = [];
        $records = [];
        $now = now();

        foreach ($rows as $index => $row) {
            $baris = $index + 2;
            $kode = trim((string) ($row['kode_sarpras'] ?? ''));
            $nama = trim((string) ($row['nama_aset'] ?? ''));

            if ($kode === '' && $nama === '') {
                continue;
            }

            if ($kode === '') {
                $this->errors[] = "Baris {$baris}: kode_sarpras wajib diisi.";

                continue;
            }

            if ($nama === '') {
                $this->errors[] = "Baris {$baris}: nama_aset wajib diisi.";

                continue;
            }

            if (isset($existing[$kode]) || isset($seen[$kode])) {
                $this->duplicates[] = $kode;

                continue;
            }

            $kodeKategori = trim((string) ($row['kode_kategori'] ?? ''));
            $kodeUnit = trim((string) ($row['kode_unit_induk'] ?? ''));

            if (! isset($kategori[$kodeKategori])) {
                $this->errors[] = "Baris {$baris}: kode_kategori '{$kodeKategori}' tidak ditemukan.";

                continue;
            }

            if (! isset($units[$kodeUnit])) {
                $this->errors[] = "Baris {$baris}: kode_unit_induk '{$kodeUnit}' tidak ditemukan.";

                continue;
            }

            if ($this->allowedUnitId !== null && (int) $units[$kodeUnit] !== $this->allowedUnitId) {
                $this->errors[] = "Baris {$baris}: unit di luar unit kerja Anda.";

                continue;
            }

            $kondisi = $this->normalizeKondisi((string) ($row['status_kondisi'] ?? ''));

            if ($kondisi === null) {
                $this->errors[] = "Baris {$baris}: status_kondisi tidak valid (".implode(', ', self::KONDISI).').';

                continue;
            }

            $records[] = [
                'kode_sarpras' => $kode,
                'nama_aset' => $nama,
                'kategori_id' => $kategori[$kodeKategori],
                'unit_induk_id' => $units[$kodeUnit],
                'kode_rangkaian' => $this->nullable($row['kode_rangkaian'] ?? null),
                'spesifikasi_singkat' => $this->nullable($row['spesifikasi_singkat'] ?? null),
                'status_kondisi' => $kondisi,
                'qr_token' => (string) Str::uuid(),
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $seen[$kode] = true;
        }

        foreach (array_chunk($records, 200) as $chunk) {
            AsetSarpras::query()->insert($chunk);
            $this->imported += count($chunk);
        }
    }

    /**
     * @return array{imported: int, duplicates: array<int, string>, errors: array<int, string>}
     */
    public function stats(): array
    {
        return [
            'imported' => $this->imported,
            'duplicates' => $this->duplicates,
            'errors' => $this->errors,
        ];
    }

    private function normalizeKondisi(string $value): ?string
    {
        $value = strtolower(trim(str_replace(['-', ' '], '_', $value)));

        if ($value === '') {
            return 'bagus';
        }

        return in_array($value, self::KONDISI, true) ? $value : null;
    }

    private function nullable(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }
}
