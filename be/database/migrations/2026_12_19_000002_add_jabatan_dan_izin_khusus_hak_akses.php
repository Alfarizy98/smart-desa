<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menghubungkan Grup Hak Akses ke master Jabatan (opsional, bisa dicustom
 * oleh Super Admin) serta menambah kolom izin_khusus (JSON) per pengguna
 * agar Super Admin dapat menyesuaikan hak akses langsung pada tiap akun.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hak_akses', function (Blueprint $table) {
            $table->foreignId('jabatan_id')->nullable()->after('nama')
                ->constrained('jabatan')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->json('izin_khusus')->nullable()->after('hak_akses_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('izin_khusus');
        });

        Schema::table('hak_akses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('jabatan_id');
        });
    }
};
