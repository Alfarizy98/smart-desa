<?php

namespace Tests;

use App\Models\HakAkses;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** true = jangan login otomatis (mis. test halaman masuk / tamu). */
    protected bool $tanpaLogin = false;

    /** Pengguna yang dipakai login otomatis (Super Admin). */
    protected ?User $admin = null;

    protected function setUp(): void
    {
        parent::setUp();

        // Semua route aplikasi ada di balik auth + izin: test modul berjalan sebagai Super Admin.
        if (! $this->tanpaLogin && in_array(RefreshDatabase::class, class_uses_recursive($this), true)) {
            $this->admin = $this->buatPengguna(HakAkses::firstOrCreate(
                ['nama' => 'Super Admin'],
                ['status' => 'Aktif', 'inti' => true, 'izin' => HakAkses::izinPenuh()],
            ), ['username' => 'uji.admin', 'name' => 'Admin Uji']);
            $this->actingAs($this->admin);
        }
    }

    protected function buatPengguna(HakAkses $hak, array $atribut = []): User
    {
        return User::factory()->create($atribut + ['hak_akses_id' => $hak->id, 'status' => 'Aktif']);
    }

    /** Peran non-inti dengan matriks izin tertentu, mis. ['penduduk' => ['lihat']]. */
    protected function buatPeran(string $nama, array $izin, string $status = 'Aktif'): HakAkses
    {
        return HakAkses::create([
            'nama' => $nama, 'status' => $status, 'inti' => false,
            'izin' => HakAkses::normalisasiIzin($izin),
        ]);
    }
}
