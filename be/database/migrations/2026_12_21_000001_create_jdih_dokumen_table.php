<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modul JDIH (Jaringan Dokumentasi dan Informasi Hukum Desa).
 * Metadata mengikuti standar Permenkumham No. 8 Tahun 2019.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jdih_dokumen', function (Blueprint $table) {
            $table->id();
            $table->string('tipe_dokumen', 60)->default('Peraturan Perundang-undangan');
            $table->string('jenis', 80)->index();
            $table->string('nomor', 60);
            $table->unsignedSmallInteger('tahun')->index();
            $table->string('judul', 255);
            $table->string('slug', 255)->unique();

            $table->string('teu_badan', 150)->nullable();
            $table->string('tempat_penetapan', 100)->nullable();
            $table->date('tanggal_penetapan')->nullable();
            $table->date('tanggal_pengundangan')->nullable();
            $table->string('sumber', 150)->nullable();

            $table->string('bidang_hukum', 100)->nullable()->index();
            $table->string('subjek', 255)->nullable();
            $table->string('bahasa', 40)->default('Bahasa Indonesia');
            $table->text('abstrak')->nullable();
            $table->text('catatan')->nullable();

            $table->string('status_hukum', 30)->default('Berlaku')->index();
            $table->string('status_publikasi', 20)->default('Terbit')->index();

            $table->string('file_pdf', 255)->nullable();
            $table->string('file_nama_asli', 255)->nullable();
            $table->unsignedInteger('file_ukuran')->nullable();

            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jdih_dokumen');
    }
};
