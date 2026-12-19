<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hak akses (peran + matriks izin per modul) dan kolom akun pengguna.
 * izin = {"penduduk": ["lihat","tambah"], ...}; peran `inti` (Super Admin) selalu akses penuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hak_akses', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 60)->unique();
            $table->string('deskripsi', 255)->nullable();
            $table->string('status', 10)->default('Aktif'); // Aktif | Nonaktif
            $table->boolean('inti')->default(false);
            $table->json('izin')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->unique()->after('name');
            $table->foreignId('hak_akses_id')->nullable()->after('password')->constrained('hak_akses')->restrictOnDelete();
            $table->string('status', 10)->default('Aktif')->after('hak_akses_id');
            $table->dateTime('login_terakhir')->nullable()->after('status');
        });

        // Akun lama (sebelum modul ini) mendapat username dari bagian depan email.
        foreach (DB::table('users')->whereNull('username')->get(['id', 'email']) as $u) {
            DB::table('users')->where('id', $u->id)->update(['username' => strtolower(strtok($u->email, '@')).'.'.$u->id]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('hak_akses_id');
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'status', 'login_terakhir']);
        });
        Schema::dropIfExists('hak_akses');
    }
};
