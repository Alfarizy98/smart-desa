<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Arsip surat terbit + counter nomor urut per tahun.
 * Nomor: KLASIFIKASI/NNN/DS/TAHUN (App\Support\NomorSurat); NNN urut per tahun
 * lintas jenis, diambil dalam transaction + lockForUpdate (SuratService).
 * Data pemohon, jenis & penanda tangan di-snapshot → arsip tetap utuh walau
 * data sumbernya berubah/dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_surat_id')->nullable()->constrained('jenis_surat')->nullOnDelete();
            $table->string('nama_surat', 150);                 // snapshot jenis
            $table->string('no_surat', 60)->nullable()->unique();
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->unsignedInteger('nomor_urut')->nullable();
            $table->foreignId('penduduk_id')->nullable()->constrained('penduduk')->nullOnDelete();
            $table->string('nik_pemohon', 16)->nullable();      // snapshot
            $table->string('nama_pemohon', 150);                // snapshot
            $table->date('tanggal')->index();
            $table->string('keperluan')->nullable();
            $table->string('penandatangan', 150)->nullable();   // nama
            $table->string('jabatan_penandatangan', 100)->nullable();
            $table->enum('status', ['Menunggu', 'Diproses', 'Selesai', 'Ditolak'])->default('Selesai')->index();
            $table->string('keterangan')->nullable();
            $table->json('isian_manual')->nullable();           // nilai kode manual saat cetak
            $table->longText('isi_html')->nullable();           // hasil merge + suntingan akhir
            $table->timestamps();

            $table->unique(['tahun', 'nomor_urut']);
        });

        Schema::create('surat_counter', function (Blueprint $table) {
            $table->unsignedSmallInteger('tahun')->primary();
            $table->unsignedInteger('nomor_terakhir')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_counter');
        Schema::dropIfExists('surat');
    }
};
