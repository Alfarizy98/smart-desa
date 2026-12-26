<?php

use App\Models\HakAkses;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modul Pembangunan (pola OpenSID "Admin Pembangunan"): kegiatan pembangunan desa
 * + dokumentasi progres berkala. `progres` = persentase dokumentasi terakhir
 * (disinkronkan PembangunanService), dipakai filter status Belum Dimulai/Berjalan/Selesai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembangunan', function (Blueprint $t) {
            $t->id();
            $t->string('judul', 150);
            $t->string('slug', 180)->unique();
            $t->string('bidang', 80)->nullable()->index();
            $t->unsignedSmallInteger('tahun_anggaran')->index();
            $t->string('sumber_dana', 60)->index();
            $t->unsignedBigInteger('anggaran')->default(0);
            $t->string('sifat_proyek', 20)->default('Baru');           // Baru | Lanjutan
            $t->string('volume', 60)->nullable();                     // mis. "350 m x 3 m"
            $t->string('pelaksana', 150)->nullable();
            $t->date('tanggal_mulai')->nullable();
            $t->date('tanggal_selesai')->nullable();                  // target selesai
            $t->foreignId('wilayah_id')->nullable()->constrained('wilayah')->nullOnDelete(); // dusun
            $t->string('lokasi', 150)->nullable();                    // rincian lokasi
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->text('manfaat')->nullable();
            $t->text('keterangan')->nullable();
            $t->string('foto', 255)->nullable();
            $t->unsignedTinyInteger('progres')->default(0)->index();
            $t->string('status_publikasi', 20)->default('Terbit')->index();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('pembangunan_dokumentasi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pembangunan_id')->constrained('pembangunan')->cascadeOnDelete();
            $t->date('tanggal');
            $t->unsignedTinyInteger('persentase');
            $t->text('keterangan')->nullable();
            $t->string('foto', 255)->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['pembangunan_id', 'tanggal']);
        });

        HakAkses::query()->get()->each(function (HakAkses $h) {
            $h->forceFill(['izin' => HakAkses::denganIzinPembangunanPeta((array) $h->izin)])->save();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembangunan_dokumentasi');
        Schema::dropIfExists('pembangunan');
        HakAkses::query()->get()->each(function (HakAkses $h) {
            $izin = (array) $h->izin;
            unset($izin['pembangunan'], $izin['peta']);
            $h->forceFill(['izin' => $izin])->save();
        });
    }
};
