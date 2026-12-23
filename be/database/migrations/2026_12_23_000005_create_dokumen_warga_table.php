<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Dokumen unggahan warga (Layanan Mandiri) + lampiran dokumen pada permohonan surat. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_warga', function (Blueprint $t) {
            $t->id();
            $t->foreignId('warga_akun_id')->constrained('warga_akun')->cascadeOnDelete();
            $t->string('nama', 100);
            $t->string('jenis', 40);
            $t->string('berkas');
            $t->string('mime', 60);
            $t->unsignedInteger('ukuran');
            $t->boolean('untuk_keluarga')->default(false);
            $t->timestamps();
            $t->index(['warga_akun_id', 'created_at']);
        });

        Schema::create('permohonan_lampiran', function (Blueprint $t) {
            $t->id();
            $t->foreignId('permohonan_surat_id')->constrained('permohonan_surat')->cascadeOnDelete();
            $t->foreignId('dokumen_warga_id')->constrained('dokumen_warga')->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['permohonan_surat_id', 'dokumen_warga_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permohonan_lampiran');
        Schema::dropIfExists('dokumen_warga');
    }
};
