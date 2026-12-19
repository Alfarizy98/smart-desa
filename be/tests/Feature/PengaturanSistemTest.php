<?php

namespace Tests\Feature;

use App\Models\PengaturanSistem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengaturanSistemTest extends TestCase
{
    use RefreshDatabase;

    private function inputValid(array $ubah = []): array
    {
        return array_merge([
            'nama_aplikasi' => 'Desa Sukamaju',
            'tagline' => 'Portal Layanan Warga',
            'deskripsi_singkat' => 'Portal administrasi digital Desa Sukamaju.',
            'teks_footer' => 'Desa Sukamaju — SID',
            'zona_waktu' => 'Asia/Jakarta',
            'format_tanggal' => 'd F Y',
            'per_halaman_default' => 50,
            'maks_percobaan_login' => 6,
            'durasi_kunci_menit' => 5,
            'panjang_sandi_min' => 10,
            'mode_pemeliharaan' => '1',
            'pesan_pemeliharaan' => 'Pemeliharaan rutin pukul 23.00 WIB.',
            'kontak_bantuan' => 'Operator · 08123456789',
            'tautan_bantuan' => 'https://bantuan.sukamaju.desa.id',
        ], $ubah);
    }

    public function test_halaman_pengaturan_tampil_dengan_nilai_bawaan(): void
    {
        $this->get(route('pengaturan.edit'))->assertOk()
            ->assertSee('Pengaturan <span>Sistem</span>', false)
            ->assertSee('Smart Desa')
            ->assertSee('Simpan Pengaturan');
    }

    public function test_simpan_pengaturan_memperbarui_cache_dan_tampilan_aplikasi(): void
    {
        $this->put(route('pengaturan.update'), $this->inputValid())
            ->assertRedirect(route('pengaturan.edit'))
            ->assertSessionHas('sukses');

        $p = PengaturanSistem::ambil();
        $this->assertSame('Desa Sukamaju', $p->nama_aplikasi);
        $this->assertSame('Asia/Jakarta', $p->zona_waktu);
        $this->assertSame(50, $p->per_halaman_default);
        $this->assertSame(6, $p->maks_percobaan_login);
        $this->assertTrue($p->mode_pemeliharaan);

        // Perubahan langsung tercermin di layout (brand, spanduk pemeliharaan, tautan bantuan)
        $this->get(route('pengaturan.edit'))->assertOk()
            ->assertSee('Desa <span>Sukamaju</span>', false)
            ->assertSee('Pemeliharaan rutin pukul 23.00 WIB.')
            ->assertSee('https://bantuan.sukamaju.desa.id');
    }

    public function test_unggah_dan_reset_logo_serta_favicon(): void
    {
        Storage::fake('public');

        $this->put(route('pengaturan.update'), $this->inputValid([
            'logo' => UploadedFile::fake()->image('logo.png', 128, 128),
            'favicon' => UploadedFile::fake()->image('fav.png', 64, 64),
        ]))->assertRedirect(route('pengaturan.edit'))->assertSessionHasNoErrors();

        $p = PengaturanSistem::ambil();
        $this->assertNotNull($p->logo);
        $this->assertNotNull($p->favicon);
        Storage::disk('public')->assertExists($p->logo);
        Storage::disk('public')->assertExists($p->favicon);

        $logoLama = $p->logo;
        $favLama = $p->favicon;

        // Kembalikan ke bawaan
        $this->put(route('pengaturan.update'), $this->inputValid([
            'hapus_logo' => '1',
            'hapus_favicon' => '1',
        ]))->assertRedirect(route('pengaturan.edit'))->assertSessionHasNoErrors();

        $p2 = PengaturanSistem::ambil();
        $this->assertNull($p2->logo);
        $this->assertNull($p2->favicon);
        Storage::disk('public')->assertMissing($logoLama);
        Storage::disk('public')->assertMissing($favLama);
    }

    public function test_validasi_menolak_input_tidak_valid(): void
    {
        $this->from(route('pengaturan.edit'))
            ->put(route('pengaturan.update'), $this->inputValid([
                'nama_aplikasi' => '',
                'zona_waktu' => 'Mars/Olympus',
                'per_halaman_default' => 999,
                'maks_percobaan_login' => 1,
                'tautan_bantuan' => 'bukan-url',
            ]))
            ->assertRedirect(route('pengaturan.edit'))
            ->assertSessionHasErrors([
                'nama_aplikasi', 'zona_waktu', 'per_halaman_default', 'maks_percobaan_login', 'tautan_bantuan',
            ]);
    }

    public function test_hak_akses_pengaturan_ditegakkan(): void
    {
        $tanpaIzin = $this->buatPeran('Operator Biasa', ['penduduk' => ['lihat']]);
        $this->actingAs($this->buatPengguna($tanpaIzin, ['username' => 'op1']));
        $this->get(route('pengaturan.edit'))->assertForbidden();
        $this->put(route('pengaturan.update'), $this->inputValid())->assertForbidden();

        $lihatSaja = $this->buatPeran('Auditor', ['pengaturan' => ['lihat']]);
        $this->actingAs($this->buatPengguna($lihatSaja, ['username' => 'auditor']));
        $this->get(route('pengaturan.edit'))->assertOk()->assertDontSee('Simpan Pengaturan');
        $this->put(route('pengaturan.update'), $this->inputValid())->assertForbidden();
    }
}
