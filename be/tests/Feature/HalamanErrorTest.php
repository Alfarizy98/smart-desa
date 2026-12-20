<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Halaman error memakai desain sistem (errors/halaman) dengan pesan Bahasa Indonesia. */
class HalamanErrorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.debug' => false]); // seperti produksi: 500 tidak menampilkan jejak error
        Route::get('_uji/abort/{kode}', fn (int $kode) => abort($kode));
        Route::get('_uji/pesan', fn () => abort(403, 'Hanya operator yang boleh membuka menu ini.'));
        Route::get('_uji/gagal', fn () => throw new \RuntimeException('rahasia-internal'));
    }

    public static function kasus(): array
    {
        return [
            '401' => [401, 'Perlu Masuk Terlebih Dahulu', '401_UNAUTHORIZED'],
            '403' => [403, 'Akses Ditolak', '403_FORBIDDEN'],
            '404' => [404, 'Halaman Tidak Ditemukan', '404_NOT_FOUND'],
            '405' => [405, 'Permintaan Tidak Didukung', '405_METHOD_NOT_ALLOWED'],
            '419' => [419, 'Sesi Formulir Kedaluwarsa', '419_PAGE_EXPIRED'],
            '429' => [429, 'Terlalu Banyak Permintaan', '429_TOO_MANY_REQUESTS'],
            '503' => [503, 'Sistem Sedang Dalam Pemeliharaan', '503_SERVICE_UNAVAILABLE'],
            '4xx' => [410, 'Permintaan Tidak Dapat Diproses', '410_GONE'],
            '5xx' => [502, 'Layanan Sedang Terganggu', '502_BAD_GATEWAY'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('kasus')]
    public function test_halaman_error_memakai_desain_sistem(int $kode, string $judul, string $kodeTeks): void
    {
        $this->get("/_uji/abort/{$kode}")->assertStatus($kode)
            ->assertSee('class="error-body"', false)
            ->assertSee($judul)->assertSee("<code>{$kodeTeks}</code>", false)
            ->assertSee(asset('assets/css/style.css'), false)
            ->assertDontSee('.html', false);
    }

    public function test_404_untuk_url_dan_data_yang_tidak_ada(): void
    {
        $this->get('/halaman-tidak-ada')->assertNotFound()->assertSee('Halaman Tidak Ditemukan');
        $this->get('/admin/pengaduan/999999')->assertNotFound()->assertSee('Kembali ke Beranda')
            ->assertDontSee('No query results');
    }

    public function test_403_menampilkan_pesan_khusus_dari_abort(): void
    {
        $this->get('/_uji/pesan')->assertForbidden()->assertSee('Hanya operator yang boleh membuka menu ini.');
        $this->get('/_uji/abort/403')->assertForbidden()->assertSee('Anda tidak memiliki izin');
    }

    public function test_500_tidak_membocorkan_detail_error(): void
    {
        $this->get('/_uji/gagal')->assertStatus(500)
            ->assertSee('Terjadi Kesalahan pada Server')->assertSee('Muat Ulang')
            ->assertDontSee('rahasia-internal');
    }
}
