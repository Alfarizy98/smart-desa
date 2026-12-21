<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Master kategori surat + relasi kategori_surat_id pada jenis_surat
 * untuk pengelompokan dropdown di halaman Cetak Surat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_surat', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 80)->unique();
            $table->string('deskripsi', 255)->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true)->index();
            $table->timestamps();
        });

        Schema::table('jenis_surat', function (Blueprint $table) {
            $table->foreignId('kategori_surat_id')->nullable()->after('kode_klasifikasi')
                ->constrained('kategori_surat')->nullOnDelete();
        });

        // Isi kategori bawaan dan tautkan jenis_surat yang sudah ada agar langsung terkelompok.
        $now = now();
        $bawaan = [
            ['nama' => 'Surat Keterangan', 'deskripsi' => 'Keterangan domisili, usaha, tidak mampu, dan lainnya', 'urutan' => 1],
            ['nama' => 'Surat Pengantar', 'deskripsi' => 'Pengantar KTP, SKCK, nikah, dan keperluan instansi', 'urutan' => 2],
            ['nama' => 'Kependudukan & Peristiwa', 'deskripsi' => 'Kelahiran, kematian, pindah datang/keluar, dan KK', 'urutan' => 3],
            ['nama' => 'Lainnya', 'deskripsi' => 'Surat rekomendasi, izin, dan dokumen lainnya', 'urutan' => 4],
        ];
        $ids = [];
        foreach ($bawaan as $row) {
            $ids[$row['nama']] = DB::table('kategori_surat')->insertGetId($row + ['aktif' => true, 'created_at' => $now, 'updated_at' => $now]);
        }

        if (Schema::hasTable('jenis_surat')) {
            foreach (DB::table('jenis_surat')->get(['id', 'nama']) as $j) {
                $n = strtolower($j->nama);
                $kat = match (true) {
                    str_contains($n, 'pengantar') => 'Surat Pengantar',
                    str_contains($n, 'lahir') || str_contains($n, 'mati') || str_contains($n, 'kematian') || str_contains($n, 'pindah') || str_contains($n, 'keluarga') => 'Kependudukan & Peristiwa',
                    str_contains($n, 'keterangan') || str_contains($n, 'sktm') || str_contains($n, 'domisili') || str_contains($n, 'usaha') => 'Surat Keterangan',
                    default => 'Lainnya',
                };
                DB::table('jenis_surat')->where('id', $j->id)->update(['kategori_surat_id' => $ids[$kat]]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('jenis_surat', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kategori_surat_id');
        });
        Schema::dropIfExists('kategori_surat');
    }
};
