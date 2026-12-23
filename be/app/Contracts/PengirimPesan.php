<?php

namespace App\Contracts;

use App\Models\WargaAkun;

/**
 * Pengirim OTP & notifikasi ke warga (WhatsApp/email). Kode pemanggil tidak tahu layanan apa
 * di baliknya; penggantian cukup di AppServiceProvider::register().
 */
interface PengirimPesan
{
    /** Kirim OTP yang sudah dibuat di akun ke tujuan pilihan warga (WargaAkun::kontak). */
    public function kirimOtp(WargaAkun $akun): void;

    public function kirimNotifikasi(string $noHp, string $pesan): void;

    /** true = kode ditampilkan ke petugas untuk diteruskan. Pengirim otomatis HARUS mengembalikan false. */
    public function lewatPetugas(): bool;
}
