<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Identitas desa — SATU baris (pola settings). Sumber kode isian surat bertipe
 * "desa" (nama_desa, kode_desa, nama_kecamatan, logo, dst.) dan kop surat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identitas_desa', function (Blueprint $table) {
            $table->id();

            // Wilayah
            $table->string('nama_desa', 100);
            $table->string('kode_desa', 20);
            $table->string('jenis', 20)->default('Desa'); // Desa | Kelurahan (sebutan desa)
            $table->string('nama_kecamatan', 100)->nullable();
            $table->string('kode_kecamatan', 20)->nullable();
            $table->string('nama_kabupaten', 100)->nullable();
            $table->string('kode_kabupaten', 20)->nullable();
            $table->string('nama_provinsi', 100)->nullable();
            $table->string('kode_provinsi', 10)->nullable();
            $table->string('kode_pos', 10)->nullable();

            // Kontak
            $table->string('alamat_kantor')->nullable();
            $table->string('telepon', 30)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('website', 150)->nullable();

            // Pejabat
            $table->string('nama_kepala_desa', 150)->nullable();
            $table->string('nip_kepala_desa', 30)->nullable();
            $table->string('nama_sekretaris', 150)->nullable();
            $table->string('nip_sekretaris', 30)->nullable();

            // Peta & logo
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('luas_wilayah', 10, 2)->nullable(); // km²
            $table->string('logo')->nullable();                // path disk public

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('identitas_desa');
    }
};
