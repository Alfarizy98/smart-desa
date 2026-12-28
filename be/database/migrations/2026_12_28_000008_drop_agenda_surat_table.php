<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Modul Agenda Surat & daftar Buku Administrasi dihapus; tinggal Buku Inventaris Desa. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('agenda_surat');
    }

    public function down(): void
    {
        Schema::create('agenda_surat', function (Blueprint $t) {
            $t->id();
            $t->string('jenis', 10);
            $t->unsignedSmallInteger('tahun');
            $t->unsignedInteger('nomor_agenda');
            $t->date('tanggal');
            $t->string('nomor_surat', 100)->nullable();
            $t->date('tanggal_surat')->nullable();
            $t->string('pihak', 150);
            $t->string('perihal', 255);
            $t->string('disposisi', 255)->nullable();
            $t->text('keterangan')->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['jenis', 'tahun', 'nomor_agenda']);
            $t->index(['jenis', 'tanggal']);
        });
    }
};
