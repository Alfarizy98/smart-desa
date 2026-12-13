<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Langkah 7 modul Surat:
 * - pengaturan_surat (satu baris): template header (kop) & footer surat + tingginya.
 *   Dipakai template lewat kode isian [kop_surat] / [footer_surat] (SuratMerge).
 * - syarat_surat + pivot jenis_surat_syarat: daftar persyaratan dokumen per jenis surat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_surat', function (Blueprint $table) {
            $table->id();
            $table->decimal('tinggi_header_cm', 3, 1)->default(4);
            $table->longText('template_header')->nullable();
            $table->decimal('tinggi_footer_cm', 3, 1)->default(2);
            $table->longText('template_footer')->nullable();
            $table->timestamps();
        });

        Schema::create('syarat_surat', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            $table->string('keterangan')->nullable();
            $table->boolean('wajib')->default(true);
            $table->boolean('aktif')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('jenis_surat_syarat', function (Blueprint $table) {
            $table->foreignId('jenis_surat_id')->constrained('jenis_surat')->cascadeOnDelete();
            $table->foreignId('syarat_surat_id')->constrained('syarat_surat')->cascadeOnDelete();
            $table->primary(['jenis_surat_id', 'syarat_surat_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jenis_surat_syarat');
        Schema::dropIfExists('syarat_surat');
        Schema::dropIfExists('pengaturan_surat');
    }
};
