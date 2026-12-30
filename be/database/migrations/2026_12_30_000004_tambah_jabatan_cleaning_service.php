<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Jabatan "Cleaning Service" agar petugasnya dikelola di Pemerintah Desa (bagan SOTK membacanya otomatis). */
return new class extends Migration
{
    public function up(): void
    {
        // Instalasi baru (master jabatan masih kosong) mendapatkannya dari JabatanSeeder
        if (! DB::table('jabatan')->exists() || DB::table('jabatan')->where('kode', 'CLEANING')->orWhere('nama', 'Cleaning Service')->exists()) {
            return;
        }
        DB::table('jabatan')->insert([
            'urutan' => (int) DB::table('jabatan')->max('urutan') + 1, 'nama' => 'Cleaning Service', 'kode' => 'CLEANING',
            'jabatan_atasan_id' => DB::table('jabatan')->where('kode', 'SEKDES')->value('id'),
            'tupoksi' => 'Menjaga kebersihan dan kerapian kantor desa.',
            'bagan_tingkat' => 3, 'bagan_offset' => '0%', 'bagan_layout' => 'Tidak Ada Layout', 'bagan_warna' => '#FFFFFF',
            'status' => 'Aktif', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('jabatan')->where('kode', 'CLEANING')
            ->whereNotIn('id', DB::table('pemerintah_desa')->whereNotNull('jabatan_id')->select('jabatan_id'))->delete();
    }
};
