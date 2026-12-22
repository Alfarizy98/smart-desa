<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Akun warga untuk Layanan Mandiri (/layanan-mandiri). Sengaja terpisah dari `users`
 * supaya akun warga tidak pernah bisa menyentuh panel admin.
 * status: Menunggu (minta kode OTP) → Aktif (OTP benar + PIN dibuat); Ditolak | Diblokir oleh admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warga_akun', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penduduk_id')->unique()->constrained('penduduk')->cascadeOnDelete();
            $table->string('nama_pendaftar', 150);           // seperti yang diketik, untuk dibandingkan petugas
            $table->string('no_hp', 20);
            $table->string('status', 10)->default('Menunggu')->index();
            $table->string('pin')->nullable();               // hash
            $table->text('otp')->nullable();                 // terenkripsi (petugas perlu membacanya)
            $table->dateTime('otp_kedaluwarsa')->nullable();
            $table->unsignedTinyInteger('otp_gagal')->default(0);
            $table->unsignedTinyInteger('pin_gagal')->default(0);
            $table->dateTime('diminta_at');
            $table->dateTime('login_terakhir')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warga_akun');
    }
};
