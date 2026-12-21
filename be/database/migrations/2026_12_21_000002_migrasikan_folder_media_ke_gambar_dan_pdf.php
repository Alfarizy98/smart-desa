<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sederhanakan folder Media & Library menjadi 2 folder saja: Gambar dan PDF.
 * Memindahkan seluruh data lama (Artikel, Kegiatan, Umum, Dokumen) ke folder yang sesuai.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('media')) {
            DB::table('media')
                ->where('mime', 'application/pdf')
                ->orWhere('path', 'like', '%.pdf')
                ->update(['folder' => 'PDF']);

            DB::table('media')
                ->where('folder', '!=', 'PDF')
                ->update(['folder' => 'Gambar']);
        }

        if (Schema::hasTable('web_section')) {
            $galeri = DB::table('web_section')->where('kunci', 'galeri')->first();
            if ($galeri && $galeri->opsi) {
                $opsi = json_decode($galeri->opsi, true) ?: [];
                if (! empty($opsi['folder']) && ! in_array($opsi['folder'], ['Gambar', 'PDF'], true)) {
                    $opsi['folder'] = 'Gambar';
                    DB::table('web_section')->where('id', $galeri->id)->update(['opsi' => json_encode($opsi)]);
                }
            }
        }
    }

    public function down(): void
    {
        // Tidak mengembalikan nama folder lama karena data sudah digabung ke Gambar/PDF.
    }
};
