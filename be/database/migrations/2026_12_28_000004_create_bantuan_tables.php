<?php

use App\Models\HakAkses;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Program Bantuan Sosial (pola OpenSID "Program Bantuan"): program (PKH, BPNT, BLT-DD, …)
 * dan penerimanya. Sasaran Penduduk = per orang; sasaran Keluarga = per KK
 * (penduduk_id = anggota KK yang mewakili/mengambil bantuan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bantuan_program', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 150);
            $t->string('sasaran', 20);               // Penduduk | Keluarga
            $t->string('asal_dana', 40);
            $t->string('bentuk', 30);
            $t->unsignedBigInteger('nilai')->nullable();   // nilai per penerima per penyaluran (Rp)
            $t->date('tanggal_mulai');
            $t->date('tanggal_selesai')->nullable();
            $t->string('status', 20)->default('Aktif')->index();
            $t->text('deskripsi')->nullable();
            $t->timestamps();
        });

        Schema::create('bantuan_penerima', function (Blueprint $t) {
            $t->id();
            $t->foreignId('program_id')->constrained('bantuan_program')->cascadeOnDelete();
            $t->foreignId('penduduk_id')->constrained('penduduk')->cascadeOnDelete();
            $t->foreignId('keluarga_id')->nullable()->constrained('keluarga')->cascadeOnDelete();
            $t->string('nomor_kartu', 50)->nullable();
            $t->date('tanggal_terdaftar')->nullable();
            $t->string('keterangan', 255)->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['program_id', 'penduduk_id']);
            $t->unique(['program_id', 'keluarga_id']);
        });

        HakAkses::query()->get()->each(fn (HakAkses $h) => $h->forceFill(['izin' => HakAkses::denganIzinKeuanganBantuan((array) $h->izin)])->save());
    }

    public function down(): void
    {
        Schema::dropIfExists('bantuan_penerima');
        Schema::dropIfExists('bantuan_program');
        HakAkses::query()->get()->each(function (HakAkses $h) {
            $izin = (array) $h->izin;
            unset($izin['bantuan']);
            $h->forceFill(['izin' => $izin])->save();
        });
    }
};
