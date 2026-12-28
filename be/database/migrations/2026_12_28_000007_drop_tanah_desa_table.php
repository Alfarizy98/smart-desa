<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Modul "Tanah di Desa" (bidang milik warga/badan hukum) dihapus; Tanah Kas Desa ada di inventaris_desa. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('tanah_desa');
    }

    public function down(): void
    {
        Schema::create('tanah_desa', function (Blueprint $t) {
            $t->id();
            $t->string('kategori', 20)->index();
            $t->string('pemilik', 150);
            $t->string('status_hak', 60);
            $t->string('nomor_sertifikat', 100)->nullable();
            $t->decimal('luas', 12, 2);
            $t->string('kelas', 20)->nullable();
            $t->string('asal_perolehan', 60)->nullable();
            $t->date('tanggal_perolehan')->nullable();
            $t->string('penggunaan', 60);
            $t->boolean('patok_batas')->default(false);
            $t->boolean('papan_nama')->default(false);
            $t->string('lokasi', 200)->nullable();
            $t->string('mutasi', 200)->nullable();
            $t->text('keterangan')->nullable();
            $t->timestamps();
        });
    }
};
