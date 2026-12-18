<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indeks Desa (ID) — pengganti IDM (Permendesa PDTT No. 9 Tahun 2024).
 * Satu baris per tahun pengukuran: skor total + 6 dimensi (skala 0–100) dan
 * status yang DITETAPKAN Kemendesa (tidak diturunkan dari skor di aplikasi).
 * Sinkron API Kemendesa menyusul; kolom `sumber` membedakan isian manual vs API.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indeks_desa', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->unique();
            $table->decimal('skor', 5, 2);
            $table->string('status', 20);
            $table->decimal('skor_layanan_dasar', 5, 2)->nullable();
            $table->decimal('skor_sosial', 5, 2)->nullable();
            $table->decimal('skor_ekonomi', 5, 2)->nullable();
            $table->decimal('skor_lingkungan', 5, 2)->nullable();
            $table->decimal('skor_aksesibilitas', 5, 2)->nullable();
            $table->decimal('skor_tata_kelola', 5, 2)->nullable();
            $table->string('sumber', 20)->default('Manual'); // Manual | API Kemendesa
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indeks_desa');
    }
};
