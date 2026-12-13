<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Permohonan surat (pola layanan mandiri OpenSID). Pemohon = penduduk (warga
 * maupun non-warga) + snapshot nama/NIK. Alur status:
 *   Belum Lengkap ⇄ Sedang Diperiksa → (surat diterbitkan via Cetak Surat)
 *   Menunggu Tandatangan → Siap Diambil → Sudah Diambil;  Dibatalkan kapan saja
 *   sebelum diambil. surat_id = surat terbit yang menjawab permohonan ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permohonan_surat', function (Blueprint $table) {
            $table->id();
            $table->string('no_antrean', 20)->nullable()->unique();
            $table->foreignId('jenis_surat_id')->nullable()->constrained('jenis_surat')->nullOnDelete();
            $table->string('nama_surat', 150);                    // snapshot jenis
            $table->foreignId('penduduk_id')->nullable()->constrained('penduduk')->nullOnDelete();
            $table->string('nik_pemohon', 16)->nullable();        // snapshot
            $table->string('nama_pemohon', 150);                  // snapshot
            $table->string('no_hp', 20)->nullable();
            $table->string('keperluan');
            $table->dateTime('tanggal_kirim')->index();
            $table->enum('status', ['Belum Lengkap', 'Sedang Diperiksa', 'Menunggu Tandatangan',
                'Siap Diambil', 'Sudah Diambil', 'Dibatalkan'])->default('Sedang Diperiksa')->index();
            $table->string('catatan')->nullable();                // alasan belum lengkap / dibatalkan
            $table->foreignId('surat_id')->nullable()->constrained('surat')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permohonan_surat');
    }
};
