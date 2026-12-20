<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modul Aplikasi Web (situs publik desa):
 *  - artikel_kategori + artikel  (berita/pengumuman; isi HTML dibersihkan App\Support\HtmlBersih)
 *  - halaman_statis              (profil, sejarah, visi-misi, …  → /halaman/{slug})
 *  - web_menu                    (navbar publik, 2 tingkat: induk_id)
 *  - pengaturan_web              (satu baris: hero, sekilas info, sambutan, media sosial)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artikel_kategori', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 80);
            $table->string('slug', 100)->unique();
            $table->char('warna', 7)->default('#198754');
            $table->string('deskripsi')->nullable();
            $table->string('status', 10)->default('Aktif'); // Aktif | Nonaktif
            $table->timestamps();
        });

        Schema::create('artikel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_id')->constrained('artikel_kategori')->restrictOnDelete();
            $table->string('judul', 200);
            $table->string('slug', 220)->unique();
            $table->string('gambar')->nullable();          // path disk public (artikel/…)
            $table->string('ringkasan', 300)->nullable();
            $table->longText('isi');                       // HTML bersih
            $table->string('status', 10)->default('Draf'); // Draf | Terbit
            $table->boolean('utama')->default(false);
            $table->string('penulis', 100)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('tanggal_terbit')->nullable();
            $table->unsignedInteger('dilihat')->default(0);
            $table->timestamps();

            $table->index(['status', 'tanggal_terbit']);
            $table->index('penulis');
        });

        Schema::create('halaman_statis', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 150);
            $table->string('slug', 170)->unique();
            $table->string('ringkasan', 300)->nullable();
            $table->longText('isi');
            $table->string('status', 10)->default('Terbit'); // Draf | Terbit
            $table->timestamps();
        });

        Schema::create('web_menu', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 60);
            $table->string('tipe_tautan', 20); // Beranda | Halaman Statis | Kategori Artikel | Tautan Luar
            $table->string('target', 255);     // path internal (/halaman/x) atau URL luar
            $table->foreignId('induk_id')->nullable()->constrained('web_menu')->restrictOnDelete();
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('buka_tab_baru')->default(false);
            $table->string('status', 10)->default('Aktif');
            $table->timestamps();

            $table->index(['induk_id', 'urutan']);
        });

        Schema::create('pengaturan_web', function (Blueprint $table) {
            $table->id();
            $table->string('judul_hero', 120)->nullable();
            $table->string('subjudul_hero', 200)->nullable();
            $table->string('gambar_hero')->nullable();
            $table->text('sekilas_info')->nullable();     // satu info per baris → teks berjalan
            $table->string('judul_sambutan', 120)->nullable();
            $table->text('sambutan')->nullable();
            $table->unsignedTinyInteger('artikel_per_halaman')->default(9);
            $table->boolean('tampil_aparatur')->default(true);
            $table->boolean('tampil_statistik')->default(true);
            $table->boolean('tampil_peta')->default(true);
            $table->string('facebook')->nullable();
            $table->string('instagram')->nullable();
            $table->string('youtube')->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_web');
        Schema::dropIfExists('web_menu');
        Schema::dropIfExists('halaman_statis');
        Schema::dropIfExists('artikel');
        Schema::dropIfExists('artikel_kategori');
    }
};
