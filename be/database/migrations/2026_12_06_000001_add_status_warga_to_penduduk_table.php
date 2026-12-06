<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Prasyarat modul Surat: non-warga (pemohon surat dari luar desa) disimpan di
 * tabel penduduk yang sama, dibedakan status_warga. Data lama otomatis 'warga'.
 * Non-warga cukup bernama → jenis_kelamin & agama boleh kosong.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penduduk', function (Blueprint $table) {
            $table->enum('status_warga', ['warga', 'non_warga'])->default('warga')->index()->after('nama');
            $table->char('jenis_kelamin', 1)->nullable()->change();
            $table->string('agama', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('penduduk', function (Blueprint $table) {
            $table->dropIndex(['status_warga']);
            $table->dropColumn('status_warga');
        });
    }
};
