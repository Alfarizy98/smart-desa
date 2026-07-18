<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referensi', function (Blueprint $table) {
            $table->id();
            $table->string('kategori', 40)->index();
            $table->string('kode', 20)->nullable();
            $table->string('nama', 100);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->unique(['kategori', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referensi');
    }
};
