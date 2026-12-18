<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaduan warga (dikirim lewat layanan mandiri) + riwayat tanggapannya.
 * Pelapor disimpan sebagai snapshot (nama/NIK/kontak) — penduduk_id diisi bila
 * NIK cocok dengan warga. Pelapor anonim: identitas tidak ditampilkan admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaduan', function (Blueprint $table) {
            $table->id();
            $table->string('kode_tiket', 20)->unique();
            $table->boolean('anonim')->default(false);
            $table->foreignId('penduduk_id')->nullable()->constrained('penduduk')->nullOnDelete();
            $table->string('nama_pelapor', 150)->nullable();
            $table->string('nik_pelapor', 16)->nullable();
            $table->string('kontak', 30)->nullable();
            $table->string('kategori', 50);
            $table->foreignId('wilayah_id')->nullable()->constrained('wilayah')->nullOnDelete(); // dusun
            $table->string('judul', 200);
            $table->text('isi');
            $table->string('lokasi')->nullable();
            $table->string('lampiran')->nullable(); // path disk public (pengaduan/...)
            $table->date('tanggal_lapor');
            $table->string('status', 20)->default('Baru');
            $table->timestamps();

            $table->index(['status', 'tanggal_lapor']);
            $table->index('kategori');
        });

        Schema::create('pengaduan_tanggapan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengaduan_id')->constrained('pengaduan')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('oleh', 100);
            $table->text('isi');
            $table->string('status', 20)->nullable(); // terisi bila tanggapan ini mengubah status
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaduan_tanggapan');
        Schema::dropIfExists('pengaduan');
    }
};
