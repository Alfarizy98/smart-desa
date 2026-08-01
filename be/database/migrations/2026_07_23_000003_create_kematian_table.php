<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kematian', function (Blueprint $table) {
            $table->id();
            // NULL utk kematian historis yg penduduknya tak ter-record. Snapshot dipertahankan.
            $table->foreignId('penduduk_id')->nullable()->constrained('penduduk')->nullOnDelete();
            $table->string('no_surat', 60)->nullable();
            $table->char('nik', 16);
            $table->string('nama', 150);
            $table->char('jenis_kelamin', 1);
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->date('tanggal_mati');
            $table->string('sebab', 30)->nullable();
            $table->string('tempat_mati', 30)->nullable();
            $table->text('penyebab_detail')->nullable();
            $table->string('dusun', 50)->nullable();
            $table->string('pelapor', 150)->nullable();
            $table->string('status', 20)->default('Tercatat'); // Tercatat | Proses
            $table->timestamps();

            $table->index(['jenis_kelamin', 'status']);
            $table->index('tanggal_mati');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kematian');
    }
};
