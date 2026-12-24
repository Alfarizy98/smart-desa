<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warga_akun', fn (Blueprint $t) => $t->string('no_kk', 16)->nullable()->after('nik'));

        // Warga yang datanya belum ada di Data Penduduk: kirim foto KK untuk diinput petugas
        Schema::create('pengajuan_data', function (Blueprint $t) {
            $t->id();
            $t->string('nik', 16)->index();
            $t->string('no_kk', 16);
            $t->string('nama', 150);
            $t->string('no_hp', 20);
            $t->string('foto_kk')->nullable();      // berkas privat; dihapus setelah data diinput
            $t->timestamp('selesai_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_data');
        Schema::table('warga_akun', fn (Blueprint $t) => $t->dropColumn('no_kk'));
    }
};
