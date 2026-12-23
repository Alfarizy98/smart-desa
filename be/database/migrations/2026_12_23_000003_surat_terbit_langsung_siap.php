<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Surat yang sudah terbit langsung selesai & masuk arsip (tanda tangan elektronik menyusul).
 * Permohonan lama yang tertahan di "Menunggu Tandatangan" padahal suratnya sudah terbit
 * dipindahkan ke "Siap Diambil" agar warga bisa mengunduhnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('permohonan_surat')->where('status', 'Menunggu Tandatangan')->whereNotNull('surat_id')
            ->update(['status' => 'Siap Diambil', 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Tidak dikembalikan: tidak bisa dibedakan mana yang dulu Menunggu Tandatangan.
    }
};
