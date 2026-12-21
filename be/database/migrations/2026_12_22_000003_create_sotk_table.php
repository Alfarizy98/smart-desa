<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Info Desa → SOTK (bagan Struktur Organisasi & Tata Kerja Pemerintah Desa).
 * Satu baris = satu "slot" tetap pada bagan (kades, bpd, sekdes, kasi_left_1, …,
 * kadus_r7). Daftar slot & posisinya di bagan didefinisikan App\Models\Sotk::SLOT,
 * jadi tabel ini hanya menyimpan ISI tiap kotak (jabatan, nama, NIPD, HP, foto).
 * pemerintah_desa_id (opsional) = sumber data perangkat; fotonya dipakai bila slot
 * tidak punya foto sendiri.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sotk', function (Blueprint $table) {
            $table->id();
            $table->string('slot', 30)->unique();
            $table->string('jabatan', 100);
            $table->string('kategori', 60)->nullable();
            $table->string('nama', 150)->nullable();
            $table->string('nipd', 30)->nullable();
            $table->string('hp', 20)->nullable();
            $table->string('foto')->nullable(); // path disk public (sotk/…)
            $table->boolean('kosong')->default(false); // jabatan lowong
            $table->foreignId('pemerintah_desa_id')->nullable()->constrained('pemerintah_desa')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sotk');
    }
};
