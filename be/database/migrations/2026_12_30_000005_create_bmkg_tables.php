<?php

use App\Models\HakAkses;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Modul BMKG: pengaturan lokasi pemantauan + peringatan dini yang disiarkan ke Layanan Mandiri. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bmkg_pengaturan', function (Blueprint $t) {
            $t->id();
            $t->string('kode_wilayah', 13)->nullable();      // adm4, mis. 32.03.07.2008
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->json('perairan')->nullable();                 // kode wilayah perairan yang dipantau
            $t->unsignedSmallInteger('radius_gempa')->default(300);
            $t->timestamps();
        });

        Schema::create('peringatan_warga', function (Blueprint $t) {
            $t->id();
            $t->string('jenis', 20)->index();
            $t->string('tingkat', 10);
            $t->string('judul', 150);
            $t->text('pesan');
            $t->text('anjuran')->nullable();
            $t->dateTime('mulai_pada');
            $t->dateTime('berakhir_pada')->index();
            $t->string('kunci_sumber', 120)->nullable()->index();   // id kejadian BMKG; null = dibuat manual
            $t->json('data_sumber')->nullable();                    // titik/poligon untuk peta warga
            $t->boolean('aktif')->default(true);
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        HakAkses::query()->get()->each(function (HakAkses $h) {
            $h->forceFill(['izin' => HakAkses::denganIzinBmkg((array) $h->izin)])->save();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peringatan_warga');
        Schema::dropIfExists('bmkg_pengaturan');
        HakAkses::query()->get()->each(function (HakAkses $h) {
            $izin = (array) $h->izin;
            unset($izin['bmkg']);
            $h->forceFill(['izin' => $izin])->save();
        });
    }
};
