<?php

namespace Tests\Feature;

use App\Models\Pengaduan;
use App\Models\Penduduk;
use App\Models\WebMenu;
use App\Models\Wilayah;
use App\Services\PengaduanService;
use App\Support\NomorUnik;
use Database\Seeders\AplikasiWebSeeder;
use Database\Seeders\IdentitasDesaSeeder;
use Database\Seeders\ReferensiSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Pengaduan warga di situs publik tanpa login + cek status. */
class LayananPublikTest extends TestCase
{
    use RefreshDatabase;

    protected bool $tanpaLogin = true;

    private Penduduk $warga;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, IdentitasDesaSeeder::class, WilayahSeeder::class, AplikasiWebSeeder::class]);
        $this->warga = Penduduk::create(['nama' => 'Siti Aminah', 'nik' => '3203010101900002', 'no_kk' => '3203010101100001', 'jenis_kelamin' => 'P']);
    }

    private function aduan(array $ubah = []): array
    {
        return array_merge([
            'nama_pelapor' => 'Siti Aminah', 'kontak' => '0812 3456 789', 'kategori' => 'Infrastruktur',
            'judul' => 'Lampu jalan mati', 'isi' => 'Lampu jalan di depan balai dusun mati sejak seminggu lalu.',
        ], $ubah);
    }

    /* ------------------------------------------------------------ pengaduan */

    public function test_kirim_pengaduan_dengan_foto(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $dusun = Wilayah::where('level', 'dusun')->where('locked', false)->firstOrFail();

        $this->get(route('web.pengaduan'))->assertOk()->assertSee($dusun->nama)->assertDontSee(Penduduk::LUAR_DESA);
        $this->post(route('web.pengaduan.kirim'), $this->aduan([
            'wilayah_id' => $dusun->id, 'lampiran' => UploadedFile::fake()->image('a.jpg'),
            'status' => 'Selesai', 'kode_tiket' => 'X', // kolom internal diabaikan
        ]))->assertRedirect(route('web.pengaduan.status'));

        $p = Pengaduan::sole();
        $this->assertSame('PGD-'.now()->year.'-001', $p->kode_tiket);
        $this->assertSame('Baru', $p->status);
        $this->assertSame('08123456789', $p->kontak);
        $this->assertMatchesRegularExpression('/^[2-9A-Z]{8}$/', $p->kode_lacak);
        $this->assertArrayNotHasKey('kode_lacak', $p->toArray());
        // foto di disk privat; hanya pengirim (sesi yang cocok) dan petugas yang bisa membukanya
        Storage::disk('public')->assertMissing($p->lampiran);
        Storage::disk('local')->assertExists($p->lampiran);
        $this->get(route('web.pengaduan.status'))->assertOk()->assertSee($p->kode_tiket)->assertSee($p->kode_lacak)->assertSee(route('web.pengaduan.foto'), false);
        $this->get(route('web.pengaduan.foto'))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get(route('pengaduan.lampiran', $p))->assertRedirect(route('login'));
        $this->post(route('web.pengaduan.tutup'));
        $this->get(route('web.pengaduan.foto'))->assertNotFound();
    }

    public function test_anonim_tidak_menyimpan_identitas(): void
    {
        $this->post(route('web.pengaduan.kirim'), $this->aduan(['anonim' => '1', 'nik_pelapor' => $this->warga->nik]))->assertSessionHasNoErrors();
        $p = Pengaduan::sole();
        $this->assertTrue($p->anonim);
        $this->assertSame([null, null, null, null], [$p->nama_pelapor, $p->nik_pelapor, $p->kontak, $p->penduduk_id]);
    }

    public function test_nik_ditautkan_hanya_bila_nama_cocok(): void
    {
        $this->post(route('web.pengaduan.kirim'), $this->aduan(['nik_pelapor' => $this->warga->nik, 'nama_pelapor' => 'siti aminah']));
        $this->post(route('web.pengaduan.kirim'), $this->aduan(['nik_pelapor' => $this->warga->nik, 'nama_pelapor' => 'Orang Lain']));
        $this->assertSame([$this->warga->id, null], Pengaduan::orderBy('id')->pluck('penduduk_id')->all());
    }

    public function test_validasi_pengaduan(): void
    {
        $terkunci = Wilayah::where('locked', true)->value('id');
        $this->post(route('web.pengaduan.kirim'), ['situs_web' => 'http://spam', 'wilayah_id' => $terkunci, 'kategori' => 'X',
            'lampiran' => UploadedFile::fake()->create('a.php', 5, 'application/x-php')])
            ->assertSessionHasErrors(['situs_web', 'nama_pelapor', 'kategori', 'judul', 'isi', 'lampiran', 'wilayah_id']);
        $this->assertSame(0, Pengaduan::count());
    }

    public function test_cek_status_pengaduan_butuh_kode_lacak(): void
    {
        $this->post(route('web.pengaduan.kirim'), $this->aduan());
        $p = Pengaduan::sole();
        app(PengaduanService::class)->tanggapi($p, '<b>Segera</b> kami perbaiki.');
        $this->post(route('web.pengaduan.tutup'));
        $this->get(route('web.pengaduan.status'))->assertDontSee($p->judul);

        $this->post(route('web.pengaduan.cek'), ['kode_tiket' => $p->kode_tiket, 'kode_lacak' => 'SALAH'])->assertSessionHasErrors('kode_tiket');
        $this->post(route('web.pengaduan.cek'), ['kode_tiket' => strtolower($p->kode_tiket), 'kode_lacak' => strtolower($p->kode_lacak)])
            ->assertRedirect(route('web.pengaduan.status'));
        $this->get(route('web.pengaduan.status'))->assertSee($p->judul)->assertSee('Diproses')
            ->assertSee('&lt;b&gt;Segera&lt;/b&gt;', false)->assertDontSee('08123456789');

        $this->travel(16)->minutes(); // kedaluwarsa
        $this->get(route('web.pengaduan.status'))->assertDontSee($p->judul);
    }

    public function test_tiket_lama_tanpa_kode_lacak_tidak_bisa_dibuka(): void
    {
        Pengaduan::create(['kode_tiket' => 'PGD-2020-001', 'kategori' => 'Lainnya', 'judul' => 'Lama', 'isi' => 'x', 'tanggal_lapor' => '2020-01-01']);
        $this->post(route('web.pengaduan.cek'), ['kode_tiket' => 'PGD-2020-001', 'kode_lacak' => ''])->assertSessionHasErrors('kode_lacak');
    }

    public function test_nomor_tiket_melewati_999_dan_bentrok_dicoba_lagi(): void
    {
        $buat = fn (string $kode) => Pengaduan::create(['kode_tiket' => $kode, 'kategori' => 'Lainnya', 'judul' => 'J', 'isi' => 'x', 'tanggal_lapor' => '2026-01-01']);
        $buat('PGD-2026-999');
        $buat('PGD-2026-1000');
        $this->assertSame('PGD-2026-1001', Pengaduan::kodeBaru(2026));

        $kode = ['PGD-2026-999', 'PGD-2026-1001'];
        $this->assertSame('PGD-2026-1001', NomorUnik::simpan(function () use (&$kode, $buat) {
            return $buat(array_shift($kode));
        })->kode_tiket);
    }

    public function test_percobaan_dibatasi(): void
    {
        for ($i = 0; $i < 8; $i++) {
            $this->post(route('web.pengaduan.cek'), ['kode_tiket' => 'PGD-2026-001', 'kode_lacak' => 'SALAH'])->assertSessionHasErrors();
        }
        $this->from(route('web.pengaduan.status'))->post(route('web.pengaduan.cek'), ['kode_tiket' => 'PGD-2026-001', 'kode_lacak' => 'SALAH'])
            ->assertRedirect(route('web.pengaduan.status'))->assertSessionHas('gagal');
    }

    public function test_menu_dan_pintasan(): void
    {
        $menu = WebMenu::where('tipe_tautan', WebMenu::MANDIRI)->sole();
        $this->assertSame(['/layanan-mandiri', null], [$menu->target, $menu->induk_id]);
        $this->get('/')->assertSee('href="'.route('web.pengaduan').'"', false)->assertSee('href="'.route('web.mandiri').'"', false)->assertDontSee('Surat Online');
    }
}
