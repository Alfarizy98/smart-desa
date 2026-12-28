<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tanda Tangan Elektronik surat:
 * - tte_pejabat: PIN khusus TTE per pejabat (hash) + NIK terdaftar BSrE (opsional).
 * - tte_dokumen: catatan setiap penandatanganan (TTE Web / TTE BSrE) — sumber halaman verifikasi publik.
 * - pengaturan_surat.tte_aktif: aktif/nonaktif TTE Web Desa (Pengaturan Umum Surat).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tte_pejabat', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pemerintah_desa_id')->unique()->constrained('pemerintah_desa')->cascadeOnDelete();
            $t->string('pin_hash')->nullable();
            $t->unsignedTinyInteger('pin_gagal')->default(0);
            $t->timestamp('terkunci_sampai')->nullable();
            $t->timestamp('pin_diubah_pada')->nullable();
            $t->string('bsre_nik', 16)->nullable();          // NIK yang terdaftar sertifikat BSrE
            $t->boolean('bsre_aktif')->default(false);
            $t->timestamps();
        });

        Schema::create('tte_dokumen', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 20)->unique();                 // TTE-XXXX-XXXX (isi QR)
            $t->string('jenis', 10);                          // web | bsre
            $t->foreignId('surat_id')->nullable()->constrained('surat')->nullOnDelete();
            $t->foreignId('pemerintah_desa_id')->nullable()->constrained('pemerintah_desa')->nullOnDelete();
            // snapshot (tetap bisa diverifikasi walau data sumber berubah)
            $t->string('no_surat', 100)->nullable();
            $t->string('nama_surat', 150);
            $t->string('nama_pemohon', 150)->nullable();
            $t->date('tanggal_surat')->nullable();
            $t->string('penandatangan', 150);
            $t->string('jabatan', 150)->nullable();
            $t->string('nip', 30)->nullable();
            $t->string('hash_dokumen', 64);                   // SHA-256 berkas PDF bertanda tangan
            $t->text('tanda_tangan')->nullable();             // tanda tangan digital server (TTE web)
            $t->string('sidik_kunci', 64)->nullable();        // SHA-256 kunci publik yang dipakai
            $t->string('bsre_id', 100)->nullable();           // id dokumen dari BSrE
            $t->string('file_pdf')->nullable();               // PDF bertanda tangan (disk public, nama acak)
            $t->timestamp('ditandatangani_pada');
            $t->string('status', 10)->default('Sah');         // Sah | Dicabut
            $t->timestamp('dicabut_pada')->nullable();
            $t->string('alasan_cabut', 255)->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['surat_id', 'status']);
        });

        Schema::table('pengaturan_surat', function (Blueprint $t) {
            $t->boolean('tte_aktif')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tte_dokumen');
        Schema::dropIfExists('tte_pejabat');
        Schema::table('pengaturan_surat', fn (Blueprint $t) => $t->dropColumn('tte_aktif'));
    }
};
