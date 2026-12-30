<?php

use App\Models\HakAkses;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Perpustakaan Digital: koleksi buku PDF. Berkasnya tercatat di Media & Library. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perpustakaan_buku', function (Blueprint $t) {
            $t->id();
            $t->string('judul', 200);
            $t->string('slug', 220)->unique();
            $t->string('penulis', 150)->nullable();
            $t->string('penerbit', 150)->nullable();
            $t->unsignedSmallInteger('tahun')->nullable();
            $t->string('isbn', 20)->nullable();
            $t->string('kategori', 40)->index();
            $t->text('deskripsi')->nullable();
            $t->string('sampul')->nullable();
            $t->string('file_pdf');
            $t->string('file_nama_asli')->nullable();
            $t->unsignedBigInteger('file_ukuran')->nullable();
            $t->string('status', 10)->default('Terbit')->index();
            $t->unsignedInteger('dibaca')->default(0);
            $t->unsignedInteger('diunduh')->default(0);
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        HakAkses::query()->get()->each(function (HakAkses $h) {
            $h->forceFill(['izin' => HakAkses::denganIzinPerpustakaan((array) $h->izin)])->save();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perpustakaan_buku');
        HakAkses::query()->get()->each(function (HakAkses $h) {
            $izin = (array) $h->izin;
            unset($izin['perpustakaan']);
            $h->forceFill(['izin' => $izin])->save();
        });
    }
};
