<?php

use App\Models\Surat;
use Illuminate\Database\Migrations\Migration;

/** PDF surat yang sudah ada dipindah dari folder publik ke disk privat (path di database tetap). */
return new class extends Migration
{
    public function up(): void
    {
        // Saat test, migrasi berjalan sebelum Storage::fake — jangan sentuh berkas asli
        if (! app()->runningUnitTests()) {
            Surat::pindahkanPdfKeDiskPrivat();
        }
    }

    public function down(): void
    {
        // Sengaja tidak dikembalikan ke folder publik
    }
};
