<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bentuk isian untuk kode isian manual: petugas menentukan apakah isiannya teks, teks panjang,
 * angka, tanggal, atau pilihan. Form pengajuan warga dan form cetak petugas mengikuti bentuk ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kode_isian', function (Blueprint $t) {
            $t->string('jenis_input', 20)->default('teks')->after('sumber_field');
            $t->text('pilihan')->nullable()->after('jenis_input');       // satu pilihan per baris
            $t->string('petunjuk', 150)->nullable()->after('pilihan');   // contoh isian (placeholder)
        });
    }

    public function down(): void
    {
        Schema::table('kode_isian', function (Blueprint $t) {
            $t->dropColumn(['jenis_input', 'pilihan', 'petunjuk']);
        });
    }
};
