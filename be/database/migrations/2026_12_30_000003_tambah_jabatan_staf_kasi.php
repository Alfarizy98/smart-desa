<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Jabatan "Staf Kasi …" agar staf tiap Kasi bisa dikelola di Info Desa → Pemerintah Desa
 * (bagan SOTK membacanya otomatis). Hanya untuk DB yang sudah punya Kasi; instalasi baru
 * mendapatkannya dari JabatanSeeder.
 */
return new class extends Migration
{
    private const STAF = [
        'KASI-PEM' => ['STF-PEM', 'Staf Kasi Pemerintahan'],
        'KASI-KESRA' => ['STF-KESRA', 'Staf Kasi Kesejahteraan'],
        'KASI-YAN' => ['STF-YAN', 'Staf Kasi Pelayanan'],
    ];

    public function up(): void
    {
        foreach (self::STAF as $kodeKasi => [$kode, $nama]) {
            $kasi = DB::table('jabatan')->where('kode', $kodeKasi)->value('id');
            if (! $kasi || DB::table('jabatan')->where('nama', $nama)->orWhere('kode', $kode)->exists()) {
                continue;
            }
            DB::table('jabatan')->insert([
                'urutan' => (int) DB::table('jabatan')->max('urutan') + 1,
                'nama' => $nama, 'kode' => $kode, 'jabatan_atasan_id' => $kasi,
                'tupoksi' => 'Membantu '.str_replace('Staf ', '', $nama).' dalam pelaksanaan tugas seksinya.',
                'bagan_tingkat' => 3, 'bagan_offset' => '0%', 'bagan_layout' => 'Tidak Ada Layout',
                'bagan_warna' => '#FFFFFF', 'status' => 'Aktif', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('jabatan')->whereIn('kode', array_column(self::STAF, 0))
            ->whereNotIn('id', DB::table('pemerintah_desa')->whereNotNull('jabatan_id')->select('jabatan_id'))
            ->delete();
    }
};
