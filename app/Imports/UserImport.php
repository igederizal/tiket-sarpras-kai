<?php

namespace App\Imports;

use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class UserImport implements ToCollection, WithHeadingRow
{
    public const ROLES = ['admin', 'management', 'kupt', 'tka', 'dc'];

    private int $imported = 0;

    /** @var array<int, array{baris: int, alasan: string}> */
    private array $errors = [];

    public function collection(Collection $rows): void
    {
        $units = UnitKerja::query()->pluck('id', 'nama_unit')->all();
        $existingNipp = User::query()->pluck('nipp')->flip()->all();
        $existingEmail = User::query()->pluck('email')->map(fn ($email) => mb_strtolower(trim($email)))->flip()->all();
        $seenNipp = [];
        $seenEmail = [];
        $records = [];
        $now = now();

        foreach ($rows as $index => $row) {
            $baris = $index + 2;
            $nipp = trim((string) ($row['nipp'] ?? ''));
            $nama = trim((string) ($row['nama_lengkap'] ?? ''));
            $email = mb_strtolower(trim((string) ($row['email'] ?? '')));
            $role = mb_strtolower(trim((string) ($row['role'] ?? '')));
            $unitNama = trim((string) ($row['unit_kerja'] ?? ''));
            $alasan = [];

            if ($nipp === '') {
                $alasan[] = 'NIPP wajib diisi.';
            } elseif (isset($existingNipp[$nipp]) || isset($seenNipp[$nipp])) {
                $alasan[] = 'NIPP sudah terdaftar atau duplikat dalam file.';
            }

            if ($nama === '') {
                $alasan[] = 'Nama lengkap wajib diisi.';
            }

            if ($email === '') {
                $alasan[] = 'Email wajib diisi.';
            } elseif (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $alasan[] = 'Format email tidak sah.';
            } elseif (isset($existingEmail[$email]) || isset($seenEmail[$email])) {
                $alasan[] = 'Email sudah terdaftar atau duplikat dalam file.';
            }

            if (! in_array($role, self::ROLES, true)) {
                $alasan[] = 'Role tidak sah: '.$role.'.';
            }

            if ($unitNama === '' || ! isset($units[$unitNama])) {
                $alasan[] = 'Unit kerja tidak ditemukan: '.$unitNama.'.';
            }

            if ($alasan !== []) {
                $this->errors[] = ['baris' => $baris, 'alasan' => implode(' ', $alasan)];

                continue;
            }

            $seenNipp[$nipp] = true;
            $seenEmail[$email] = true;
            $records[] = [
                'nipp' => $nipp,
                'nama_lengkap' => $nama,
                'email' => $email,
                'no_hp' => trim((string) ($row['no_hp'] ?? '')) ?: null,
                'password' => Hash::make($nipp),
                'role' => $role,
                'spesialisasi_tka' => $role === 'tka' ? (trim((string) ($row['spesialisasi_tka'] ?? '')) ?: null) : null,
                'unit_kerja_id' => $units[$unitNama],
                'is_active' => true,
                'must_change_password' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($records, 100) as $chunk) {
            User::query()->insert($chunk);
            $this->imported += count($chunk);
        }
    }

    /** @return array{imported: int, errors: array<int, array{baris: int, alasan: string}>} */
    public function stats(): array
    {
        return ['imported' => $this->imported, 'errors' => $this->errors];
    }
}
