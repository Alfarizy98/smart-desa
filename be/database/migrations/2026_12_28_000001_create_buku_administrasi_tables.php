<?php

use App\Models\HakAkses;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Buku Administrasi Desa (Permendagri No. 47 Tahun 2016).
 * Sebagian besar buku DITURUNKAN dari data modul lain (penduduk, mutasi, JDIH,
 * pemerintah desa, pembangunan, lembaga). Tabel di sini hanya untuk buku yang
 * belum punya sumber data: inventaris & kekayaan desa, tanah, dan agenda surat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventaris_desa', function (Blueprint $t) {
            $t->id();
            $t->string('kode_barang', 30)->unique();
            $t->string('nama_barang', 150);
            $t->string('golongan', 60)->index();
            $t->string('merk_tipe', 100)->nullable();
            $t->unsignedInteger('jumlah')->default(1);
            $t->string('satuan', 30)->default('Unit');
            $t->unsignedSmallInteger('tahun_perolehan')->index();
            $t->string('asal', 60);
            $t->unsignedBigInteger('harga')->default(0);
            $t->string('kondisi', 20)->default('Baik');
            $t->string('lokasi', 150)->nullable();
            $t->date('tanggal_hapus')->nullable();
            $t->string('alasan_hapus', 30)->nullable();
            $t->text('keterangan')->nullable();
            $t->timestamps();
        });

        Schema::create('tanah_desa', function (Blueprint $t) {
            $t->id();
            $t->string('kategori', 20)->index();          // Tanah Kas Desa | Tanah di Desa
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

        Schema::create('agenda_surat', function (Blueprint $t) {
            $t->id();
            $t->string('jenis', 10);                        // Masuk | Keluar
            $t->unsignedSmallInteger('tahun');
            $t->unsignedInteger('nomor_agenda');
            $t->date('tanggal');                            // diterima / dikirim
            $t->string('nomor_surat', 100)->nullable();
            $t->date('tanggal_surat')->nullable();
            $t->string('pihak', 150);                       // pengirim / tujuan
            $t->string('perihal', 255);
            $t->string('disposisi', 255)->nullable();
            $t->text('keterangan')->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['jenis', 'tahun', 'nomor_agenda']);
            $t->index(['jenis', 'tanggal']);
        });

        HakAkses::query()->get()->each(fn (HakAkses $h) => $h->forceFill(['izin' => HakAkses::denganIzinBukuKesehatan((array) $h->izin)])->save());
    }

    public function down(): void
    {
        Schema::dropIfExists('agenda_surat');
        Schema::dropIfExists('tanah_desa');
        Schema::dropIfExists('inventaris_desa');
        HakAkses::query()->get()->each(function (HakAkses $h) {
            $izin = (array) $h->izin;
            unset($izin['buku_administrasi']);
            $h->forceFill(['izin' => $izin])->save();
        });
    }
};
