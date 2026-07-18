<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wilayah', function (Blueprint $table) {
            $table->id();
            $table->enum('level', ['dusun', 'rw', 'rt']);
            $table->string('nama', 100);
            $table->foreignId('parent_id')->nullable()->constrained('wilayah')->nullOnDelete();
            // FK ke penduduk ditambahkan di migration terpisah (penduduk dibuat setelah wilayah)
            $table->unsignedBigInteger('ketua_id')->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('locked')->default(false);
            $table->timestamps();

            $table->index(['level', 'parent_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wilayah');
    }
};
