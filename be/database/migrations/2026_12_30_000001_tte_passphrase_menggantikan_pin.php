<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PIN 6 angka TTE diganti passphrase. PIN lama tidak bisa dipakai menandatangani lagi;
 * hanya sebagai "passphrase lama" saat pejabat membuat passphrase baru.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tte_pejabat', fn (Blueprint $t) => $t->boolean('wajib_ganti')->default(false));
        DB::table('tte_pejabat')->whereNotNull('pin_hash')->update(['wajib_ganti' => true]);
    }

    public function down(): void
    {
        Schema::table('tte_pejabat', fn (Blueprint $t) => $t->dropColumn('wajib_ganti'));
    }
};
