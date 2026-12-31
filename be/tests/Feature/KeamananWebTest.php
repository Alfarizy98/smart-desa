<?php

namespace Tests\Feature;

use App\Models\Penduduk;
use App\Models\Pengaduan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Header keamanan (CSP, HSTS), keaslian skrip CDN, proxy tepercaya, dan pemindahan foto warga ke disk privat. */
class KeamananWebTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<string> */
    private function berkasView(): array
    {
        $daftar = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)) as $f) {
            if (str_ends_with($f->getFilename(), '.blade.php') && $f->getFilename() !== 'welcome.blade.php') {
                $daftar[] = $f->getPathname();
            }
        }

        return $daftar;
    }

    public function test_semua_berkas_cdn_punya_sidik_jari_dan_tidak_ada_skrip_di_atribut(): void
    {
        foreach ($this->berkasView() as $f) {
            $isi = file_get_contents($f);
            preg_match_all('/<(?:script|link)\b[^>]*cdn\.jsdelivr\.net[^>]*>/', $isi, $m);
            foreach ($m[0] as $tag) {
                $this->assertMatchesRegularExpression('/integrity="sha384-[A-Za-z0-9+\/=]{64}" crossorigin="anonymous"/', $tag, $f);
            }
            // CSP memblokir keduanya, jadi fiturnya akan diam-diam mati
            $this->assertDoesNotMatchRegularExpression('/\son(click|change|submit|input|load|error|keyup|keydown|focus|blur)\s*=\s*["\']/i', $isi, "{$f}: pakai addEventListener / data-*");
            $this->assertDoesNotMatchRegularExpression('/^\s*<script>/m', $isi, "{$f}: <script> inline harus <script @nonce>");
        }
    }

    public function test_csp_memakai_nonce_yang_berbeda_tiap_halaman(): void
    {
        auth()->logout();
        $nonce = [];
        foreach ([1, 2] as $_) {
            $r = $this->get(route('login'))->assertOk();
            $csp = (string) $r->headers->get('Content-Security-Policy');
            $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-([A-Za-z0-9]{40})';/", $csp);
            $this->assertStringContainsString("object-src 'none'", $csp);
            preg_match("/'nonce-([^']+)'/", $csp, $m);
            $r->assertSee('<script nonce="'.$m[1].'">', false);
            $nonce[] = $m[1];
        }
        $this->assertNotSame($nonce[0], $nonce[1]);
    }

    public function test_csp_hanya_untuk_html_dan_tidak_menimpa_header_controller(): void
    {
        Route::middleware('web')->get('_uji/json', fn () => ['ok' => true]);
        Route::middleware('web')->get('_uji/khusus', fn () => response('<p>x</p>', 200, ['Content-Security-Policy' => 'sandbox']));

        $this->get('/_uji/json')->assertOk()->assertHeaderMissing('Content-Security-Policy');
        $this->get('/_uji/khusus')->assertHeader('Content-Security-Policy', 'sandbox');
    }

    public function test_hsts_hanya_dikirim_lewat_https(): void
    {
        $this->get('http://localhost'.route('login', [], false))->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost'.route('login', [], false))->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_ip_dan_https_dari_proxy_hanya_dipercaya_bila_terdaftar(): void
    {
        Route::middleware('web')->get('_uji/ip', fn () => [request()->ip(), request()->isSecure(), request()->getHost()]);
        $kepala = ['X-Forwarded-For' => '203.0.113.9', 'X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'situs-palsu.test'];

        config(['trustedproxy.proxies' => null]);
        $this->get('/_uji/ip', $kepala)->assertExactJson(['127.0.0.1', false, 'localhost']);

        config(['trustedproxy.proxies' => '10.0.0.0/8']); // penghubung bukan proxy terdaftar
        $this->get('/_uji/ip', $kepala)->assertExactJson(['127.0.0.1', false, 'localhost']);

        config(['trustedproxy.proxies' => '10.0.0.0/8, 127.0.0.1']);
        $this->get('/_uji/ip', $kepala)->assertExactJson(['203.0.113.9', true, 'localhost']);
    }

    public function test_migrasi_memindahkan_foto_lama_ke_disk_privat(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        Penduduk::create(['nama' => 'Warga Contoh', 'nik' => '3203880202880002', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '1988-02-02', 'agama' => 'Islam', 'foto' => 'foto-penduduk/a.jpg']);
        Pengaduan::create(['kode_tiket' => 'PGD-1', 'kategori' => 'Lainnya', 'judul' => 'x', 'isi' => 'x', 'tanggal_lapor' => now(), 'status' => 'Baru', 'lampiran' => 'pengaduan/b.jpg']);
        Storage::disk('public')->put('foto-penduduk/a.jpg', 'A');
        Storage::disk('public')->put('pengaduan/b.jpg', 'B');
        Storage::disk('public')->put('media/c.jpg', 'C');

        $migrasi = require database_path('migrations/2026_12_31_000001_pindahkan_foto_warga_ke_disk_privat.php');
        $migrasi->up();
        $migrasi->up(); // aman dijalankan ulang

        $this->assertSame(['A', 'B'], [Storage::disk('local')->get('foto-penduduk/a.jpg'), Storage::disk('local')->get('pengaduan/b.jpg')]);
        Storage::disk('public')->assertMissing(['foto-penduduk/a.jpg', 'pengaduan/b.jpg']);
        Storage::disk('public')->assertExists('media/c.jpg');
        Storage::disk('local')->assertMissing('media/c.jpg');
    }
}
