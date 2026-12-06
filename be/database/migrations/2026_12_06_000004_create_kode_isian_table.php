<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kode isian KUSTOM untuk template surat (kode sistem ada di App\Support\KodeIsianRegistry).
 * tipe: penduduk = kolom data pemohon, desa = kolom identitas desa,
 *       manual   = diisi operator saat cetak (form dinamis).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kode_isian', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->unique();
            $table->string('keterangan', 100);
            $table->enum('tipe', ['penduduk', 'desa', 'manual'])->index();
            $table->string('sumber_field', 50)->nullable(); // null untuk tipe manual
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kode_isian');
    }
};
