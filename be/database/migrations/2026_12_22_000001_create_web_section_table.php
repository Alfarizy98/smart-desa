<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Section beranda web publik (Aplikasi Web → Section Beranda): satu baris per jenis section,
 * bisa dinyalakan/dimatikan, diurutkan, dan diatur isinya. Hero & sekilas info tetap di atas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_section', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 20)->unique();
            $table->string('judul', 120)->nullable();
            $table->string('alis', 60)->nullable();       // eyebrow kecil di atas judul
            $table->string('deskripsi', 300)->nullable();
            $table->boolean('aktif')->default(true);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->json('opsi')->nullable();
            $table->timestamps();
        });

        // Bagian lama tetap tampil dengan urutan yang sama; bagian baru mati sampai diisi admin
        $aparatur = Schema::hasTable('pengaturan_web') ? (bool) (DB::table('pengaturan_web')->value('tampil_aparatur') ?? true) : true;
        $now = now();
        $baris = [
            ['kabar', true], ['tentang', true], ['aparatur', $aparatur], ['artikel', true],
            ['galeri', false], ['peta', false], ['apbdes', false], ['umkm', false],
        ];
        foreach ($baris as $i => [$kunci, $aktif]) {
            DB::table('web_section')->insert(['kunci' => $kunci, 'aktif' => $aktif, 'urutan' => $i + 1, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('web_section');
    }
};
