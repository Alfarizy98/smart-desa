<?php

namespace Database\Seeders;

use App\Models\HakAkses;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Akun dummy dari assets/data/pengguna.json. JSON tidak memuat kata sandi →
 * semua akun dummy memakai KATA_SANDI_DUMMY (khusus pengembangan lokal). Di produksi
 * sandinya diacak dan ditampilkan sekali di terminal.
 */
class PenggunaSeeder extends Seeder
{
    public const KATA_SANDI_DUMMY = 'admin123';

    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/pengguna.json')), true);
        $idPeran = HakAkses::pluck('id', 'nama');
        $polos = app()->isProduction() ? Str::password(16, symbols: false) : self::KATA_SANDI_DUMMY;
        $sandi = Hash::make($polos);
        $baru = [];

        DB::transaction(function () use ($data, $idPeran, $sandi, &$baru) {
            // Akun dev lama (sebelum modul ini) = Andi Baso → dijadikan akun andi.baso agar
            // arsip surat yang menunjuk ke akun itu tetap tertaut.
            if (! User::where('username', 'andi.baso')->exists()) {
                User::where('email', 'admin@sukamaju.desa.id')->update(['username' => 'andi.baso']);
            }

            foreach ($data as $row) {
                $user = User::firstOrNew(['username' => $row['username']]);
                $user->fill([
                    'name' => $row['nama'],
                    'email' => $row['email'],
                    'hak_akses_id' => $idPeran[$row['hak_akses']] ?? throw new \RuntimeException("Hak akses {$row['hak_akses']} tidak ada"),
                    'status' => $row['status'],
                    'login_terakhir' => $row['login_terakhir'] ?? null,
                ]);
                if (! $user->exists) {
                    $user->password = $sandi; // jangan menimpa sandi yang sudah diganti pemiliknya
                    $baru[] = $user->username;
                }
                $user->save();
            }
        });

        if (app()->isProduction() && $baru) {
            $this->command?->warn('Kata sandi akun baru ('.implode(', ', $baru).'): '.$polos);
            $this->command?->warn('Catat sekarang, lalu ganti sandi dan hapus akun yang tidak dipakai.');
        }
    }
}
