<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class DailyNumberService
{
    public function next(string $type): string
    {
        [$table, $column] = match ($type) {
            'TKT' => ['tickets', 'nomor_tiket'],
            'INS' => ['inspeksi_rutin', 'nomor_inspeksi'],
            default => throw new \InvalidArgumentException('Jenis nomor tidak dikenal.'),
        };

        return DB::transaction(function () use ($type, $table, $column) {
            $date = now()->format('Ymd');
            $prefix = "{$type}-{$date}-";
            $key = ['jenis' => $type, 'tanggal' => $date];
            $created = DB::table('daily_number_sequences')->insertOrIgnore([...$key, 'last_number' => 0]);
            $sequence = DB::table('daily_number_sequences')->where($key)->lockForUpdate()->first();
            $last = (int) $sequence->last_number;

            if ($created) {
                $numbers = DB::table($table)->where($column, 'like', $prefix.'%')->pluck($column);
                foreach ($numbers as $number) {
                    $suffix = substr($number, strlen($prefix));
                    if (ctype_digit($suffix)) {
                        $last = max($last, (int) $suffix);
                    }
                }
            }

            $next = $last + 1;
            DB::table('daily_number_sequences')->where($key)->update(['last_number' => $next]);

            return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        }, 5);
    }
}
