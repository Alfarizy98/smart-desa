<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keluarga', function (Blueprint $table) {
            $table->id();
            $table->char('no_kk', 16)->unique();
            $table->foreignId('wilayah_id')->nullable()->constrained('wilayah')->nullOnDelete();
            $table->string('alamat')->nullable();
            $table->string('kelas_sosial', 30)->nullable();
            $table->date('tanggal_terbit')->nullable();
            $table->string('status', 20)->default('Aktif'); // Aktif | Arsip
            $table->timestamps();

            $table->index('status');
        });

        // penduduk.keluarga_id → keluarga (dibuat setelah keluarga ada).
        // SQLite (testing) tidak mendukung ALTER ADD CONSTRAINT — lewati.
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('penduduk', function (Blueprint $table) {
                $table->foreign('keluarga_id')->references('id')->on('keluarga')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('penduduk', function (Blueprint $table) {
                $table->dropForeign(['keluarga_id']);
            });
        }
        Schema::dropIfExists('keluarga');
    }
};
