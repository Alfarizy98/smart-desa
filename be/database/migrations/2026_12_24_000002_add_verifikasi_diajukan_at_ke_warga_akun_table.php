<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warga_akun', fn (Blueprint $t) => $t->timestamp('verifikasi_diajukan_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('warga_akun', fn (Blueprint $t) => $t->dropColumn('verifikasi_diajukan_at'));
    }
};
