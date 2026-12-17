<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Info Desa → Pemerintah Desa (perangkat/aparatur desa).
 * - jabatan_id → master jabatan (atasan & bagan diatur di sana, bukan per orang).
 * - penduduk_id → penduduk (dicari dari NIK); identitas diri = snapshot saat disimpan.
 * - Status Aktif/Nonaktif mengikuti SK pemberhentian — baris aktif tidak dihapus.
 * Kolom = atribut name pada form FE Pemerintah Desa (no_sk, tanggal_pengangkatan,
 * status di JSON FE = duplikat no_sk_pengangkatan, tanggal_sk_pengangkatan, status_pegawai).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemerintah_desa', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('urutan')->default(0);
            $table->foreignId('jabatan_id')->constrained('jabatan')->restrictOnDelete();
            $table->foreignId('penduduk_id')->nullable()->constrained('penduduk')->nullOnDelete();

            // Identitas (snapshot dari penduduk, boleh disunting)
            $table->char('nik', 16)->nullable();
            $table->string('nama', 150);
            $table->string('gelar_depan', 30)->nullable();
            $table->string('gelar_belakang', 50)->nullable();
            $table->string('nama_dengan_gelar', 200)->nullable();
            $table->string('tag_id_card', 30)->nullable();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->char('jenis_kelamin', 1); // L | P
            $table->string('pendidikan', 40)->nullable();
            $table->string('agama', 20)->nullable();
            $table->string('foto')->nullable(); // path disk public (pemerintah-desa/…)

            // Kepegawaian & SK
            $table->string('nipd', 30)->nullable();
            $table->string('nip', 30)->nullable();
            $table->string('pangkat_golongan', 30)->nullable();
            $table->string('no_sk_pengangkatan', 100)->nullable();
            $table->date('tanggal_sk_pengangkatan')->nullable();
            $table->string('no_sk_pemberhentian', 100)->nullable();
            $table->date('tanggal_sk_pemberhentian')->nullable();
            $table->string('masa_jabatan', 150)->nullable();
            $table->string('status_pegawai', 10)->default('Aktif');
            $table->timestamps();

            $table->index('nik');
            $table->index('status_pegawai');
            $table->index('jenis_kelamin');
            $table->index('urutan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemerintah_desa');
    }
};
