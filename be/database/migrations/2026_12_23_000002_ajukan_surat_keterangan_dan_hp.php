<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Langkah 1 "Ajukan surat" di Layanan Mandiri: keterangan tambahan (opsional) dan no. HP aktif
 * yang bisa dihubungi petugas. Disimpan di draf, lalu ikut ke permohonan saat dikirim.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permohonan_draf', function (Blueprint $t) {
            $t->string('keterangan', 500)->nullable();
            $t->string('no_hp', 20)->nullable();
        });
        Schema::table('permohonan_surat', fn (Blueprint $t) => $t->string('keterangan', 500)->nullable()->after('keperluan'));
    }

    public function down(): void
    {
        Schema::table('permohonan_draf', fn (Blueprint $t) => $t->dropColumn(['keterangan', 'no_hp']));
        Schema::table('permohonan_surat', fn (Blueprint $t) => $t->dropColumn('keterangan'));
    }
};
