<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penduduk', function (Blueprint $table) {
            $table->id();

            // Identitas & dokumen kependudukan
            $table->char('nik', 16)->nullable()->unique(); // bayi boleh belum ber-NIK
            $table->string('tag_id_card', 30)->nullable();
            $table->string('ktp_el', 20)->default('BELUM REKAM');
            // keluarga: no_kk snapshot; keluarga_id di-constrain saat modul KK dibuat
            $table->char('no_kk', 16)->nullable()->index();
            $table->unsignedBigInteger('keluarga_id')->nullable()->index();
            $table->string('nama', 150);
            $table->char('jenis_kelamin', 1); // L | P
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();

            // Rincian kelahiran (paritas OpenSID)
            $table->time('waktu_lahir')->nullable();
            $table->string('jenis_kelahiran', 20)->default('Tunggal');
            $table->unsignedSmallInteger('anak_ke')->nullable();
            $table->string('tempat_dilahirkan', 30)->nullable();
            $table->string('penolong_kelahiran', 30)->nullable();
            $table->decimal('berat_lahir', 4, 1)->nullable();  // kg
            $table->unsignedSmallInteger('panjang_lahir')->nullable(); // cm
            $table->string('akta_lahir', 60)->nullable();

            $table->string('golongan_darah', 10)->nullable();
            $table->string('agama', 20);
            $table->string('suku', 40)->nullable();

            // Perkawinan
            $table->string('status_kawin', 20)->default('Belum Kawin');
            $table->string('akta_kawin', 60)->nullable();
            $table->date('tanggal_kawin')->nullable();
            $table->string('akta_cerai', 60)->nullable();
            $table->date('tanggal_cerai')->nullable();

            $table->string('shdk', 30)->default('Anak');

            // Kewarganegaraan & dokumen imigrasi
            $table->string('kewarganegaraan', 25)->default('WNI');
            $table->string('negara_asal', 60)->nullable();
            $table->string('no_paspor', 30)->nullable();
            $table->date('tanggal_akhir_paspor')->nullable();
            $table->string('no_kitas', 30)->nullable();
            $table->date('tanggal_akhir_kitas')->nullable();

            // Pendidikan & pekerjaan
            $table->string('pendidikan_kk', 40)->nullable();
            $table->string('pendidikan_ditempuh', 40)->nullable();
            $table->string('pekerjaan', 60)->nullable()->index();

            // Orang tua: snapshot (bisa non-warga) + relasi bila warga
            $table->char('nik_ayah', 16)->nullable();
            $table->string('nama_ayah', 150)->nullable();
            $table->char('nik_ibu', 16)->nullable();
            $table->string('nama_ibu', 150)->nullable();
            $table->foreignId('ayah_id')->nullable()->constrained('penduduk')->nullOnDelete();
            $table->foreignId('ibu_id')->nullable()->constrained('penduduk')->nullOnDelete();

            // Alamat (wilayah menunjuk simpul level RT)
            $table->foreignId('wilayah_id')->nullable()->constrained('wilayah')->nullOnDelete();
            $table->string('alamat')->nullable();
            $table->string('alamat_sebelumnya')->nullable();

            $table->string('status_penduduk', 20)->default('Tetap');
            $table->string('status_dasar', 10)->default('hidup')->index();

            // Kesehatan & sosial
            $table->string('cacat', 30)->default('Tidak Cacat');
            $table->string('sakit_menahun', 30)->default('Tidak Ada');
            $table->string('akseptor_kb', 30)->default('Bukan Peserta KB');
            $table->string('hamil', 5)->nullable(); // Ya | Tidak (hanya perempuan)
            $table->unsignedSmallInteger('jumlah_anak')->nullable();
            $table->string('jenis_asuransi', 40)->default('Tidak Ada');
            $table->string('no_asuransi', 30)->nullable();
            $table->string('bpjs_ketenagakerjaan', 30)->nullable();

            // Kontak
            $table->string('telepon', 20)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('telegram', 50)->nullable();
            $table->string('foto')->nullable();

            $table->timestamps();

            $table->index('jenis_kelamin');
            $table->index('tanggal_lahir'); // sort umur & kelompok umur
        });

        // ketua wilayah (RT/RW/dusun) merujuk penduduk — baru bisa di-constrain sekarang.
        // SQLite (testing) tidak mendukung ALTER ADD CONSTRAINT — lewati di sana.
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('wilayah', function (Blueprint $table) {
                $table->foreign('ketua_id')->references('id')->on('penduduk')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('wilayah', function (Blueprint $table) {
                $table->dropForeign(['ketua_id']);
            });
        }
        Schema::dropIfExists('penduduk');
    }
};
