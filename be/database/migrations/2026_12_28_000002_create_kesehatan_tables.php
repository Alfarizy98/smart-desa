<?php

use App\Models\HakAkses;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modul Kesehatan: pemantauan pertumbuhan balita (stunting/gizi, Permenkes 2/2020)
 * dan pendataan ibu hamil. Posyandu = Lembaga berkategori "Posyandu".
 * Z-skor & status disimpan agar rekap/dasbor cepat; dihitung ulang tiap simpan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kesehatan_pengukuran', function (Blueprint $t) {
            $t->id();
            $t->foreignId('penduduk_id')->constrained('penduduk')->cascadeOnDelete();
            $t->foreignId('posyandu_id')->nullable()->constrained('lembaga')->nullOnDelete();
            $t->date('tanggal_ukur');
            $t->unsignedSmallInteger('umur_hari');
            $t->decimal('berat_badan', 5, 2);
            $t->decimal('tinggi_badan', 5, 1)->nullable();
            $t->string('cara_ukur', 10)->nullable();
            $t->decimal('lingkar_kepala', 4, 1)->nullable();
            $t->decimal('lila', 4, 1)->nullable();
            $t->decimal('z_bbu', 5, 2)->nullable();
            $t->decimal('z_tbu', 5, 2)->nullable();
            $t->decimal('z_bbtb', 5, 2)->nullable();
            $t->string('status_bbu', 30)->nullable();
            $t->string('status_tbu', 30)->nullable()->index();
            $t->string('status_bbtb', 30)->nullable();
            $t->boolean('vitamin_a')->default(false);
            $t->boolean('asi_eksklusif')->nullable();
            $t->string('keterangan', 255)->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['penduduk_id', 'tanggal_ukur']);
            $t->index('tanggal_ukur');
        });

        Schema::create('kesehatan_kehamilan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('penduduk_id')->constrained('penduduk')->cascadeOnDelete();
            $t->foreignId('posyandu_id')->nullable()->constrained('lembaga')->nullOnDelete();
            $t->unsignedTinyInteger('kehamilan_ke')->default(1);
            $t->date('hpht');
            $t->date('hpl');
            $t->decimal('lila', 4, 1)->nullable();
            $t->decimal('tinggi_badan', 5, 1)->nullable();
            $t->json('faktor_risiko')->nullable();
            $t->boolean('buku_kia')->default(false);
            $t->string('status', 20)->default('Hamil')->index();
            $t->date('tanggal_selesai')->nullable();
            $t->string('keterangan', 255)->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['status', 'hpl']);
        });

        HakAkses::query()->get()->each(fn (HakAkses $h) => $h->forceFill(['izin' => HakAkses::denganIzinBukuKesehatan((array) $h->izin)])->save());
    }

    public function down(): void
    {
        Schema::dropIfExists('kesehatan_kehamilan');
        Schema::dropIfExists('kesehatan_pengukuran');
        HakAkses::query()->get()->each(function (HakAkses $h) {
            $izin = (array) $h->izin;
            unset($izin['kesehatan']);
            $h->forceFill(['izin' => $izin])->save();
        });
    }
};
