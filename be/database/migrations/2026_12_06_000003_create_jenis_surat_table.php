<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Master jenis surat + template HTML (isi [kode_isian], di-merge saat cetak).
 * sumber: Sistem = bawaan (tak bisa diubah/dihapus, hanya dilihat & diduplikat)
 *         Kustom = buatan desa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_surat', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150)->unique();
            $table->string('kode_klasifikasi', 30)->index();
            $table->json('lampiran')->nullable();          // ["F-1.01", ...]
            $table->string('masa_berlaku', 20)->nullable(); // "3 Bulan" | null
            $table->enum('sumber', ['Sistem', 'Kustom'])->default('Kustom')->index();
            $table->boolean('aktif')->default(true)->index();
            $table->boolean('favorit')->default(false);
            $table->boolean('boleh_non_warga')->default(false); // pemohon non-warga diizinkan?
            $table->longText('template_html')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jenis_surat');
    }
};
