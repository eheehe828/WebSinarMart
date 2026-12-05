<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class NumberGenerator
{
    /**
     * Membuat nomor berurutan per hari dengan format {PREFIX}-YYYYMMDD-XXXX.
     * Dipanggil di dalam transaksi database agar aman dari duplikasi.
     */
    public static function harian(string $table, string $column, string $prefix, CarbonInterface $date): string
    {
        $tanggal = $date->format('Ymd');
        $awalan = $prefix.'-'.$tanggal.'-';

        $terakhir = DB::table($table)
            ->where($column, 'like', $awalan.'%')
            ->orderByDesc($column)
            ->lockForUpdate()
            ->value($column);

        $urutan = 1;

        if ($terakhir) {
            $urutan = (int) substr((string) $terakhir, -4) + 1;
        }

        return $awalan.str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }
}
