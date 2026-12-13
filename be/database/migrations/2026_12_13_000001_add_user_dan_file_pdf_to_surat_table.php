<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Arsip Layanan (langkah 5 modul Surat):
 * - user_id  : operator yang menerbitkan (kolom "User" di daftar arsip; null selama
 *              auth belum dibangun).
 * - file_pdf : PDF hasil tanda tangan (basah/elektronik) yang diunggah ulang —
 *              bila ada, menggantikan PDF hasil generate untuk preview/unduh.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('isi_html')->constrained('users')->nullOnDelete();
            $table->string('file_pdf')->nullable()->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('surat', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('file_pdf');
        });
    }
};
