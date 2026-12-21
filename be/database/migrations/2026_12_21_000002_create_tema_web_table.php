<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan → Tema Web. Satu baris per tema yang pernah disentuh (aktif / berlisensi / disesuaikan).
 * Berkas tema sendiri ada di resources/themes (bawaan) atau storage/app/tema (unggahan .zip).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tema_web', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 40)->unique();
            $t->boolean('aktif')->default(false)->index();
            $t->text('lisensi')->nullable();
            $t->json('opsi')->nullable();
            $t->timestamps();
        });

        DB::table('tema_web')->insert(['slug' => 'bawaan', 'aktif' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('tema_web');
    }
};
