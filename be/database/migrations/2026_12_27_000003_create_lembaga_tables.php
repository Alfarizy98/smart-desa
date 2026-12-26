<?php

use App\Models\HakAkses;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modul Lembaga Desa (pola OpenSID "Lembaga/Kelompok"): lembaga kemasyarakatan
 * (BPD, LPM, PKK, Karang Taruna, dll.) + anggotanya. Anggota = penduduk (FK penduduk_id);
 * ketua = anggota berjabatan "Ketua" (tidak disimpan dua kali).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lembaga', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 20)->unique();
            $t->string('nama', 150);
            $t->string('kategori', 80)->index();
            $t->string('no_sk', 100)->nullable();
            $t->date('tanggal_sk')->nullable();
            $t->string('alamat', 200)->nullable();
            $t->string('telepon', 20)->nullable();
            $t->text('deskripsi')->nullable();
            $t->string('logo', 255)->nullable();
            $t->string('status', 20)->default('Aktif')->index();
            $t->timestamps();
        });

        Schema::create('lembaga_anggota', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lembaga_id')->constrained('lembaga')->cascadeOnDelete();
            $t->foreignId('penduduk_id')->constrained('penduduk')->cascadeOnDelete();
            $t->string('jabatan', 60)->default('Anggota');
            $t->string('no_anggota', 30)->nullable();
            $t->string('no_sk', 100)->nullable();
            $t->date('tanggal_bergabung')->nullable();
            $t->string('keterangan', 255)->nullable();
            $t->timestamps();
            $t->unique(['lembaga_id', 'penduduk_id']);
            $t->index(['lembaga_id', 'jabatan']);
        });

        HakAkses::query()->get()->each(function (HakAkses $h) {
            $h->forceFill(['izin' => HakAkses::denganIzinLembaga((array) $h->izin)])->save();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lembaga_anggota');
        Schema::dropIfExists('lembaga');
        HakAkses::query()->get()->each(function (HakAkses $h) {
            $izin = (array) $h->izin;
            unset($izin['lembaga']);
            $h->forceFill(['izin' => $izin])->save();
        });
    }
};
