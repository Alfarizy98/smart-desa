<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Layanan warga di situs publik (/pengaduan, /layanan-mandiri):
 * - pengaduan.kode_lacak: kode rahasia pelapor untuk cek status (nomor tiket berurutan,
 *   jadi tidak cukup sebagai bukti). Kosong untuk pengaduan yang tidak dikirim lewat web.
 * - permohonan_surat.sumber: 'Operator' (dicatat petugas) | 'Online' (diajukan warga).
 * - Menu contoh bawaan yang masih mengarah ke situs luar dialihkan ke halaman baru.
 *   Hanya baris yang judul & targetnya masih persis bawaan; menu yang sudah diubah dibiarkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaduan', fn (Blueprint $t) => $t->string('kode_lacak', 12)->nullable()->after('kode_tiket'));
        Schema::table('permohonan_surat', fn (Blueprint $t) => $t->string('sumber', 10)->default('Operator')->after('no_antrean'));

        $menu = DB::table('web_menu');
        (clone $menu)->where('judul', 'Pengaduan Warga')->where('target', 'https://lapor.go.id')
            ->update(['tipe_tautan' => 'Pengaduan', 'target' => '/pengaduan', 'buka_tab_baru' => false]);
        // Submenu contoh "Permohonan Surat Online" → menu utama Layanan Mandiri di ujung navbar
        (clone $menu)->where('judul', 'Permohonan Surat Online')->where('target', 'https://layanan.sukamaju.desa.id/surat')
            ->update(['judul' => 'Layanan Mandiri', 'tipe_tautan' => 'Layanan Mandiri', 'target' => '/layanan-mandiri', 'buka_tab_baru' => false,
                'induk_id' => null, 'urutan' => (clone $menu)->whereNull('induk_id')->max('urutan') + 1]);
    }

    public function down(): void
    {
        $menu = DB::table('web_menu');
        (clone $menu)->where('tipe_tautan', 'Pengaduan')->update(['tipe_tautan' => 'Tautan Luar', 'target' => 'https://lapor.go.id', 'buka_tab_baru' => true]);
        (clone $menu)->where('tipe_tautan', 'Layanan Mandiri')
            ->update(['tipe_tautan' => 'Tautan Luar', 'target' => 'https://layanan.sukamaju.desa.id/surat', 'buka_tab_baru' => true]);

        Schema::table('permohonan_surat', fn (Blueprint $t) => $t->dropColumn('sumber'));
        Schema::table('pengaduan', fn (Blueprint $t) => $t->dropColumn('kode_lacak'));
    }
};
