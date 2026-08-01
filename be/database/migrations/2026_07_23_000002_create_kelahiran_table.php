<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelahiran', function (Blueprint $table) {
            $table->id();
            $table->string('no_akta', 60)->nullable();

            // Bayi = penduduk baru yg dibuat oleh peristiwa (anak_id). Snapshot juga disimpan.
            $table->foreignId('anak_id')->nullable()->constrained('penduduk')->nullOnDelete();
            $table->char('nik_anak', 16)->nullable();
            $table->string('nama_anak', 150);
            $table->char('jenis_kelamin', 1);
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir');
            $table->time('jam_lahir')->nullable();
            $table->unsignedSmallInteger('anak_ke')->nullable();
            $table->decimal('berat_kg', 4, 1)->nullable();
            $table->unsignedSmallInteger('panjang_cm')->nullable();
            $table->string('penolong', 30)->nullable();

            // Orang tua: snapshot + relasi (warga terdaftar)
            $table->char('nik_ayah', 16)->nullable();
            $table->string('nama_ayah', 150)->nullable();
            $table->foreignId('ayah_id')->nullable()->constrained('penduduk')->nullOnDelete();
            $table->char('nik_ibu', 16)->nullable();
            $table->string('nama_ibu', 150)->nullable();
            $table->foreignId('ibu_id')->nullable()->constrained('penduduk')->nullOnDelete();

            $table->string('dusun', 50)->nullable();
            $table->string('status', 20)->default('Tercatat'); // Tercatat | Proses
            $table->timestamps();

            $table->index(['jenis_kelamin', 'status']);
            $table->index('tanggal_lahir');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelahiran');
    }
};
