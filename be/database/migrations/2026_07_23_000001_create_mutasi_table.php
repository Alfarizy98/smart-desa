<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi', function (Blueprint $table) {
            $table->id();
            // NULL utk Pindah Masuk yg penduduknya belum ter-record; diisi bila nik warga ada.
            $table->foreignId('penduduk_id')->nullable()->constrained('penduduk')->nullOnDelete();
            $table->char('nik', 16);          // snapshot
            $table->string('nama', 150);      // snapshot
            $table->char('jenis_kelamin', 1); // snapshot (Pindah Masuk tak punya relasi)
            $table->string('jenis_mutasi', 20); // Pindah Masuk | Pindah Keluar
            $table->date('tanggal');
            $table->string('dusun', 50)->nullable();
            $table->string('asal')->nullable();   // Pindah Masuk
            $table->string('tujuan')->nullable(); // Pindah Keluar
            $table->string('alasan', 30)->nullable();
            $table->string('no_surat', 60)->nullable();
            $table->text('keterangan')->nullable();
            $table->string('status', 20)->default('Tercatat'); // Tercatat | Proses
            $table->timestamps();

            $table->index(['jenis_mutasi', 'status']);
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi');
    }
};
