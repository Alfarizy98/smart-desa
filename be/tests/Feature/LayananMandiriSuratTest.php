<?php

namespace Tests\Feature;

use App\Contracts\PengirimPesan;
use App\Http\Controllers\WebMandiriSuratController;
use App\Models\JenisSurat;
use App\Models\KodeIsian;
use App\Models\Penduduk;
use App\Models\PermohonanDraf;
use App\Models\PermohonanSurat;
use App\Models\Surat;
use App\Models\SyaratSurat;
use App\Models\WargaAkun;
use Database\Seeders\IdentitasDesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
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
        $this->warga = Penduduk::create(['nama' => 'Siti Aminah', 'nik' => '3203015708900002', 'no_kk' => $kk, 'tempat_lahir' => 'Cianjur', 'tanggal_lahir' => '1990-08-17']);
        $this->anak = Penduduk::create(['nama' => 'Rafi Anak', 'nik' => '3203010101150003', 'no_kk' => $kk, 'tanggal_lahir' => '2015-01-01']);
        $this->lain = Penduduk::create(['nama' => 'Budi Tetangga', 'nik' => '3203010101900009', 'no_kk' => '3203010101100002', 'tempat_lahir' => 'Cianjur', 'tanggal_lahir' => '1990-01-01']);
        KodeIsian::create(['kode' => 'nama_usaha', 'keterangan' => 'Nama usaha', 'tipe' => KodeIsian::MANUAL]);
        $this->usaha = $this->jenis('Keterangan Usaha', ['template_html' => '<p>[nama_usaha] [keperluan]</p>', 'estimasi' => '1 hari kerja', 'biaya' => 5000]);
        $this->akun = (new WargaAkun)->forceFill(['nik' => $this->warga->nik, 'nama_pendaftar' => 'Siti Aminah', 'tempat_lahir' => 'Cianjur', 'tanggal_lahir' => '1990-08-17',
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

    /** Langkah 1 (jenis surat + no. HP) lalu buka form isian langkah 2. */
    private function halamanIsi($jenis)
    {
        $id = $jenis instanceof JenisSurat ? $jenis->id : $jenis;
        $this->post(route('web.mandiri.surat.ajukan.lanjut'), ['jenis_surat_id' => $id, 'no_hp' => '08123456789']);

        return $this->get(route('web.mandiri.surat.isi', $id));
    }

    /** Kirim form pengajuan satu halaman (data lengkap & benar, kecuali diubah). */
    private function kirim(JenisSurat $j, array $ubah = [], ?Penduduk $p = null)
    {
        $this->post(route('web.mandiri.surat.ajukan.lanjut'), ['jenis_surat_id' => $j->id, 'no_hp' => '08123456789']);

        return $this->post(route('web.mandiri.surat.kirim', $j->id), $ubah + [
            'penduduk_id' => ($p ?? $this->warga)->id, 'keperluan' => 'Mendaftar sekolah anak',
            'isian' => ['nama_usaha' => 'Warung Berkah'], 'pernyataan' => '1',
        ]);
    }

    public function test_katalog_publik_dan_akun_belum_aktif_tidak_bisa_mengajukan(): void
    {
        $this->usaha->syarat()->attach(SyaratSurat::create(['kode' => 'PS-01', 'nama' => 'Fotokopi KTP', 'wajib' => true, 'aktif' => true])->id);
        $mati = [$this->jenis('Surat Nonaktif', ['aktif' => false]), $this->jenis('Surat Kosong', ['template_html' => null])];
        // /layanan-mandiri langsung ke halaman masuk (yang sudah masuk: ke beranda akun)
        $this->get(route('web.mandiri'))->assertRedirect(route('web.mandiri.masuk'));
        $this->get(route('web.mandiri.surat'))->assertOk()->assertSee('Keterangan Usaha')->assertDontSee('Surat Nonaktif')->assertDontSee('Surat Kosong');
        $this->get(route('web.mandiri.surat', ['q' => 'domi']))->assertOk()->assertDontSee('Keterangan Usaha');
        $this->get(route('web.mandiri.surat.detail', $this->usaha->id))->assertOk()->assertSee('Dokumen yang perlu disiapkan')->assertSee('Rp5.000')->assertSee('Masuk untuk Mengajukan');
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

    public function test_ajukan_langkah_satu_jenis_keterangan_dan_hp(): void
    {
        $mati = $this->jenis('Surat Nonaktif', ['aktif' => false]);
        $this->get(route('web.mandiri.surat.ajukan'))->assertRedirect(route('web.mandiri.masuk'));
        $this->masuk();
        $this->get(route('web.mandiri.surat.saya'))->assertSee(route('web.mandiri.surat.ajukan'));
        $this->get(route('web.mandiri.surat.ajukan'))->assertOk()
            ->assertSeeInOrder(['Kembali ke Surat', 'Ajukan surat', 'Jenis surat', 'Pilih jenis surat', 'Keterangan tambahan', '(opsional)', 'Nomor HP aktif', 'value="08123456789"', 'Batal', 'Lanjut isi form'], false)
            ->assertSee('Keterangan Usaha')->assertDontSee('Surat Nonaktif');
        $this->get(route('web.mandiri.surat.ajukan', ['jenis' => $this->usaha->id]))->assertSee('<option value="'.$this->usaha->id.'" selected>', false);

        // Form isian & kirim tanpa langkah 1 dikembalikan ke langkah 1
        $this->get(route('web.mandiri.surat.isi', $this->usaha->id))->assertRedirect(route('web.mandiri.surat.ajukan', ['jenis' => $this->usaha->id]));
        $this->post(route('web.mandiri.surat.kirim', $this->usaha->id), ['penduduk_id' => $this->warga->id, 'keperluan' => 'Kredit usaha', 'isian' => ['nama_usaha' => 'W'], 'pernyataan' => '1'])
            ->assertRedirect(route('web.mandiri.surat.ajukan', ['jenis' => $this->usaha->id]));
        $this->assertSame(0, PermohonanSurat::count());

        $lanjut = fn (array $x) => $this->post(route('web.mandiri.surat.ajukan.lanjut'), $x + ['jenis_surat_id' => $this->usaha->id, 'no_hp' => '0812-9999-0000']);
        $lanjut(['jenis_surat_id' => ''])->assertSessionHasErrors('jenis_surat_id');
        $lanjut(['jenis_surat_id' => $mati->id])->assertSessionHasErrors('jenis_surat_id');
        $lanjut(['no_hp' => '12345'])->assertSessionHasErrors('no_hp');
        $lanjut(['keterangan' => str_repeat('a', 501)])->assertSessionHasErrors('keterangan');
        $lanjut(['keterangan' => '  Untuk   melamar kerja ', 'no_hp' => '+62 812-9999-0000'])->assertRedirect(route('web.mandiri.surat.isi', $this->usaha->id));
        $d = PermohonanDraf::sole();
        $this->assertSame(['Untuk melamar kerja', '081299990000'], [$d->keterangan, $d->no_hp]);
        $this->get(route('web.mandiri.surat.isi', $this->usaha->id))->assertOk()->assertSee(route('web.mandiri.surat.ajukan', ['jenis' => $this->usaha->id]), false);
        $this->get(route('web.mandiri.surat.ajukan', ['jenis' => $this->usaha->id]))->assertSee('Untuk melamar kerja')->assertSee('value="081299990000"', false);

        // Dikirim: no. HP & keterangan ikut ke permohonan dan terlihat petugas
        $this->post(route('web.mandiri.surat.kirim', $this->usaha->id), ['penduduk_id' => $this->warga->id, 'keperluan' => 'Kredit usaha', 'isian' => ['nama_usaha' => 'W'], 'pernyataan' => '1'])
            ->assertSessionHasNoErrors();
        $p = PermohonanSurat::sole();
        $this->assertSame(['081299990000', 'Untuk melamar kerja'], [$p->no_hp, $p->keterangan]);
        $this->actingAs($this->buatPengguna($this->buatPeran('Petugas', ['surat_permohonan' => ['lihat']])));
        $this->get(route('permohonan-surat.index'))->assertSee('081299990000')->assertSee('Keterangan: Untuk melamar kerja');
    }

    public function test_form_satu_halaman_sampai_petugas(): void
    {
        $this->masuk();
        $this->warga->update(['tempat_lahir' => 'Cianjur', 'agama' => 'Islam', 'pendidikan_kk' => 'SLTA/Sederajat']);
        $this->anak->update(['tempat_lahir' => 'Bandung']);
        $this->halamanIsi($this->usaha->id)->assertOk()
            ->assertSee('RAFI ANAK')->assertDontSee('BUDI TETANGGA')
            ->assertSeeInOrder(['NIK / Nama', $this->warga->nik, 'Tempat / Tanggal Lahir / Umur', 'CIANJUR', '17 AGUSTUS 1990', 'SLTA/SEDERAJAT', 'ISLAM', 'Nama usaha', 'Keperluan', 'Batal', 'Kirim'])
            ->assertSee('BANDUNG');                                      // data anggota KK untuk ganti pemohon

        $this->kirim($this->usaha, ['isian' => []])->assertSessionHasErrors('isian.nama_usaha');
        $this->kirim($this->usaha, ['pernyataan' => null])->assertSessionHasErrors('pernyataan');
        $this->kirim($this->usaha, ['keperluan' => 'abc'])->assertSessionHasErrors('keperluan');
        $this->assertSame(0, PermohonanSurat::count());

        $r = $this->kirim($this->usaha, ['status' => 'Siap Diambil', 'isian' => ['nama_usaha' => 'Warung Berkah', 'asing' => 'x']], $this->anak);
        $p = PermohonanSurat::sole();
        $r->assertRedirect(route('web.mandiri.surat.terkirim', $p->id));
        $this->assertSame([$this->anak->id, $this->akun->id, 'Online', 'Sedang Diperiksa', 'A-001', '08123456789', ['nama_usaha' => 'Warung Berkah']],
            [$p->penduduk_id, $p->warga_akun_id, $p->sumber, $p->status, $p->no_antrean, $p->no_hp, $p->isian]);
        $this->assertSame(0, PermohonanDraf::count());
        $this->get(route('web.mandiri.surat.terkirim', $p->id))->assertOk()->assertSee('A-001')->assertSee('Diajukan');
        $this->get(route('web.mandiri.beranda'))->assertSee('Diajukan')->assertSee('a.n. Rafi Anak')->assertDontSee('Sedang Diperiksa');

        // Kirim kedua (tombol tertekan dua kali / dikirim ulang): jenis & pemohon yang sama masih diproses
        // → diarahkan ke halaman Surat, draf dibuang, tidak tercatat dua kali
        $this->kirim($this->usaha, [], $this->anak)->assertRedirect(route('web.mandiri.surat.saya'))
            ->assertSessionHas('gagal', 'Keterangan Usaha atas nama Rafi Anak sudah diajukan dan masih diproses. Pantau statusnya di sini; batalkan dulu bila ingin mengubahnya.');
        $this->assertSame([1, 0], [PermohonanSurat::count(), PermohonanDraf::count()]);
        $this->halamanIsi($this->usaha)->assertOk()->assertSee('RAFI ANAK · sudah diajukan')
            ->assertSee('<option value="'.$this->anak->id.'"  disabled', false)->assertSee('<option value="'.$this->warga->id.'" selected', false);

        // Semua anggota KK sudah mengajukan jenis ini → langkah 1 & form langsung ke halaman Surat
        $this->kirim($this->usaha)->assertSessionHasNoErrors();
        $this->post(route('web.mandiri.surat.ajukan.lanjut'), ['jenis_surat_id' => $this->usaha->id, 'no_hp' => '08123456789'])
            ->assertRedirect(route('web.mandiri.surat.saya'))->assertSessionHas('gagal');
        $this->get(route('web.mandiri.surat.isi', $this->usaha->id))->assertRedirect(route('web.mandiri.surat.ajukan', ['jenis' => $this->usaha->id]));
        PermohonanDraf::create(['warga_akun_id' => $this->akun->id, 'jenis_surat_id' => $this->usaha->id, 'no_hp' => '08123456789']);
        $this->get(route('web.mandiri.surat.isi', $this->usaha->id))->assertRedirect(route('web.mandiri.surat.saya'));
        $this->assertSame(0, PermohonanDraf::count());
        PermohonanSurat::where('penduduk_id', $this->warga->id)->delete();

        // Isian warga ikut terbawa ke form cetak petugas
        $this->actingAs($this->buatPengguna($this->buatPeran('Petugas', ['surat_permohonan' => ['lihat', 'ubah'], 'surat_cetak' => ['lihat', 'tambah']])));
        $this->get(route('permohonan-surat.index'))->assertOk()->assertSee('Rafi Anak')->assertSee('Warung Berkah');
        $this->get(route('cetak-surat.form', [$this->usaha, 'permohonan' => $p->id]))->assertOk()->assertSee('value="Warung Berkah"', false);
    }

    public function test_bentuk_isian_mengikuti_kode_isian_petugas(): void
    {
        $this->masuk();
        KodeIsian::create(['kode' => 'letak_tanah', 'keterangan' => 'Letak tanah', 'tipe' => KodeIsian::MANUAL, 'jenis_input' => 'pilihan', 'pilihan' => "Darat\nSawah"]);
        KodeIsian::create(['kode' => 'luas_tanah', 'keterangan' => 'Luas tanah', 'tipe' => KodeIsian::MANUAL, 'jenis_input' => 'angka', 'petunjuk' => 'mis. 250']);
        KodeIsian::create(['kode' => 'tgl_beli', 'keterangan' => 'Tanggal beli', 'tipe' => KodeIsian::MANUAL, 'jenis_input' => 'tanggal']);
        $tanah = $this->jenis('Keterangan Harga Tanah', ['template_html' => '<p>[luas_tanah] [letak_tanah] [tgl_beli] [keperluan]</p>', 'masa_berlaku' => '1 Bulan']);

        $this->halamanIsi($tanah->id)->assertOk()
            ->assertSeeInOrder(['Luas tanah', 'placeholder="mis. 250"', 'Letak tanah', '-- Pilih Letak tanah --', 'Darat', 'Sawah', 'Tanggal beli', 'type="date"'], false)
            ->assertSee('Berlaku Dari - Sampai')->assertSee(today()->format('d-m-Y'))->assertSee(today()->addMonthNoOverflow()->format('d-m-Y'));

        $isian = ['luas_tanah' => '250', 'letak_tanah' => 'Darat', 'tgl_beli' => '2026-01-05'];
        $this->kirim($tanah, ['isian' => ['luas_tanah' => '25O', 'letak_tanah' => 'Bulan', 'tgl_beli' => '05/01/2026']])
            ->assertSessionHasErrors(['isian.luas_tanah', 'isian.letak_tanah', 'isian.tgl_beli']);
        $this->kirim($tanah, ['isian' => $isian])->assertSessionHasNoErrors();
        $this->assertSame($isian, PermohonanSurat::sole()->isian);
        $this->halamanIsi($this->usaha->id)->assertDontSee('Berlaku Dari');   // tanpa masa berlaku

        // Petugas memakai bentuk yang sama; tanggal tercetak dalam format Indonesia
        $this->actingAs($this->buatPengguna(\App\Models\HakAkses::create(['nama' => 'Super Admin', 'status' => 'Aktif', 'inti' => true, 'izin' => []])));
        $this->get(route('cetak-surat.form', [$tanah, 'permohonan' => PermohonanSurat::sole()->id]))->assertOk()
            ->assertSee('<option selected>Darat</option>', false)->assertSee('value="2026-01-05"', false);
        $this->assertStringContainsString('250 Darat 5 Januari 2026', (new \App\Support\SuratMerge)->gabung($tanah->template_html, ['manual' => $isian]));
    }

    public function test_info_pemohon_dan_masa_berlaku(): void
    {
        foreach (['Dusun Melati', 'Melati'] as $nama) {      // nama dusun dengan/tanpa awalan "Dusun" tidak dobel
            $d = \App\Models\Wilayah::create(['level' => 'dusun', 'nama' => $nama, 'urutan' => 99]);
            $rw = \App\Models\Wilayah::create(['level' => 'rw', 'nama' => '001', 'parent_id' => $d->id]);
            $rt = \App\Models\Wilayah::create(['level' => 'rt', 'nama' => '005', 'parent_id' => $rw->id]);
            $this->warga->update(['alamat' => 'Jl. Cempaka 5', 'wilayah_id' => $rt->id]);
            $this->assertSame('JL. CEMPAKA 5 - RT 005 / RW 001 - DUSUN MELATI', WebMandiriSuratController::infoPemohon($this->warga->fresh())['alamat']);
        }

        $this->assertNull(WebMandiriSuratController::berlaku($this->jenis('A', ['masa_berlaku' => null])));
        $this->assertNull(WebMandiriSuratController::berlaku($this->jenis('B', ['masa_berlaku' => 'Selamanya'])));
        [$dari, $sampai] = WebMandiriSuratController::berlaku($this->jenis('C', ['masa_berlaku' => '2 Minggu']));
        $this->assertSame([today()->toDateString(), today()->addWeeks(2)->toDateString()], [$dari->toDateString(), $sampai->toDateString()]);
    }

    public function test_pemohon_di_luar_kk_ditolak(): void
    {
        $this->masuk();
        $this->anak->update(['status_dasar' => 'mati']);
        foreach ([$this->lain, $this->anak] as $p) {
            $this->kirim($this->usaha, [], $p)->assertSessionHasErrors('penduduk_id');
            $this->putJson(route('web.mandiri.surat.draf', $this->usaha->id), ['penduduk_id' => $p->id])->assertOk();
            $this->assertNotSame($p->id, PermohonanDraf::sole()->penduduk_id);
        }
        $this->assertSame(0, PermohonanSurat::count());

        // Tanpa No. KK: hanya diri sendiri, bukan semua penduduk tanpa KK
        $this->warga->update(['no_kk' => null]);
        Auth::guard('warga')->user()?->unsetRelation('penduduk');
        $this->lain->update(['no_kk' => null]);
        $this->assertSame([$this->warga->id], $this->akun->fresh()->calonPemohon()->pluck('id')->all());
    }

    public function test_anggota_non_warga_hanya_untuk_jenis_yang_membolehkan(): void
    {
        $this->masuk();
        $this->anak->update(['status_warga' => Penduduk::NON_WARGA]);
        $umum = $this->jenis('Domisili', ['boleh_non_warga' => true]);
        $this->halamanIsi($this->usaha->id)->assertSee('khusus warga desa');
        $this->kirim($this->usaha, [], $this->anak)->assertSessionHasErrors('penduduk_id');
        $this->kirim($umum, ['isian' => []], $this->anak)->assertSessionHasNoErrors();
    }

    public function test_draf_otomatis_dilanjutkan_dan_dihapus(): void
    {
        $this->masuk();
        $this->putJson(route('web.mandiri.surat.draf', $this->usaha->id), ['keperluan' => str_repeat('a', 400), 'isian' => ['nama_usaha' => 'War', 'asing' => 'x', 'z' => ['y']]])
            ->assertOk()->assertJsonStructure(['jam']);
        $d = PermohonanDraf::sole();
        $this->assertSame([255, ['nama_usaha' => 'War'], $this->akun->id], [strlen($d->keperluan), $d->isian, $d->warga_akun_id]);
        $this->get(route('web.mandiri.beranda'))->assertSee('Belum dikirim')->assertSee('Lanjutkan');
        $this->halamanIsi($this->usaha->id)->assertSee('value="War"', false);

        // Draf akun lain tidak ikut terhapus / terlihat
        $b = (new WargaAkun)->forceFill(['nik' => $this->lain->nik, 'nama_pendaftar' => 'Budi Tetangga', 'tempat_lahir' => 'Cianjur', 'tanggal_lahir' => '1990-01-01', 'no_hp' => '0899999999', 'diminta_at' => now(), 'sandi' => 'y']);
        $b->selesaikanPendaftaran();
        $b->draf()->create(['jenis_surat_id' => $this->usaha->id, 'keperluan' => 'Rahasia Budi']);
        $this->halamanIsi($this->usaha->id)->assertDontSee('Rahasia Budi');
        $this->delete(route('web.mandiri.surat.draf.hapus', $this->usaha->id))->assertSessionHas('sukses');   // tombol Batal
        $this->assertSame(['Rahasia Budi'], PermohonanDraf::pluck('keperluan')->all());
        $this->delete(route('web.mandiri.surat.draf.hapus', $this->usaha->id))->assertSessionMissing('sukses');
    }

    public function test_batas_pengajuan(): void
    {
        $this->masuk();
        [$a, $b, $c, $d] = array_map(fn ($n) => $this->jenis("Surat {$n}"), ['A', 'B', 'C', 'D']);
        $coba = fn (JenisSurat $j) => $this->kirim($j, ['isian' => []]);
        $batalTerakhir = fn () => $this->put(route('web.mandiri.surat.batal', PermohonanSurat::latest('id')->value('id')))->assertSessionHas('sukses');

        $coba($a)->assertSessionHasNoErrors();
        $coba($a)->assertRedirect(route('web.mandiri.surat.saya'));   // jenis & pemohon sama masih diproses
        $this->kirim($a, ['isian' => []], $this->anak)->assertSessionHasNoErrors();   // pemohon lain boleh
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
        $this->put(route('web.mandiri.surat.batal', $saya->id))->assertRedirect(route('web.mandiri.surat.saya'))->assertSessionHas('sukses');
        $this->assertSame('Dibatalkan', $saya->fresh()->status);

        $terbit = $buat($this->akun->id, 'Menunggu Tandatangan');
        $this->get(route('web.mandiri.surat.saya'))->assertSee('Menunggu Tandatangan')->assertSee('disabled>Batalkan pengajuan (sudah diproses)', false);
        $this->put(route('web.mandiri.surat.batal', $terbit->id))->assertSessionHas('gagal');
        $this->assertSame('Menunggu Tandatangan', $terbit->fresh()->status);
    }

    public function test_menu_surat_tab_permohonan_dan_arsip(): void
    {
        $buat = fn (array $x) => PermohonanSurat::create($x + ['warga_akun_id' => $this->akun->id, 'penduduk_id' => $this->warga->id, 'sumber' => 'Online',
            'nama_pemohon' => 'Siti', 'keperluan' => 'x', 'tanggal_kirim' => '2026-12-02 14:27:38']);
        $buat(['nama_surat' => 'Keterangan Usaha', 'status' => 'Dibatalkan']);
        $buat(['nama_surat' => 'Keterangan Domisili', 'status' => 'Sedang Diperiksa']);
        $surat = Surat::create(['nama_surat' => 'SKTM', 'no_surat' => '470/9/2026', 'penduduk_id' => $this->warga->id, 'nama_pemohon' => 'Siti', 'tanggal' => '2026-12-05', 'isi_html' => '<p>x</p>', 'status' => 'Selesai', 'file_pdf' => 'surat-pdf/a.pdf']);
        $terbit = $buat(['nama_surat' => 'Keterangan Tidak Mampu', 'status' => 'Siap Diambil', 'surat_id' => $surat->id]);
        $buat(['nama_surat' => 'Surat Orang Lain', 'status' => 'Dibatalkan', 'warga_akun_id' => null, 'penduduk_id' => $this->lain->id]);

        $this->get(route('web.mandiri.surat.saya'))->assertRedirect(route('web.mandiri.masuk'));
        $this->masuk();
        $this->get(route('web.mandiri.beranda'))->assertSee('</i>Surat</a>', false)->assertDontSee('</i>Ajukan Surat</a>', false);
        $this->get(route('web.mandiri.surat.saya'))->assertOk()
            ->assertSee('aria-current="page">Permohonan', false)->assertSee(route('web.mandiri.surat'))
            ->assertSee('Keterangan Usaha')->assertSee('Diajukan 02 Desember 2026 14:27:38')->assertSee('Dibatalkan')
            ->assertSee('Keterangan Domisili')->assertSee('Batalkan pengajuan')->assertSee('Keterangan Tidak Mampu')
            ->assertDontSee('Surat Orang Lain');
        // Arsip: surat terbit ber-PDF tanda tangan atas nama pemilik akun (juga yang dibuat di kantor)
        // atau yang diajukan akun ini untuk anggota KK. Surat anggota KK dari kantor / orang lain / tanpa PDF tidak.
        Storage::fake('local');
        Storage::disk('local')->put('surat-pdf/a.pdf', '%PDF-1.4 a');
        $arsip = fn (string $nama, ?int $pid, array $x = []) => Surat::create($x + ['nama_surat' => $nama, 'penduduk_id' => $pid, 'nama_pemohon' => 'X',
            'tanggal' => '2026-10-06', 'isi_html' => '<p>x</p>', 'status' => 'Selesai', 'file_pdf' => 'surat-pdf/a.pdf']);
        $isiSaja = $arsip('Surat Belum Ditandatangani', $this->warga->id, ['file_pdf' => null]);   // PDF dibuat dari isi surat
        $kantor = $arsip('Keterangan Wali', $this->warga->id, ['no_surat' => '10', 'penandatangan' => 'Kornelius']);
        $anak = $arsip('Surat Anak Lewat Akun', $this->anak->id);
        $buat(['nama_surat' => 'x', 'status' => 'Sudah Diambil', 'surat_id' => $anak->id, 'penduduk_id' => $this->anak->id]);
        $tolak = [$arsip('Surat Anak Dari Kantor', $this->anak->id), $arsip('Surat Tetangga', $this->lain->id),
            $arsip('Surat Tanpa Isi', $this->warga->id, ['file_pdf' => null, 'isi_html' => null]), $arsip('Surat Ditolak', $this->warga->id, ['status' => 'Ditolak'])];
        $this->get(route('web.mandiri.surat.saya', ['tab' => 'arsip']))->assertOk()
            ->assertSee('aria-current="page">Arsip', false)
            ->assertSee('SKTM')->assertSee('No. 470/9/2026')->assertSee('05 Desember 2026')
            ->assertSee('Keterangan Wali')->assertSee('06 Oktober 2026')->assertSee('No. 10')->assertSee('Ditandatangani KORNELIUS')
            ->assertSee('Surat Anak Lewat Akun')->assertSee('Lihat')->assertSee('Unduh PDF')
            ->assertSee(route('web.mandiri.surat.arsip', [$kantor->id, 'unduh']))
            ->assertSee('id="wmPratinjau"', false)->assertSee('data-pratinjau="Keterangan Wali · No. 10"', false)
            ->assertDontSee('Surat Anak Dari Kantor')->assertDontSee('Surat Tetangga')->assertDontSee('Surat Tanpa Isi')->assertSee('Surat Belum Ditandatangani')->assertDontSee('Surat Ditolak')
            ->assertDontSee('Keterangan Usaha');
        $this->get(route('web.mandiri.surat.arsip', [$kantor->id, 'lihat']))->assertOk()->assertHeader('Content-Disposition', 'inline; filename="keterangan-wali-x.pdf"');
        $this->get(route('web.mandiri.surat.arsip', [$surat->id, 'unduh']))->assertOk()->assertDownload();
        $this->assertSame('Sudah Diambil', $terbit->fresh()->status);           // diunduh dari arsip = sudah diambil
        $r = $this->get(route('web.mandiri.surat.arsip', [$isiSaja->id, 'unduh']))->assertOk()->assertDownload('surat-belum-ditandatangani-x.pdf');
        $this->assertStringStartsWith('%PDF', $r->getContent());
        foreach ($tolak as $t) {
            $this->get(route('web.mandiri.surat.arsip', [$t->id, 'unduh']))->assertNotFound();
        }
        // Katalog & form pengajuan ikut menandai menu Surat
        $this->get(route('web.mandiri.surat'))->assertSeeInOrder(['is-kini', 'aria-current="page"', '</i>Surat</a>'], false);
    }

    public function test_unggah_surat_bertanda_tangan_lalu_warga_mengunduh(): void
    {
        Storage::fake('local');
        $super = $this->buatPengguna(\App\Models\HakAkses::create(['nama' => 'Super Admin', 'status' => 'Aktif', 'inti' => true, 'izin' => []]));
        $surat = Surat::create(['nama_surat' => 'Keterangan Usaha', 'no_surat' => '470/1/2026', 'penduduk_id' => $this->warga->id, 'nama_pemohon' => 'Siti Aminah', 'tanggal' => now(), 'isi_html' => '<p>x</p>', 'status' => 'Selesai']);
        $p = PermohonanSurat::create(['warga_akun_id' => $this->akun->id, 'penduduk_id' => $this->warga->id, 'sumber' => 'Online', 'surat_id' => $surat->id, 'nama_surat' => 'Keterangan Usaha',
            'nama_pemohon' => 'Siti Aminah', 'no_hp' => '08123456789', 'keperluan' => 'x', 'tanggal_kirim' => now(), 'status' => 'Menunggu Tandatangan']);
        $unduh = route('web.mandiri.surat.unduh', $p->id);
        $pdf = fn (string $isi = 'A') => ['file_pdf' => UploadedFile::fake()->createWithContent('ttd.pdf', "%PDF-1.4\n{$isi}")];

        $this->get($unduh)->assertRedirect(route('web.mandiri.masuk'));
        $this->masuk();
        // Sisa data lama "Menunggu Tandatangan": belum bisa diunduh sampai PDF diunggah / status maju
        $this->get($unduh)->assertRedirect(route('web.mandiri.beranda'))->assertSessionHas('gagal');

        $this->actingAs($this->buatPengguna($this->buatPeran('Lihat', ['surat_permohonan' => ['lihat']])));
        $this->put(route('permohonan-surat.pdf', $p), $pdf())->assertForbidden();
        $this->actingAs($super);
        $this->put(route('permohonan-surat.pdf', $p), ['file_pdf' => UploadedFile::fake()->create('a.docx', 5)])->assertSessionHasErrors('file_pdf');
        $this->assertSame('Menunggu Tandatangan', $p->fresh()->status);
        $this->mock(PengirimPesan::class, function ($m) {
            $m->shouldReceive('lewatPetugas')->andReturn(true);
            $m->shouldReceive('kirimNotifikasi')->once();                                               // mengganti berkas tidak memberi tahu lagi
        });
        $this->put(route('permohonan-surat.pdf', $p), $pdf())->assertSessionHas('sukses', fn ($t) => str_contains($t, 'bisa mengunduhnya'));
        $this->assertSame('Siap Diambil', $p->fresh()->status);
        $this->put(route('permohonan-surat.pdf', $p), $pdf('B'));
        $this->get(route('permohonan-surat.index'))->assertOk()->assertSee('Bisa diunduh warga')->assertSee('Ganti PDF surat');

        $this->get(route('web.mandiri.beranda'))->assertSee('Siap Diunduh')->assertDontSee('Unduh Surat')->assertDontSee($unduh); // unduh hanya dari menu Surat
        $this->get(route('web.mandiri.surat.saya'))->assertSee('Unduh Surat')->assertSee($unduh);
        $this->get(route('web.mandiri.pesan'))->assertSee('Keterangan Usaha sudah terbit');
        $r = $this->get($unduh)->assertOk()->assertDownload('keterangan-usaha-siti-aminah.pdf');
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
        $this->assertStringContainsString('B', file_get_contents($r->baseResponse->getFile()->getPathname()));
        $this->assertSame('Sudah Diambil', $p->fresh()->status);
        $this->get(route('web.mandiri.surat.saya'))->assertSee('Selesai')->assertSee('Unduh Surat');
        $this->get($unduh)->assertOk();                                                                 // boleh diunduh lagi

        // Surat dibuat untuk orang lain, atau milik akun lain: tidak bisa diunduh
        $surat->update(['penduduk_id' => $this->lain->id]);
        $this->get($unduh)->assertSessionHas('gagal');
        $p->update(['warga_akun_id' => null, 'penduduk_id' => $this->lain->id]);
        $this->get($unduh)->assertNotFound();
    }

    public function test_dashboard_langsung_ke_isian_dan_menampilkan_perbaikan(): void
    {
        $this->masuk();
        $this->usaha->syarat()->attach(SyaratSurat::create(['kode' => 'PS-01', 'nama' => 'Fotokopi KTP', 'wajib' => true, 'aktif' => true])->id);
        PermohonanSurat::create(['warga_akun_id' => $this->akun->id, 'penduduk_id' => $this->anak->id, 'sumber' => 'Online', 'nama_surat' => 'X', 'nama_pemohon' => 'Rafi Anak',
            'keperluan' => 'x', 'tanggal_kirim' => now(), 'status' => 'Belum Lengkap', 'catatan' => 'Alamat usaha salah']);
        $this->get(route('web.mandiri.surat'))->assertOk()->assertSee(route('web.mandiri.surat.ajukan', ['jenis' => $this->usaha->id]), false);
        $this->get(route('web.mandiri.beranda'))->assertOk()->assertSee('a.n. Rafi Anak')->assertSee('Alamat usaha salah');
        $this->get(route('web.mandiri.surat.saya'))->assertOk()->assertSee('Alamat usaha salah')->assertSee('Batalkan pengajuan');
        $this->get(route('web.mandiri.pesan'))->assertOk()->assertSee('X a.n. Rafi Anak perlu diperbaiki');
        $this->halamanIsi($this->usaha->id)->assertOk()->assertSee('Fotokopi KTP')->assertSee('Rp5.000')->assertSee('1 hari kerja');
    }

    public function test_pasfoto_hanya_milik_akun_sendiri(): void
    {
        Storage::fake('local');
        $this->get(route('web.mandiri.foto'))->assertRedirect(route('web.mandiri.masuk'));

        $this->masuk();
        $this->get(route('web.mandiri.biodata'))->assertOk()->assertDontSee(route('web.mandiri.foto'), false);
        $this->get(route('web.mandiri.foto'))->assertNotFound();

        $this->warga->update(['foto' => UploadedFile::fake()->image('a.jpg')->store('foto-penduduk', 'local')]);
        $this->masuk(); // muat ulang data akun
        $this->get(route('web.mandiri.biodata'))->assertOk()->assertSee(route('web.mandiri.foto'), false);
        $this->get(route('web.mandiri.foto'))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get(route('penduduk.foto', $this->lain))->assertRedirect(route('login')); // akun warga bukan petugas
    }

    public function test_panel_sidebar_pesan_dan_biodata(): void
    {
        $this->masuk();
        $this->get(route('web.mandiri'))->assertRedirect(route('web.mandiri.beranda'));
        $r = $this->get(route('web.mandiri.beranda'))->assertOk()->assertSee('Selamat ')->assertSee('Siti Aminah')->assertSee('Belum ada pengajuan')
            ->assertSee('Belum ada pesan');
        foreach (['dokumen', 'biodata', 'pesan', 'surat'] as $m) {
            $r->assertSee(route('web.mandiri.'.$m), false);
        }
        $this->get(route('web.mandiri.dokumen'))->assertOk()->assertSee('aria-current="page"', false);

        // Tanggapan petugas atas pengaduan warga ini masuk ke Pesan; pengaduan orang lain tidak
        foreach ([[$this->warga, 'Data agama sudah diperbaiki'], [$this->lain, 'Rahasia tetangga']] as [$p, $isi]) {
            $a = \App\Models\Pengaduan::create(['kode_tiket' => 'PGD-'.$p->id, 'kategori' => 'Lainnya', 'judul' => 'x', 'isi' => 'x', 'nama_pelapor' => $p->nama,
                'penduduk_id' => $p->id, 'anonim' => false, 'tanggal_lapor' => now(), 'status' => 'Selesai']);
            $a->tanggapan()->create(['tanggal' => now(), 'oleh' => 'Petugas', 'isi' => $isi]);
        }
        $this->get(route('web.mandiri.beranda'))->assertSee('Data agama sudah diperbaiki')->assertDontSee('Rahasia tetangga');
        $this->get(route('web.mandiri.pesan'))->assertSee('Tanggapan pengaduan PGD-'.$this->warga->id)->assertDontSee('Rahasia tetangga');

        $this->get(route('web.mandiri.biodata'))->assertOk()->assertSee('ws-ektp', false)->assertSee('Rafi Anak')->assertDontSee('Budi Tetangga');

        // Kartu Keluarga: anggota satu No. KK yang masih hidup, kepala keluarga di atas; NIK anggota lain disamarkan
        $this->anak->update(['shdk' => 'Kepala Keluarga', 'nama_ibu' => 'Ibu Rafi']);
        $this->warga->update(['shdk' => 'Istri']);
        Penduduk::create(['nama' => 'Almarhum Kakek', 'nik' => '3203010101400004', 'no_kk' => $this->warga->no_kk, 'status_dasar' => 'mati']);
        $this->get(route('web.mandiri.biodata'))->assertOk()->assertSee('Lihat Kartu Keluarga')->assertSee('data-bs-target="#wmKk"', false)
            ->assertSeeInOrder(['KARTU KELUARGA', 'No. '.$this->warga->no_kk, 'Nama Kepala Keluarga', 'RAFI ANAK', 'Desa/Kelurahan',
                'RAFI ANAK', Penduduk::samarkanNik($this->anak->nik), 'SITI AMINAH', $this->warga->nik, 'KEPALA KELUARGA', 'IBU RAFI', 'ISTRI'], false)
            ->assertDontSee($this->anak->nik)->assertDontSee('ALMARHUM KAKEK')->assertDontSee('BUDI TETANGGA');
        $this->get(route('web.mandiri.biodata'))->assertSee('data-cetak-kk', false)->assertSee(route('web.mandiri.kk.pdf'));
        $r = $this->get(route('web.mandiri.kk.pdf'))->assertOk()->assertDownload('kartu-keluarga-'.$this->warga->no_kk.'.pdf');
        $this->assertStringStartsWith('%PDF', $r->getContent());
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
        $html = view('web.mandiri.kk-pdf', ['kk' => \App\Http\Controllers\WebMandiriController::kartuKeluarga($this->warga->fresh()), 'p' => $this->warga, 'desa' => \App\Models\IdentitasDesa::ambil()])->render();
        $this->assertStringContainsString(Penduduk::samarkanNik($this->anak->nik), $html);
        $this->assertStringNotContainsString($this->anak->nik, $html);
        $this->assertStringContainsString('bukan pengganti Kartu Keluarga', $html);
        $this->warga->update(['no_kk' => null]);
        Auth::guard('warga')->user()?->unsetRelation('penduduk');
        $this->get(route('web.mandiri.biodata'))->assertOk()->assertDontSee('Lihat Kartu Keluarga');
        $this->get(route('web.mandiri.kk.pdf'))->assertNotFound();

        // Akun yang belum aktif: panel tanpa menu data
        $this->akun->forceFill(['status' => WargaAkun::MENUNGGU])->save();
        session(['mandiri.masuk.sidik' => $this->akun->fresh()->sidikSandi()]);
        Auth::guard('warga')->setUser($this->akun->fresh());
        $this->get(route('web.mandiri.beranda'))->assertOk()->assertSee('Jenis Surat')->assertDontSee(route('web.mandiri.dokumen'));
        $this->get(route('web.mandiri.pesan'))->assertRedirect(route('web.mandiri.beranda'));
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
