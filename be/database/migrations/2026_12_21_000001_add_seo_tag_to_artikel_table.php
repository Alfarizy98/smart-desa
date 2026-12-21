<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Editor artikel profesional: SEO (judul & deskripsi meta, kata kunci utama), tag, keterangan foto sampul. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artikel', function (Blueprint $t) {
            $t->string('keterangan_gambar', 200)->nullable()->after('gambar');
            $t->json('tag')->nullable()->after('isi');
            $t->string('kata_kunci', 80)->nullable()->after('tag');
            $t->string('meta_judul', 70)->nullable()->after('kata_kunci');
            $t->string('meta_deskripsi', 170)->nullable()->after('meta_judul');
        });
    }

    public function down(): void
    {
        Schema::table('artikel', function (Blueprint $t) {
            $t->dropColumn(['keterangan_gambar', 'tag', 'kata_kunci', 'meta_judul', 'meta_deskripsi']);
        });
    }
};
