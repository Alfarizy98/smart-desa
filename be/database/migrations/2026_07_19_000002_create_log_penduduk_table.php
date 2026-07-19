<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_penduduk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penduduk_id')->constrained('penduduk')->cascadeOnDelete();
            // lahir|mati|pindah_keluar|pindah_masuk|hilang|ubah_data
            $table->string('peristiwa', 20);
            $table->date('tanggal');
            $table->string('ref_type', 40)->nullable(); // mis. keluarga
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->string('keterangan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['penduduk_id', 'peristiwa', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_penduduk');
    }
};
