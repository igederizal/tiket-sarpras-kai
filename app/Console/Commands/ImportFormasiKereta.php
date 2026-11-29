<?php

namespace App\Console\Commands;

use App\Models\AsetSarpras;
use App\Models\FormasiKereta;
use App\Models\KategoriSarpras;
use App\Models\KeretaApi;
use App\Models\UnitKerja;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

#[Signature('app:import-formasi-kereta {file : Path spreadsheet sumber} {--unit= : Kode unit induk sarana} {--tanggal-berlaku=2026-07-08 : Tanggal berlaku formasi awal} {--dry-run : Validasi dan hitung tanpa menulis data}')]
#[Description('Impor daftar KA, sarana, dan formasi awal dari sheet SF dan TS')]
class ImportFormasiKereta extends Command
{
    public function handle(): int
    {
        $path = (string) $this->argument('file');
        if (! is_file($path)) {
            $this->error("File tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        $unitCode = (string) ($this->option('unit') ?: 'DEPO-KRT-YK');
        $unit = UnitKerja::query()->where('kode_unit', $unitCode)->first();
        if (! $unit && $unitCode === 'DEPO-KRT-YK') {
            $unit = UnitKerja::query()->create([
                'kode_unit' => $unitCode,
                'nama_unit' => 'Depo Kereta Yogyakarta',
                'wilayah_daop' => 'Daop 6 Yogyakarta',
                'tipe_unit' => 'depo_sarana',
            ]);
            $this->warn("Unit {$unitCode} dibuat.");
        }
        if (! $unit) {
            $this->error('Unit induk tidak ditemukan. Gunakan --unit=KODE_UNIT.');

            return self::FAILURE;
        }

        try {
            $tanggalBerlaku = Carbon::createFromFormat('Y-m-d', (string) ($this->option('tanggal-berlaku') ?: '2026-07-08'))->toDateString();
        } catch (\Throwable) {
            $this->error('Tanggal berlaku harus berformat YYYY-MM-DD.');

            return self::FAILURE;
        }

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $reader->setReadEmptyCells(false);
        $book = $reader->load($path);

        $sf = $book->getSheetByName('SF');
        $ts = $book->getSheetByName('TS');
        if (! $sf || ! $ts) {
            $this->error('Spreadsheet wajib memiliki sheet SF dan TS.');

            return self::FAILURE;
        }

        $trains = $this->extractStamformasi($sf);
        if ($trains === []) {
            $this->error('Tidak ada KA dengan nomor dan nama yang dapat dibaca dari sheet SF.');

            return self::FAILURE;
        }

        $trainSets = $this->extractTrainSets($ts);
        $inventoryCodes = collect($this->extractTrainMerkAssets($book->getSheetByName('Train Merk')))
            ->merge($this->extractArmadaAssets($book->getSheetByName('Armada setelah TEA 234')));
        $trainSetCodes = collect($trainSets)->flatMap(fn (array $set) => $set['sarana']);
        $stamformasiCodes = collect($trains)->flatMap(fn (array $train) => $train['sarana']);
        $allCodes = $inventoryCodes->merge($trainSetCodes)->merge($stamformasiCodes)->filter()->unique()->values();

        $preferredByKey = [];
        foreach ($allCodes as $code) {
            $key = $this->assetKey($code);
            if ($key !== null && ! isset($preferredByKey[$key])) {
                $preferredByKey[$key] = $code;
            }
        }

        $formationCount = collect($trains)->sum(fn (array $train) => collect($train['sarana'])
            ->map(fn (string $code) => $this->assetKey($code))
            ->filter()
            ->unique()
            ->count());

        if (! $this->option('dry-run')) {
            DB::transaction(function () use ($allCodes, $preferredByKey, $trains, $tanggalBerlaku, $unit): void {
                $category = KategoriSarpras::query()->firstOrCreate(
                    ['kode_kategori' => 'SARANA-IMPOR'],
                    ['nama_kategori' => 'Sarana Kereta', 'kelompok_aset' => 'sarana', 'deskripsi' => 'Kategori sarana hasil impor train formation.'],
                );

                $existing = AsetSarpras::query()->get();
                $assetByKey = [];
                $existingByCode = [];
                foreach ($existing as $asset) {
                    $existingByCode[$asset->kode_sarpras] = $asset;
                    $key = $this->assetKey($asset->kode_sarpras);
                    if ($key !== null) {
                        $assetByKey[$key] = $asset;
                    }
                }

                foreach ($allCodes as $code) {
                    $key = $this->assetKey($code);
                    if ($key !== null && isset($assetByKey[$key])) {
                        continue;
                    }

                    $canonical = $key !== null ? ($preferredByKey[$key] ?? $code) : $code;
                    $asset = $existingByCode[$canonical] ?? AsetSarpras::query()->create([
                        'kode_sarpras' => $canonical,
                        'nama_aset' => $canonical,
                        'kategori_id' => $category->id,
                        'unit_induk_id' => $unit->id,
                        'status_kondisi' => 'bagus',
                        'qr_token' => (string) Str::uuid(),
                    ]);

                    $existingByCode[$canonical] = $asset;
                    if ($key !== null) {
                        $assetByKey[$key] = $asset;
                    }
                }

                foreach ($trains as $train) {
                    $ka = KeretaApi::query()->updateOrCreate(
                        ['nomor_ka' => $train['nomor_ka'], 'nama_ka' => $train['nama_ka']],
                        ['relasi' => $train['relasi']],
                    );

                    $position = 0;
                    $seen = [];
                    foreach ($train['sarana'] as $code) {
                        $key = $this->assetKey($code);
                        $asset = $key !== null ? ($assetByKey[$key] ?? null) : ($existingByCode[$code] ?? null);
                        if (! $asset || isset($seen[$asset->id])) {
                            continue;
                        }

                        $seen[$asset->id] = true;
                        $position++;
                        FormasiKereta::query()->updateOrCreate(
                            [
                                'kereta_api_id' => $ka->id,
                                'aset_sarpras_id' => $asset->id,
                                'berlaku_mulai' => $tanggalBerlaku,
                            ],
                            ['posisi' => $position],
                        );
                    }
                }
            });
        }

        $this->info('KA: '.count($trains));
        $this->info('Sarana unik: '.count($preferredByKey));
        $this->info('Formasi: '.$formationCount.' posisi pada '.count($trains).' KA');
        $this->info('Train set TS: '.count($trainSets));

        return self::SUCCESS;
    }

    /** @return array<int, array{nomor_ka: string, nama_ka: string, relasi: ?string, sarana: array<int, string>}> */
    private function extractStamformasi(Worksheet $sheet): array
    {
        $matrix = $sheet->toArray(null, true, true, false);
        $blockStarts = [];
        foreach ($matrix as $rowIndex => $row) {
            if (mb_strtolower($this->cleanText($row[0] ?? null)) === 'no ka') {
                $blockStarts[] = $rowIndex;
            }
        }

        $trains = [];
        foreach ($blockStarts as $blockIndex => $start) {
            $end = $blockStarts[$blockIndex + 1] ?? count($matrix);
            $labels = ['nomor' => $start];
            for ($row = $start + 1; $row < min($start + 7, $end); $row++) {
                $label = mb_strtolower($this->cleanText($matrix[$row][0] ?? null));
                if (str_contains($label, 'nama ka')) {
                    $labels['nama'] = $row;
                } elseif (str_contains($label, 'relasi')) {
                    $labels['relasi'] = $row;
                } elseif (str_contains($label, 'tanggal')) {
                    $labels['tanggal'] = $row;
                }
            }

            if (! isset($labels['nama'])) {
                continue;
            }

            $lastColumn = 0;
            foreach ([$labels['nomor'], $labels['nama']] as $row) {
                foreach ($matrix[$row] ?? [] as $column => $value) {
                    if ($this->cleanText($value) !== '') {
                        $lastColumn = max($lastColumn, $column);
                    }
                }
            }

            for ($column = 1; $column <= $lastColumn; $column++) {
                $nomor = $this->cleanText($matrix[$labels['nomor']][$column] ?? null);
                $nama = $this->cleanText($matrix[$labels['nama']][$column] ?? null);
                if ($nomor === '' || $nama === '') {
                    continue;
                }

                $relasi = isset($labels['relasi'])
                    ? $this->cleanText($matrix[$labels['relasi']][$column] ?? null)
                    : '';
                $saranaStart = ($labels['tanggal'] ?? ($labels['nomor'] + 3)) + 1;
                $sarana = [];
                for ($row = $saranaStart; $row < $end; $row++) {
                    $code = $this->normalizeAssetCode($matrix[$row][$column] ?? null);
                    if ($code !== null) {
                        $sarana[] = $code;
                    }
                }

                $trains[] = [
                    'nomor_ka' => $nomor,
                    'nama_ka' => $nama,
                    'relasi' => $relasi !== '' ? $relasi : null,
                    'sarana' => array_values(array_unique($sarana)),
                ];
            }
        }

        return $trains;
    }

    /** @return array<int, array{nomor_ts: string, nama_ka: string, sarana: array<int, string>}> */
    private function extractTrainSets(Worksheet $sheet): array
    {
        $matrix = $sheet->toArray(null, true, true, false);
        $headerRow = null;
        foreach ($matrix as $index => $row) {
            $headers = array_map(fn ($cell) => mb_strtolower($this->cleanText($cell)), $row);
            if (in_array('no-ts', $headers, true) && in_array('nama ka', $headers, true)) {
                $headerRow = $index;
                break;
            }
        }

        if ($headerRow === null) {
            return [];
        }

        $sets = [];
        $current = null;
        foreach (array_slice($matrix, $headerRow + 1) as $row) {
            $nomorTs = $this->cleanText($row[1] ?? null);
            $nama = $this->cleanText($row[3] ?? null);
            if ($nomorTs !== '' && $nama !== '' && $nama !== '-') {
                if ($current !== null && $current['sarana'] !== []) {
                    $sets[] = $current;
                }

                $current = ['nomor_ts' => $nomorTs, 'nama_ka' => $nama, 'sarana' => []];
            }

            if ($current === null) {
                continue;
            }

            $code = $this->normalizeAssetCode($this->cleanText($row[5] ?? null).' '.$this->cleanText($row[6] ?? null));
            if ($code !== null) {
                $current['sarana'][] = $code;
            }
        }

        if ($current !== null && $current['sarana'] !== []) {
            $sets[] = $current;
        }

        return $sets;
    }

    /** @return array<int, string> */
    private function extractTrainMerkAssets(?Worksheet $sheet): array
    {
        if (! $sheet) {
            return [];
        }

        $matrix = $sheet->toArray(null, true, true, false);
        $headerRow = null;
        foreach ($matrix as $index => $row) {
            $line = mb_strtolower($this->cleanText(implode(' ', array_map(fn ($cell) => (string) $cell, $row))));
            if (str_contains($line, 'jenis') && str_contains($line, 'seri')) {
                $headerRow = $index;
                break;
            }
        }

        if ($headerRow === null) {
            return [];
        }

        $codes = [];
        foreach (array_slice($matrix, $headerRow + 1) as $row) {
            $code = $this->normalizeAssetCode($this->cleanText($row[2] ?? null).' '.$this->cleanText($row[3] ?? null));
            if ($code !== null) {
                $codes[] = $code;
            }
        }

        return array_values(array_unique($codes));
    }

    /** @return array<int, string> */
    private function extractArmadaAssets(?Worksheet $sheet): array
    {
        if (! $sheet) {
            return [];
        }

        $matrix = $sheet->toArray(null, true, true, false);
        $headerRow = null;
        foreach ($matrix as $index => $row) {
            $line = mb_strtolower($this->cleanText(implode(' ', array_map(fn ($cell) => (string) $cell, $row))));
            if (str_contains($line, 'jenis kereta')) {
                $headerRow = $index;
                break;
            }
        }

        if ($headerRow === null) {
            return [];
        }

        $codes = [];
        $currentType = '';
        foreach (array_slice($matrix, $headerRow + 1) as $row) {
            $type = $this->cleanText($row[1] ?? null);
            if ($type !== '') {
                $currentType = $type;
            }

            if ($currentType === '') {
                continue;
            }

            for ($column = 2; $column <= 21; $column++) {
                $code = $this->normalizeAssetCode($currentType.' '.$this->cleanText($row[$column] ?? null));
                if ($code !== null) {
                    $codes[] = $code;
                }
            }
        }

        return array_values(array_unique($codes));
    }

    private function normalizeAssetCode(mixed $value): ?string
    {
        $text = mb_strtoupper($this->cleanText($value));
        if ($text === '') {
            return null;
        }

        $text = str_replace(['.', ','], ' ', $text);
        $text = $this->cleanText($text);
        $text = $this->cleanText(preg_replace('/\s+(YK|JAK|BD|SLO|KTA)$/', '', $text) ?? $text);

        if (! preg_match('/^(.*?)\s+(\d{1,2})\s+(\d{1,3})\s+(\d{1,3})$/', $text, $matches)) {
            return null;
        }

        $prefix = $this->cleanText($matches[1]);
        if ($prefix === '') {
            return null;
        }

        $prefix = preg_replace('/\bLUXURY\b/', 'LUX', $prefix) ?? $prefix;
        $prefix = preg_replace('/(K1|K3|M1)(LUX|SPLIT)\b/', '$1 $2', $prefix) ?? $prefix;
        $prefix = preg_replace('/SS\b/', '', $prefix) ?? $prefix;
        $prefix = $this->cleanText($prefix);
        if ($prefix === '') {
            return null;
        }

        return $prefix.' '.$matches[2].' '.$matches[3].' '.$matches[4];
    }

    private function assetKey(?string $code): ?string
    {
        if ($code === null || ! preg_match('/^(.*?)\s+(\d{1,2}\s+\d{1,3}\s+\d{1,3})$/', $code, $matches)) {
            return null;
        }

        $family = preg_split('/\s+/', $this->cleanText($matches[1]))[0] ?? '';
        if ($family === '') {
            return null;
        }

        return $family.'|'.$matches[2];
    }

    private function cleanText(mixed $value): string
    {
        return trim(preg_replace('/\s+/', ' ', (string) $value) ?? '');
    }
}
