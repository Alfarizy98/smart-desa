<?php

namespace App\Support;

use App\Contracts\PengirimPesan;
use App\Models\WargaAkun;
use Illuminate\Support\Facades\Log;

/**
 * Pengirim tiruan: tidak menghubungi layanan luar. OTP tampil di dasbor admin & Akun Warga,
 * lalu petugas meneruskannya; notifikasi hanya dicatat di log (tanpa isi & nomor lengkap).
 */
class PesanLewatPetugas implements PengirimPesan
{
    public function kirimOtp(WargaAkun $akun): void
    {
        // Tidak ada yang dikirim: kode sudah tersimpan terenkripsi di akun
    }

    public function kirimNotifikasi(string $noHp, string $pesan): void
    {
        Log::info('Notifikasi WhatsApp (tiruan, tidak dikirim) ke '.WargaAkun::samarkanHp($noHp));
    }

    public function lewatPetugas(): bool
    {
        return true;
    }
}
