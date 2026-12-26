<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Produk UMKM punya halaman sendiri (/umkm) lewat menu navbar (dibuat admin, tautan "UMKM"); section-nya di beranda dimatikan. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('web_section')->where('kunci', 'umkm')->update(['aktif' => false]);
    }

    public function down(): void
    {
        DB::table('web_section')->where('kunci', 'umkm')->update(['aktif' => true]);
    }
};
