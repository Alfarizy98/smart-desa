<?php

use App\Models\HakAkses;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keuangan Desa (Permendagri No. 20 Tahun 2018): APBDes per tahun anggaran,
 * rincian anggaran per kode rekening/bidang, dan transaksi realisasinya.
 * Realisasi per rincian = jumlah transaksi (tidak disimpan dua kali).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keuangan_apbdes', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('tahun')->unique();
            $t->string('status', 20)->default('Rancangan');
            $t->string('nomor_perdes', 100)->nullable();
            $t->date('tanggal_penetapan')->nullable();
            $t->boolean('terbit')->default(false);   // tampil di situs publik
            $t->text('keterangan')->nullable();
            $t->timestamps();
        });

        Schema::create('keuangan_anggaran', function (Blueprint $t) {
            $t->id();
            $t->foreignId('apbdes_id')->constrained('keuangan_apbdes')->cascadeOnDelete();
            $t->string('kelompok', 20);              // pendapatan | belanja | pembiayaan_terima | pembiayaan_keluar
            $t->string('rekening', 10);              // kode rekening (4.2.1) / bidang belanja (1–5)
            $t->string('kode', 30)->nullable();      // kode kegiatan bebas, mis. 2.2.01
            $t->string('uraian', 200);
            $t->string('sumber_dana', 10)->nullable();
            $t->unsignedBigInteger('anggaran')->default(0);
            $t->string('keterangan', 255)->nullable();
            $t->timestamps();
            $t->index(['apbdes_id', 'kelompok']);
        });

        Schema::create('keuangan_realisasi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('anggaran_id')->constrained('keuangan_anggaran')->cascadeOnDelete();
            $t->date('tanggal')->index();
            $t->string('uraian', 200);
            $t->string('nomor_bukti', 60)->nullable();
            $t->unsignedBigInteger('jumlah');
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        HakAkses::query()->get()->each(fn (HakAkses $h) => $h->forceFill(['izin' => HakAkses::denganIzinKeuanganBantuan((array) $h->izin)])->save());
    }

    public function down(): void
    {
        Schema::dropIfExists('keuangan_realisasi');
        Schema::dropIfExists('keuangan_anggaran');
        Schema::dropIfExists('keuangan_apbdes');
        HakAkses::query()->get()->each(function (HakAkses $h) {
            $izin = (array) $h->izin;
            unset($izin['keuangan']);
            $h->forceFill(['izin' => $izin])->save();
        });
    }
};
