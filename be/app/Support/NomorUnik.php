<?php

namespace App\Support;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Simpan baris bernomor urut (kode tiket, no. antrean). Dua kiriman bersamaan bisa
 * menghitung nomor yang sama; yang kalah ditolak unique index lalu dicoba lagi.
 */
class NomorUnik
{
    private const PERCOBAAN = 5;

    /** @param callable $simpan menghitung nomor DAN menyimpan (dijalankan ulang utuh) */
    public static function simpan(callable $simpan): mixed
    {
        for ($i = 1; ; $i++) {
            try {
                return DB::transaction($simpan);
            } catch (UniqueConstraintViolationException $e) {
                if ($i >= self::PERCOBAAN) {
                    throw $e;
                }
            }
        }
    }
}
