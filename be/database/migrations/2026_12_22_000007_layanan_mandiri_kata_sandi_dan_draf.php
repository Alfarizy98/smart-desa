<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Layanan Mandiri versi spesifikasi warga:
 * - warga_akun: masuk dengan kata sandi (hash PIN lama tetap berlaku sebagai kata sandi), OTP ke
 *   no. HP atau email, dan status Menunggu Verifikasi untuk pendaftar yang datanya tidak cocok
 *   (belum tertaut ke penduduk, jadi NIK & tanggal lahir disimpan di akun).
 * - permohonan_draf: isian yang belum dikirim, satu per akun per jenis surat.
 * - permohonan_surat: akun pengirim (pemohonnya bisa anggota satu KK) + isian khusus jenis surat.
 * - jenis_surat: estimasi & biaya untuk katalog warga.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warga_akun', function (Blueprint $t) {
            $t->renameColumn('pin', 'sandi');
            $t->dropColumn('pin_gagal');
        });
        Schema::table('warga_akun', function (Blueprint $t) {
            $t->unsignedBigInteger('penduduk_id')->nullable()->change();
            $t->string('status', 20)->default('Menunggu Verifikasi')->change();
            $t->string('nik', 16)->nullable()->unique();
            $t->date('tanggal_lahir')->nullable();              // seperti yang diketik pendaftar
            $t->string('email', 150)->nullable()->index();
            $t->string('kanal', 5)->default('hp');              // tujuan OTP: hp | email
            $t->string('otp_tujuan', 6)->nullable();            // daftar | sandi
            $t->dateTime('terverifikasi_at')->nullable();       // OTP pendaftaran benar
            $t->dateTime('setuju_pada')->nullable();            // persetujuan data pribadi (UU PDP)
            $t->string('alasan_tolak')->nullable();
        });
        foreach (DB::table('warga_akun')->get() as $a) {
            $p = DB::table('penduduk')->where('id', $a->penduduk_id)->first(['nik', 'tanggal_lahir']);
            DB::table('warga_akun')->where('id', $a->id)->update([
                'nik' => $p?->nik,
                'tanggal_lahir' => $p?->tanggal_lahir ? substr($p->tanggal_lahir, 0, 10) : null,
                'no_hp' => preg_replace('/^62/', '0', preg_replace('/\D/', '', $a->no_hp)),
                'status' => $a->status === 'Menunggu' ? 'Menunggu Verifikasi' : $a->status,
                'terverifikasi_at' => $a->sandi ? $a->updated_at : null,
                'otp_tujuan' => $a->otp ? ($a->sandi ? 'sandi' : 'daftar') : null,
            ]);
        }

        Schema::table('permohonan_surat', function (Blueprint $t) {
            $t->foreignId('warga_akun_id')->nullable()->constrained('warga_akun')->nullOnDelete();
            $t->json('isian')->nullable();                      // kode isian manual template => nilai
        });
        foreach (DB::table('warga_akun')->get(['id', 'penduduk_id']) as $a) {
            DB::table('permohonan_surat')->where('sumber', 'Online')->where('penduduk_id', $a->penduduk_id)->update(['warga_akun_id' => $a->id]);
        }

        Schema::create('permohonan_draf', function (Blueprint $t) {
            $t->id();
            $t->foreignId('warga_akun_id')->constrained('warga_akun')->cascadeOnDelete();
            $t->foreignId('jenis_surat_id')->constrained('jenis_surat')->cascadeOnDelete();
            $t->foreignId('penduduk_id')->nullable()->constrained('penduduk')->nullOnDelete(); // pemohon
            $t->string('keperluan')->nullable();
            $t->json('isian')->nullable();
            $t->timestamps();
            $t->unique(['warga_akun_id', 'jenis_surat_id']);
        });

        Schema::table('jenis_surat', function (Blueprint $t) {
            $t->string('estimasi', 60)->nullable();
            $t->unsignedInteger('biaya')->default(0);
        });

        // Template Pengantar SKCK bawaan; template yang sudah disusun petugas tidak ditimpa
        DB::table('jenis_surat')->where('nama', 'Keterangan Pengantar SKCK')
            ->where(fn ($q) => $q->whereNull('template_html')->orWhere('template_html', ''))
            ->update(['template_html' => \Database\Seeders\JenisSuratSeeder::template('pengantar-skck')]);
    }

    public function down(): void
    {
        Schema::table('jenis_surat', fn (Blueprint $t) => $t->dropColumn(['estimasi', 'biaya']));
        Schema::dropIfExists('permohonan_draf');
        Schema::table('permohonan_surat', function (Blueprint $t) {
            $t->dropConstrainedForeignId('warga_akun_id');
            $t->dropColumn('isian');
        });

        // Versi lama mewajibkan tautan ke penduduk
        DB::table('warga_akun')->whereNull('penduduk_id')->delete();
        DB::table('warga_akun')->where('status', 'Menunggu Verifikasi')->update(['status' => 'Menunggu']);
        Schema::table('warga_akun', function (Blueprint $t) {
            $t->dropUnique(['nik']);
            $t->dropIndex(['email']);
        });
        Schema::table('warga_akun', function (Blueprint $t) {
            $t->dropColumn(['nik', 'tanggal_lahir', 'email', 'kanal', 'otp_tujuan', 'terverifikasi_at', 'setuju_pada', 'alasan_tolak']);
            $t->unsignedBigInteger('penduduk_id')->nullable(false)->change();
            $t->string('status', 10)->default('Menunggu')->change();
            $t->renameColumn('sandi', 'pin');
            $t->unsignedTinyInteger('pin_gagal')->default(0);
        });
    }
};
