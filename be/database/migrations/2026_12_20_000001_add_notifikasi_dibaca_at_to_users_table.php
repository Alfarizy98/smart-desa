<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda "Tandai dibaca" notifikasi topbar: notifikasi yang masuk setelah
 * waktu ini dihitung belum dibaca (lihat App\Support\Notifikasi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('notifikasi_dibaca_at')->nullable()->after('login_terakhir');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('notifikasi_dibaca_at');
        });
    }
};
