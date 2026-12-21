<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Aktifkan seluruh 8 section beranda secara bawaan (data dummy tampil bila belum diisi). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('web_section')) {
            DB::table('web_section')->update(['aktif' => true]);
        }
    }

    public function down(): void
    {
        // Tidak memaksa mematikan section yang mungkin sudah diatur admin.
    }
};
