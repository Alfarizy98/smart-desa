<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Master jabatan perangkat desa (dari jabatan.json). Self-ref `jabatan_atasan_id`
 * membentuk bagan organisasi. `jabatan_atasan` (nama) & `jml_pegawai` di JSON TIDAK
 * dijadikan kolom: nama atasan dari relasi, jumlah pegawai dihitung dari pemerintah_desa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jabatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->string('nama', 100)->unique();
            $table->string('kode', 20)->nullable()->unique();
            $table->foreignId('jabatan_atasan_id')->nullable()->constrained('jabatan')->nullOnDelete();
            $table->text('tupoksi')->nullable();
            $table->unsignedTinyInteger('bagan_tingkat')->nullable();
            $table->string('bagan_offset', 10)->nullable();
            $table->string('bagan_layout', 30)->default('Tidak Ada Layout');
            $table->string('bagan_warna', 7)->default('#FFFFFF');
            $table->string('status', 10)->default('Aktif')->index(); // Aktif | Nonaktif
            $table->timestamps();

            $table->index('urutan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jabatan');
    }
};
