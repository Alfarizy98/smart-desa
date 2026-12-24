<?php

namespace Tests\Feature;

use App\Models\HakAkses;
use App\Support\PetaIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PetaIzinTest extends TestCase
{
    use RefreshDatabase;

    /** Route di luar grup auth (tamu / bawaan framework). */
    private const PUBLIK = ['login', 'login.proses', 'storage.local', 'storage.local.upload', 'up'];

    public function test_semua_route_aplikasi_terpetakan_ke_matriks(): void
    {
        $tanpaPeta = [];
        foreach (Route::getRoutes() as $route) {
            $nama = $route->getName();
            if (! $nama || in_array($nama, self::PUBLIK, true) || str_starts_with($nama, 'ignition.') || str_starts_with($nama, 'web.')) {
                continue;
            }
            $this->assertContains('izin', $route->gatherMiddleware(), "Route {$nama} tidak melewati middleware izin.");
            if (! in_array($nama, PetaIzin::UMUM, true) && ! PetaIzin::untuk($route)) {
                $tanpaPeta[] = $nama;
            }
        }
        $this->assertSame([], $tanpaPeta, 'Route belum terpetakan di PetaIzin: '.implode(', ', $tanpaPeta));
    }

    public function test_aksi_diturunkan_dari_route(): void
    {
        $aksi = fn (string $nama) => PetaIzin::untuk(Route::getRoutes()->getByName($nama));

        $this->assertSame(['penduduk', 'lihat'], $aksi('penduduk.index'));
        $this->assertSame(['penduduk', 'tambah'], $aksi('penduduk.create'));
        $this->assertSame(['penduduk', 'tambah'], $aksi('penduduk.store'));
        $this->assertSame(['penduduk', 'ubah'], $aksi('penduduk.edit'));
        $this->assertSame(['penduduk', 'ubah'], $aksi('penduduk.update'));
        $this->assertSame(['penduduk', 'hapus'], $aksi('penduduk.destroy'));
        $this->assertSame(['peristiwa', 'lihat'], $aksi('kematian.index'));
        $this->assertSame(['wilayah', 'lihat'], $aksi('identitas-desa.edit'));
        $this->assertSame(['surat_cetak', 'tambah'], $aksi('cetak-surat.form'));
        $this->assertSame(['pengguna', 'ubah'], $aksi('hak-akses.update'));
    }

    public function test_peran_terbatas_mendapat_403_dan_menu_tersembunyi(): void
    {
        $op = $this->buatPeran('Operator Desa', ['penduduk' => ['lihat', 'tambah']]);
        $this->actingAs($this->buatPengguna($op, ['username' => 'siti', 'name' => 'Siti Operator']));

        $this->get(route('beranda'))->assertOk()
            ->assertSee(route('penduduk.index'), false)
            ->assertDontSee(route('pengguna.index'), false)
            ->assertDontSee('href="'.route('wilayah.index').'" class="sidebar__link', false)
            ->assertDontSee('href="'.route('jenis-surat.index').'" class="sidebar__link', false)->assertDontSee('id="infoMenu"', false)
            ->assertSee('Siti Operator')->assertSee('Operator Desa');

        $this->get(route('penduduk.index'))->assertOk();
        $this->get(route('penduduk.create'))->assertOk();

        $this->get(route('wilayah.index'))->assertForbidden()
            ->assertSee('Hak akses Anda tidak mengizinkan lihat pada modul Identitas & Wilayah');
        $this->get(route('pengguna.index'))->assertForbidden();
        $this->post(route('hak-akses.store'), ['nama' => 'Naik Pangkat', 'status' => 'Aktif'])->assertForbidden();

        // Halaman umum tetap boleh
        $this->get(route('akun.edit'))->assertOk();
    }

    public function test_hanya_lihat_tidak_bisa_menyimpan(): void
    {
        $tamu = $this->buatPeran('Tamu', ['penduduk' => ['lihat']]);
        $this->actingAs($this->buatPengguna($tamu, ['username' => 'tamu']));

        $this->get(route('penduduk.index'))->assertOk();
        $this->get(route('penduduk.create'))->assertForbidden();
        $this->post(route('penduduk.store'), [])->assertForbidden();
    }

    public function test_cari_penduduk_hanya_untuk_modul_yang_memakainya(): void
    {
        $jdih = $this->buatPeran('Petugas JDIH', ['jdih' => ['lihat', 'tambah'], 'surat_permohonan' => ['lihat']]);
        $this->actingAs($this->buatPengguna($jdih, ['username' => 'jdih']));
        $this->getJson(route('penduduk.cari', ['q' => 'a', 'detail' => 1]))->assertForbidden();

        foreach (PetaIzin::SALAH_SATU['penduduk.cari'] as $i => $izin) {
            [$modul, $aksi] = explode('.', $izin);
            $this->assertArrayHasKey($modul, HakAkses::daftarModul());
            $peran = $this->buatPeran("Peran {$i}", [$modul => [$aksi]]);
            $this->actingAs($this->buatPengguna($peran, ['username' => "staf{$i}"]));
            $this->getJson(route('penduduk.cari', ['q' => 'a']))->assertOk();
        }
    }

    public function test_gate_modul_aksi_untuk_blade(): void
    {
        $op = $this->buatPeran('Operator Desa', ['penduduk' => ['lihat']]);
        $u = $this->buatPengguna($op, ['username' => 'siti']);

        $this->assertTrue($u->can('penduduk.lihat'));
        $this->assertFalse($u->can('penduduk.hapus'));
        $this->assertTrue($this->admin->can('pengguna.hapus'));
    }
}
