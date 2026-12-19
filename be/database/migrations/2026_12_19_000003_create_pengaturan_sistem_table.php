<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan sistem aplikasi (pola satu baris, di-cache via PengaturanSistem::ambil()).
 * Mencakup brand & logo/favicon, regional/tampilan, keamanan login, dan bantuan/pemeliharaan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_sistem', function (Blueprint $table) {
            $table->id();
            $table->string('nama_aplikasi', 100)->default('Smart Desa');
            $table->string('tagline', 150)->default('Portal Web Desa Digital');
            $table->string('deskripsi_singkat', 255)->nullable();
            $table->string('teks_footer', 150)->nullable();
            $table->string('logo', 255)->nullable();
            $table->string('favicon', 255)->nullable();

            $table->string('zona_waktu', 50)->default('Asia/Makassar');
            $table->string('format_tanggal', 30)->default('d M Y');
            $table->unsignedSmallInteger('per_halaman_default')->default(25);

            $table->unsignedTinyInteger('maks_percobaan_login')->default(5);
            $table->unsignedSmallInteger('durasi_kunci_menit')->default(1);
            $table->unsignedTinyInteger('panjang_sandi_min')->default(8);

            $table->boolean('mode_pemeliharaan')->default(false);
            $table->string('pesan_pemeliharaan', 255)->nullable();
            $table->string('kontak_bantuan', 100)->nullable();
            $table->string('tautan_bantuan', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_sistem');
    }
};
