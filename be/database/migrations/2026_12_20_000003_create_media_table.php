<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Aplikasi Web → Media Library: pustaka gambar bersama (sampul artikel, isi artikel/halaman, hero web). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 150);
            $table->string('alt', 200)->nullable();          // teks alternatif (aksesibilitas/SEO)
            $table->string('folder', 30)->default('Umum');   // Artikel | Kegiatan | Umum
            $table->string('path')->unique();                // path di disk public
            $table->string('nama_file', 200);                // nama asli saat diunggah
            $table->string('mime', 50);
            $table->unsignedInteger('ukuran');               // byte
            $table->unsignedInteger('lebar')->nullable();
            $table->unsignedInteger('tinggi')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['folder', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
