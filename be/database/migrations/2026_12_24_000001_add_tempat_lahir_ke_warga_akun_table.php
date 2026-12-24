<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warga_akun', fn (Blueprint $t) => $t->string('tempat_lahir', 100)->nullable()->after('nama_pendaftar'));
    }

    public function down(): void
    {
        Schema::table('warga_akun', fn (Blueprint $t) => $t->dropColumn('tempat_lahir'));
    }
};
