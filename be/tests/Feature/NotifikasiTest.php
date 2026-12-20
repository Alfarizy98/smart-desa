<?php

namespace Tests\Feature;

use App\Models\Pengaduan;
use App\Models\PermohonanSurat as PS;
use App\Support\Notifikasi;
use Database\Seeders\IdentitasDesaSeeder;
use Database\Seeders\PendudukSeeder;
use Database\Seeders\PengaduanSeeder;
use Database\Seeders\ReferensiSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Notifikasi topbar (diturunkan dari data) + halaman informasi footer. */
class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, IdentitasDesaSeeder::class, WilayahSeeder::class, PendudukSeeder::class, PengaduanSeeder::class]);
    }

    private function permohonan(string $status, string $nama = 'Budi Santoso'): PS
    {
        return PS::forceCreate([
            'no_antrean' => PS::antreanBerikutnya(), 'nama_surat' => 'Surat Keterangan Domisili',
            'nama_pemohon' => $nama, 'keperluan' => 'Uji', 'tanggal_kirim' => now(), 'status' => $status,
        ]);
    }

    public function test_notifikasi_dari_permohonan_tertunda_dan_pengaduan_baru(): void
    {
        $this->permohonan(PS::DIPERIKSA, 'Pemohon Diperiksa');
        $this->permohonan(PS::MENUNGGU_TTD, 'Pemohon Ttd');
        $this->permohonan(PS::SUDAH_DIAMBIL, 'Pemohon Selesai');

        $n = Notifikasi::untuk($this->admin);
        $baruPengaduan = Pengaduan::where('status', 'Baru')->count();

        $this->assertSame(2 + $baruPengaduan, $n->count());
        $this->assertSame(2 + $baruPengaduan, $n->where('baru', true)->count());
        $this->assertFalse($n->contains(fn ($x) => str_contains((string) $x['teks'], 'Pemohon Selesai')));

        $this->get(route('beranda'))->assertOk()
            ->assertSee('Pemohon Diperiksa')
            ->assertSee('<span class="topbar__badge" aria-hidden="true">'.(2 + $baruPengaduan).'</span>', false)
            ->assertSee(route('notifikasi.index'), false);
    }

    public function test_tandai_dibaca_menghapus_badge_tapi_daftar_tetap(): void
    {
        $this->permohonan(PS::DIPERIKSA, 'Pemohon Lama');

        $this->from(route('notifikasi.index'))->post(route('notifikasi.dibaca'))
            ->assertRedirect(route('notifikasi.index'));
        $this->assertNotNull($this->admin->fresh()->notifikasi_dibaca_at);

        $this->get(route('beranda'))->assertOk()->assertDontSee('topbar__badge', false);
        $this->get(route('notifikasi.index'))->assertOk()->assertSee('Pemohon Lama');

        // Yang masuk setelah ditandai dibaca kembali dihitung baru
        $this->travel(1)->minutes();
        $this->permohonan(PS::DIPERIKSA, 'Pemohon Baru');
        $baru = Notifikasi::untuk($this->admin->fresh())->where('baru', true);
        $this->assertCount(1, $baru);
    }

    public function test_hanya_modul_yang_diizinkan(): void
    {
        $this->permohonan(PS::DIPERIKSA, 'Pemohon Rahasia');
        $operator = $this->buatPengguna($this->buatPeran('Operator Pengaduan', ['pengaduan' => ['lihat']]));

        $n = Notifikasi::untuk($operator);
        $this->assertTrue($n->every(fn ($x) => $x['jenis'] === 'Pengaduan Warga'));

        $this->actingAs($operator)->get(route('notifikasi.index'))->assertOk()->assertDontSee('Pemohon Rahasia');
    }

    public function test_filter_jenis_di_halaman_notifikasi(): void
    {
        $this->permohonan(PS::DIPERIKSA, 'Pemohon Filter');

        // Dropdown topbar selalu memuat semua jenis → periksa data halaman, bukan HTML.
        $this->get(route('notifikasi.index', ['jenis' => 'Pengaduan Warga']))->assertOk()
            ->assertViewHas('rows', fn ($rows) => $rows->isNotEmpty() && $rows->every(fn ($n) => $n['jenis'] === 'Pengaduan Warga'));
        $this->get(route('notifikasi.index', ['jenis' => 'Permohonan Surat']))->assertOk()
            ->assertViewHas('rows', fn ($rows) => $rows->count() === 1 && str_contains((string) $rows[0]['teks'], 'Pemohon Filter'));
    }

    public function test_halaman_informasi_footer(): void
    {
        foreach (['info.privasi' => 'Kebijakan', 'info.ketentuan' => 'Ketentuan', 'info.bantuan' => 'Bantuan'] as $rute => $judul) {
            $this->get(route($rute))->assertOk()->assertSee($judul);
        }
        $this->get(route('beranda'))->assertSee(route('info.privasi'), false)
            ->assertSee(route('info.bantuan'), false);

        // Bantuan hanya menampilkan modul yang boleh dilihat
        $terbatas = $this->buatPengguna($this->buatPeran('Operator Pengaduan', ['pengaduan' => ['lihat']]));
        $this->actingAs($terbatas)->get(route('info.bantuan'))->assertOk()
            ->assertSee('Pengaduan Warga')->assertDontSee(route('penduduk.index'), false);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        auth()->logout();
        $this->get(route('notifikasi.index'))->assertRedirect(route('login'));
        $this->get(route('info.bantuan'))->assertRedirect(route('login'));
    }
}
