<?php

namespace Tests\Feature;

use App\Http\Controllers\WebMandiriSuratController;
use App\Models\JenisSurat;
use App\Models\KodeIsian;
use App\Models\Penduduk;
use App\Models\PermohonanDraf;
use App\Models\PermohonanSurat;
use App\Models\SyaratSurat;
use App\Models\WargaAkun;
use Database\Seeders\IdentitasDesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/** Pengajuan surat dari akun warga: katalog, draf, langkah isian, kirim, batal. */
class LayananMandiriSuratTest extends TestCase
{
    use RefreshDatabase;

    protected bool $tanpaLogin = true;

    private Penduduk $warga;

    private Penduduk $anak;

    private Penduduk $lain;

    private WargaAkun $akun;

    private JenisSurat $usaha;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(IdentitasDesaSeeder::class);
        $kk = '3203010101100001';
        $this->warga = Penduduk::create(['nama' => 'Siti Aminah', 'nik' => '3203015708900002', 'no_kk' => $kk, 'tanggal_lahir' => '1990-08-17']);
        $this->anak = Penduduk::create(['nama' => 'Rafi Anak', 'nik' => '3203010101150003', 'no_kk' => $kk, 'tanggal_lahir' => '2015-01-01']);
        $this->lain = Penduduk::create(['nama' => 'Budi Tetangga', 'nik' => '3203010101900009', 'no_kk' => '3203010101100002', 'tanggal_lahir' => '1990-01-01']);
        KodeIsian::create(['kode' => 'nama_usaha', 'keterangan' => 'Nama usaha', 'tipe' => KodeIsian::MANUAL]);
        $this->usaha = $this->jenis('Keterangan Usaha', ['template_html' => '<p>[nama_usaha] [keperluan]</p>', 'estimasi' => '1 hari kerja', 'biaya' => 5000]);
        $this->akun = (new WargaAkun)->forceFill(['nik' => $this->warga->nik, 'nama_pendaftar' => 'Siti Aminah', 'tanggal_lahir' => '1990-08-17',
            'no_hp' => '08123456789', 'diminta_at' => now(), 'sandi' => 'x']);
        $this->akun->selesaikanPendaftaran();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    private function jenis(string $nama, array $ubah = []): JenisSurat
    {
        return JenisSurat::create($ubah + ['nama' => $nama, 'kode_klasifikasi' => '400', 'aktif' => true, 'template_html' => '<p>[keperluan]</p>', 'boleh_non_warga' => false]);
    }

    private function masuk(): void
    {
        Auth::guard('warga')->login($this->akun->fresh());
        session(['mandiri.masuk' => ['aktif' => now()->getTimestamp(), 'sidik' => $this->akun->fresh()->sidikSandi()]]);
    }

    private function isi(JenisSurat $j, ?Penduduk $p = null, array $isian = ['nama_usaha' => 'Warung Berkah'])
    {
        $this->post(route('web.mandiri.surat.simpan', [$j->id, 1]), ['penduduk_id' => ($p ?? $this->warga)->id]);

        return $this->post(route('web.mandiri.surat.simpan', [$j->id, 2]), ['keperluan' => 'Mendaftar sekolah anak', 'isian' => $isian]);
    }

    private function kirim(JenisSurat $j, array $ubah = [])
    {
        return $this->post(route('web.mandiri.surat.kirim', $j->id), $ubah + ['pernyataan' => '1']);
    }

    public function test_katalog_publik_dan_akun_belum_aktif_tidak_bisa_mengajukan(): void
    {
        $this->usaha->syarat()->attach(SyaratSurat::create(['kode' => 'PS-01', 'nama' => 'Fotokopi KTP', 'wajib' => true, 'aktif' => true])->id);
        $mati = [$this->jenis('Surat Nonaktif', ['aktif' => false]), $this->jenis('Surat Kosong', ['template_html' => null])];
        $this->get(route('web.mandiri'))->assertOk()->assertSee('Keterangan Usaha')->assertSee('1 hari kerja')->assertSee('Fotokopi KTP')->assertDontSee('Surat Nonaktif')->assertDontSee('Surat Kosong');
        $this->get(route('web.mandiri.surat', ['q' => 'domi']))->assertOk()->assertDontSee('Keterangan Usaha');
        $this->get(route('web.mandiri.surat.detail', $this->usaha->id))->assertOk()->assertSee('Dibawa saat mengambil surat')->assertSee('Rp5.000')->assertSee('Masuk untuk Mengajukan');
        foreach ($mati as $j) {
            $this->get(route('web.mandiri.surat.detail', $j->id))->assertNotFound();
        }
        $this->get(route('web.mandiri.surat.isi', $this->usaha->id))->assertRedirect(route('web.mandiri.masuk'));

        $this->akun->forceFill(['status' => WargaAkun::MENUNGGU])->save();
        $this->masuk();
        $this->get(route('web.mandiri.surat.detail', $this->usaha->id))->assertOk()->assertSee('setelah akun aktif');
        $this->get(route('web.mandiri.surat.isi', $this->usaha->id))->assertRedirect(route('web.mandiri.beranda'));
        $this->kirim($this->usaha)->assertRedirect(route('web.mandiri.beranda'));
        $this->assertSame(0, PermohonanSurat::count() + PermohonanDraf::count());
    }

    public function test_langkah_lengkap_sampai_petugas(): void
    {
        $this->masuk();
        $this->get(route('web.mandiri.surat.isi', $this->usaha->id))->assertOk()->assertSee('Rafi Anak')->assertDontSee('Budi Tetangga');
        $this->get(route('web.mandiri.surat.isi', [$this->usaha->id, 3]))->assertRedirect(route('web.mandiri.surat.isi', [$this->usaha->id, 2])); // tak bisa melompat
        $this->isi($this->usaha, null, [])->assertSessionHasErrors('isian.nama_usaha');
        $this->isi($this->usaha, $this->anak)->assertSessionHasNoErrors()->assertRedirect(route('web.mandiri.surat.isi', [$this->usaha->id, 3]));
        $this->get(route('web.mandiri.surat.isi', [$this->usaha->id, 3]))->assertOk()->assertSee('Rafi Anak')->assertSee('Warung Berkah');

        $this->kirim($this->usaha, ['pernyataan' => null])->assertSessionHasErrors('pernyataan');
        $r = $this->kirim($this->usaha, ['penduduk_id' => $this->lain->id, 'status' => 'Siap Diambil']);
        $p = PermohonanSurat::sole();
        $r->assertRedirect(route('web.mandiri.surat.terkirim', $p->id));
        $this->assertSame([$this->anak->id, $this->akun->id, 'Online', 'Sedang Diperiksa', 'A-001', '08123456789', ['nama_usaha' => 'Warung Berkah']],
            [$p->penduduk_id, $p->warga_akun_id, $p->sumber, $p->status, $p->no_antrean, $p->no_hp, $p->isian]);
        $this->assertSame(0, PermohonanDraf::count());
        $this->get(route('web.mandiri.surat.terkirim', $p->id))->assertOk()->assertSee('A-001')->assertSee('Diajukan');
        $this->get(route('web.mandiri.beranda'))->assertSee('Diajukan')->assertSee('a.n. Rafi Anak')->assertDontSee('Sedang Diperiksa');

        // Kirim kedua (tombol tertekan dua kali) tidak membuat pengajuan baru
        $this->kirim($this->usaha)->assertRedirect(route('web.mandiri.beranda'))->assertSessionHas('sukses');
        $this->assertSame(1, PermohonanSurat::count());

        // Isian warga ikut terbawa ke form cetak petugas
        $this->actingAs($this->buatPengguna($this->buatPeran('Petugas', ['surat_permohonan' => ['lihat', 'ubah'], 'surat_cetak' => ['lihat', 'tambah']])));
        $this->get(route('permohonan-surat.index'))->assertOk()->assertSee('Rafi Anak')->assertSee('Warung Berkah');
        $this->get(route('cetak-surat.form', [$this->usaha, 'permohonan' => $p->id]))->assertOk()->assertSee('value="Warung Berkah"', false);
    }

    public function test_pemohon_di_luar_kk_ditolak(): void
    {
        $this->masuk();
        $this->anak->update(['status_dasar' => 'mati']);
        foreach ([$this->lain, $this->anak] as $p) {
            $this->post(route('web.mandiri.surat.simpan', [$this->usaha->id, 1]), ['penduduk_id' => $p->id])->assertSessionHasErrors('penduduk_id');
            $this->putJson(route('web.mandiri.surat.draf', $this->usaha->id), ['penduduk_id' => $p->id])->assertOk();
            $this->assertSame($this->warga->id, PermohonanDraf::sole()->penduduk_id);
        }
        // Draf lama yang pemohonnya pindah KK juga tertahan saat dikirim
        $this->isi($this->usaha);
        PermohonanDraf::query()->update(['penduduk_id' => $this->lain->id]);
        $this->kirim($this->usaha)->assertSessionHasErrors('penduduk_id');
        $this->assertSame(0, PermohonanSurat::count());

        // Tanpa No. KK: hanya diri sendiri, bukan semua penduduk tanpa KK
        $this->warga->update(['no_kk' => null]);
        $this->lain->update(['no_kk' => null]);
        $this->assertSame([$this->warga->id], $this->akun->fresh()->calonPemohon()->pluck('id')->all());
    }

    public function test_anggota_non_warga_hanya_untuk_jenis_yang_membolehkan(): void
    {
        $this->masuk();
        $this->anak->update(['status_warga' => Penduduk::NON_WARGA]);
        $umum = $this->jenis('Domisili', ['boleh_non_warga' => true]);
        $this->post(route('web.mandiri.surat.simpan', [$this->usaha->id, 1]), ['penduduk_id' => $this->anak->id])->assertSessionHasErrors('penduduk_id');
        $this->post(route('web.mandiri.surat.simpan', [$umum->id, 1]), ['penduduk_id' => $this->anak->id])->assertSessionHasNoErrors();
    }

    public function test_draf_otomatis_dilanjutkan_dan_dihapus(): void
    {
        $this->masuk();
        $this->putJson(route('web.mandiri.surat.draf', $this->usaha->id), ['keperluan' => str_repeat('a', 400), 'isian' => ['nama_usaha' => 'War', 'asing' => 'x', 'z' => ['y']]])
            ->assertOk()->assertJsonStructure(['jam']);
        $d = PermohonanDraf::sole();
        $this->assertSame([255, ['nama_usaha' => 'War'], $this->akun->id], [strlen($d->keperluan), $d->isian, $d->warga_akun_id]);
        $this->get(route('web.mandiri.beranda'))->assertSee('Draf tersimpan')->assertSee('Lanjutkan');
        $this->get(route('web.mandiri.surat.isi', [$this->usaha->id, 2]))->assertSee('value="War"', false);

        // Draf akun lain tidak ikut terhapus / terlihat
        $b = (new WargaAkun)->forceFill(['nik' => $this->lain->nik, 'nama_pendaftar' => 'Budi', 'tanggal_lahir' => '1990-01-01', 'no_hp' => '0899999999', 'diminta_at' => now(), 'sandi' => 'y']);
        $b->selesaikanPendaftaran();
        $b->draf()->create(['jenis_surat_id' => $this->usaha->id, 'keperluan' => 'Rahasia Budi']);
        $this->get(route('web.mandiri.surat.isi', [$this->usaha->id, 2]))->assertDontSee('Rahasia Budi');
        $this->delete(route('web.mandiri.surat.draf.hapus', $this->usaha->id));
        $this->assertSame(['Rahasia Budi'], PermohonanDraf::pluck('keperluan')->all());
    }

    public function test_batas_pengajuan(): void
    {
        $this->masuk();
        [$a, $b, $c, $d] = array_map(fn ($n) => $this->jenis("Surat {$n}"), ['A', 'B', 'C', 'D']);
        $coba = function (JenisSurat $j) {
            $this->isi($j);

            return $this->kirim($j);
        };
        $batalTerakhir = fn () => $this->put(route('web.mandiri.surat.batal', PermohonanSurat::latest('id')->value('id')))->assertSessionHas('sukses');

        $coba($a)->assertSessionHasNoErrors();
        $coba($a)->assertSessionHasErrors('batas');            // jenis & pemohon sama masih diproses
        $this->post(route('web.mandiri.surat.simpan', [$a->id, 1]), ['penduduk_id' => $this->warga->id])
            ->assertSessionHasErrors('batas');                // sudah diberi tahu sejak langkah pertama
        $this->isi($a, $this->anak);
        $this->kirim($a)->assertSessionHasNoErrors();          // pemohon lain boleh
        $coba($b)->assertSessionHasNoErrors();
        $coba($c)->assertSessionHasErrors('batas');            // sudah 3 aktif
        $batalTerakhir();
        $coba($c)->assertSessionHasNoErrors();
        $batalTerakhir();
        $coba($d)->assertSessionHasNoErrors();
        $batalTerakhir();
        $this->assertSame(WebMandiriSuratController::MAKS_SEHARI, PermohonanSurat::count());
        $coba($d)->assertSessionHasErrors('batas');            // 5 sehari, termasuk yang dibatalkan
    }

    public function test_batal_hanya_milik_sendiri_dan_nonaktif_setelah_diproses(): void
    {
        $buat = fn (?int $akun, string $status, string $sumber = 'Online') => PermohonanSurat::create(['warga_akun_id' => $akun, 'penduduk_id' => $this->warga->id, 'sumber' => $sumber,
            'nama_surat' => 'X', 'nama_pemohon' => 'Siti', 'keperluan' => 'x', 'tanggal_kirim' => now(), 'status' => $status]);
        $saya = $buat($this->akun->id, 'Belum Lengkap');
        $this->put(route('web.mandiri.surat.batal', $saya->id))->assertRedirect(route('web.mandiri.masuk'));
        $this->masuk();
        $orang = $buat(null, 'Sedang Diperiksa', 'Operator');
        $this->put(route('web.mandiri.surat.batal', $orang->id))->assertNotFound();
        $this->get(route('web.mandiri.surat.terkirim', $orang->id))->assertNotFound();
        $this->put(route('web.mandiri.surat.batal', $saya->id))->assertSessionHas('sukses');
        $this->assertSame('Dibatalkan', $saya->fresh()->status);

        $terbit = $buat($this->akun->id, 'Menunggu Tandatangan');
        $this->get(route('web.mandiri.beranda'))->assertSee('Menunggu Tandatangan')->assertSee('disabled>Batalkan pengajuan (sudah diproses)', false);
        $this->put(route('web.mandiri.surat.batal', $terbit->id))->assertSessionHas('gagal');
        $this->assertSame('Menunggu Tandatangan', $terbit->fresh()->status);
    }

    public function test_petugas_mengisi_estimasi_dan_biaya_jenis_sistem(): void
    {
        $sistem = $this->jenis('Bawaan', ['sumber' => JenisSurat::SISTEM]);
        $this->actingAs($this->buatPengguna($this->buatPeran('Lihat', ['jenis_surat' => ['lihat']])));
        $this->put(route('jenis-surat.layanan', $sistem), ['estimasi' => '2 hari'])->assertForbidden();
        $this->actingAs($this->buatPengguna(\App\Models\HakAkses::create(['nama' => 'Super Admin', 'status' => 'Aktif', 'inti' => true, 'izin' => []])));
        $this->get(route('jenis-surat.index'))->assertOk()->assertSee('layananModal');
        $this->put(route('jenis-surat.layanan', $sistem), ['estimasi' => '2 hari', 'biaya' => -1])->assertSessionHasErrors('biaya');
        $this->put(route('jenis-surat.layanan', $sistem), ['estimasi' => '2 hari', 'biaya' => ''])->assertSessionHas('sukses');
        $this->assertSame(['2 hari', 0], [$sistem->fresh()->estimasi, $sistem->fresh()->biaya]);
    }
}
