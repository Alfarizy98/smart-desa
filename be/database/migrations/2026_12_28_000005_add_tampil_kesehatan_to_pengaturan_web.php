<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Saklar halaman publik /kesehatan (data agregat stunting & posyandu). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_web', function (Blueprint $table) {
            $table->boolean('tampil_kesehatan')->default(true)->after('tampil_peta');
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_web', function (Blueprint $table) {
            $table->dropColumn('tampil_kesehatan');
        });
    }
};
