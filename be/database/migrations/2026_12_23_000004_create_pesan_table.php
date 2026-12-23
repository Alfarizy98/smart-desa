<?php

use App\Models\HakAkses;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pesan dua arah warga (Layanan Mandiri) ↔ petugas kantor desa. Satu percakapan = pesan pertama
 * (utas_id null) + balasan-balasannya (utas_id = id pesan pertama). dibaca_at diisi saat dibuka pihak lawan.
 * Peran yang sudah boleh menangani Pengaduan ikut mendapat izin modul Pesan Warga.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('warga_akun_id')->constrained('warga_akun')->cascadeOnDelete();
            $t->foreignId('utas_id')->nullable()->constrained('pesan')->cascadeOnDelete();
            $t->string('dari', 10);                                   // warga | petugas
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();   // petugas pengirim
            $t->string('subjek', 150);
            $t->text('isi');
            $t->timestamp('dibaca_at')->nullable();
            $t->timestamps();
            $t->index(['warga_akun_id', 'dari', 'dibaca_at']);
            $t->index(['dari', 'dibaca_at']);
        });

        HakAkses::query()->get()->each(function (HakAkses $h) {
            $izin = (array) $h->izin;
            if (! isset($izin['pesan_warga'])) {
                $h->forceFill(['izin' => HakAkses::denganIzinPesan($izin)])->save();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesan');
        HakAkses::query()->get()->each(function (HakAkses $h) {
            $izin = (array) $h->izin;
            unset($izin['pesan_warga']);
            $h->forceFill(['izin' => $izin])->save();
        });
    }
};
