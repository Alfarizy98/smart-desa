<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah dukungan tipe tautan pada halaman_statis (selaras Menu Navbar):
 *   Konten (default) | Kategori Artikel | JDIH | SOTK | Tautan Luar | Beranda.
 * Saat tipe != Konten, /halaman/{slug} diarahkan ke target dan kolom isi opsional.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('halaman_statis', function (Blueprint $table) {
            $table->string('tipe_tautan', 40)->default('Konten')->after('slug');
            $table->string('target', 255)->nullable()->after('tipe_tautan');
            $table->boolean('buka_tab_baru')->default(false)->after('target');
            $table->longText('isi')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('halaman_statis', function (Blueprint $table) {
            $table->dropColumn(['tipe_tautan', 'target', 'buka_tab_baru']);
            $table->longText('isi')->nullable(false)->change();
        });
    }
};
