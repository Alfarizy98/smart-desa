<?php

namespace Tests\Feature;

use App\Models\DokumenWarga;
use App\Models\Penduduk;
use App\Models\PermohonanSurat;
use App\Models\WargaAkun;
use App\Support\Notifikasi;
use Database\Seeders\IdentitasDesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Menu Dokumen: unggah privat, berbagi ke anggota KK, lampiran ke permohonan, akses petugas. */
class DokumenWargaTest extends TestCase
{
    use RefreshDatabase;

    private const KK = '3203010101100001';

    private WargaAkun $akun;

    private WargaAkun $keluarga;

    private WargaAkun $lain;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(IdentitasDesaSeeder::class);
        $this->akun = $this->buatAkun('Siti Aminah', '3203015708900002', self::KK);
        $this->keluarga = $this->buatAkun('Rahmat Suami', '3203010101880003', self::KK);
        $this->lain = $this->buatAkun('Budi Tetangga', '3203010101900009', '3203010101100002');
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    private function buatAkun(string $nama, string $nik, string $kk): WargaAkun
    {
        Penduduk::create(['nama' => $nama, 'nik' => $nik, 'no_kk' => $kk, 'tempat_lahir' => 'Cianjur', 'tanggal_lahir' => '1990-01-01']);
        $a = (new WargaAkun)->forceFill(['nik' => $nik, 'nama_pendaftar' => $nama, 'tempat_lahir' => 'Cianjur', 'tanggal_lahir' => '1990-01-01',
            'no_hp' => '0812'.substr($nik, -7), 'diminta_at' => now(), 'sandi' => 'x']);
        $a->selesaikanPendaftaran();

        return $a->fresh();
    }

    private function masuk(WargaAkun $a): void
    {
        Auth::guard('warga')->logout();
        $a = $a->fresh();
        Auth::guard('warga')->login($a);
        session(['mandiri.masuk' => ['aktif' => now()->getTimestamp(), 'sidik' => $a->sidikSandi()]]);
    }

    private function pdf(string $nama = 'ktp.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nama, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
    }

    private function unggah(array $ubah = [])
    {
        return $this->post(route('web.mandiri.dokumen.simpan'), $ubah + ['nama' => 'KTP Siti', 'jenis' => 'KTP', 'berkas' => $this->pdf()]);
    }

    public function test_halaman_kosong_dan_form_tambah(): void
    {
        $this->masuk($this->akun);
        $this->get(route('web.mandiri.dokumen'))->assertOk()->assertSee('Belum ada dokumen')->assertSee('Tambah');
        $this->get(route('web.mandiri.dokumen.tambah'))->assertOk()->assertSee('Tambah dokumen')->assertSee('Pilih jenis dokumen')
            ->assertSee('Kamera')->assertSee('JPG, PNG, atau PDF, maksimal 10 MB.')->assertSee('Berlaku juga untuk anggota keluarga')
            ->assertSee('enctype="multipart/form-data"', false);
    }

    public function test_unggah_tersimpan_privat_dan_bisa_dilihat_pemiliknya(): void
    {
        $this->masuk($this->akun);
        $this->unggah(['nama' => '  KTP   Siti ', 'berkas' => UploadedFile::fake()->image('foto.jpg', 400, 250)])
            ->assertRedirect(route('web.mandiri.dokumen'))->assertSessionHas('sukses');
        $d = DokumenWarga::sole();
        $this->assertSame(['KTP Siti', 'KTP', 'image/jpeg', $this->akun->id, false], [$d->nama, $d->jenis, $d->mime, $d->warga_akun_id, $d->untuk_keluarga]);
        Storage::disk('local')->assertExists($d->berkas);
        $this->assertStringStartsWith("dokumen-warga/{$this->akun->id}/", $d->berkas);

        $this->get(route('web.mandiri.dokumen'))->assertSee('KTP Siti')->assertSee(route('web.mandiri.dokumen.berkas', [$d->id, 'lihat']));
        $r = $this->get(route('web.mandiri.dokumen.berkas', [$d->id, 'lihat']))->assertOk()->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('inline', $r->headers->get('Content-Disposition'));
        $this->assertStringContainsString('sandbox', $r->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('attachment', $this->get(route('web.mandiri.dokumen.berkas', [$d->id, 'unduh']))->headers->get('Content-Disposition'));
    }

    public function test_validasi_jenis_file_ukuran_dan_batas(): void
    {
        $this->masuk($this->akun);
        $this->unggah(['nama' => '', 'jenis' => 'Bukan jenis', 'berkas' => null])->assertSessionHasErrors(['nama', 'jenis', 'berkas']);
        // Isi file diperiksa, bukan ekstensinya (berkas sungguhan, bukan tiruan yang menebak dari nama)
        $tmp = tempnam(sys_get_temp_dir(), 'dok');
        file_put_contents($tmp, '<?php echo 1;');
        $this->unggah(['berkas' => new UploadedFile($tmp, 'skrip.pdf', 'application/pdf', null, true)])->assertSessionHasErrors('berkas');
        @unlink($tmp);
        $this->unggah(['berkas' => UploadedFile::fake()->create('a.html', 5, 'text/html')])->assertSessionHasErrors('berkas');
        $this->unggah(['berkas' => UploadedFile::fake()->create('besar.pdf', DokumenWarga::MAKS_KB + 1, 'application/pdf')])->assertSessionHasErrors('berkas');
        $this->assertSame(0, DokumenWarga::count());

        for ($i = 0; $i < DokumenWarga::MAKS_PER_AKUN; $i++) {
            DokumenWarga::create(['warga_akun_id' => $this->akun->id, 'nama' => "D{$i}", 'jenis' => 'Lainnya', 'berkas' => "x/{$i}", 'mime' => 'application/pdf', 'ukuran' => 1]);
        }
        $this->unggah()->assertSessionHasErrors('berkas');
    }

    public function test_dokumen_untuk_keluarga_tampil_di_akun_satu_kk_saja(): void
    {
        $this->masuk($this->akun);
        $this->unggah(['nama' => 'KK Keluarga', 'jenis' => 'Kartu Keluarga', 'untuk_keluarga' => '1']);
        $this->unggah(['nama' => 'Ijazah Pribadi', 'jenis' => 'Ijazah']);
        [$kk, $ijazah] = DokumenWarga::orderBy('id')->get()->all();
        $this->get(route('web.mandiri.dokumen'))->assertSee('Dibagikan ke anggota KK');

        $this->masuk($this->keluarga);
        $this->get(route('web.mandiri.dokumen'))->assertOk()->assertSee('KK Keluarga')->assertSee('Dari Siti Aminah (anggota KK)')->assertDontSee('Ijazah Pribadi')
            ->assertDontSee('is-hapus', false);
        $this->get(route('web.mandiri.dokumen.berkas', [$kk->id, 'lihat']))->assertOk();
        $this->get(route('web.mandiri.dokumen.berkas', [$ijazah->id, 'lihat']))->assertNotFound();
        $this->delete(route('web.mandiri.dokumen.hapus', $kk->id))->assertNotFound();

        $this->masuk($this->lain);
        $this->get(route('web.mandiri.dokumen'))->assertDontSee('KK Keluarga');
        $this->get(route('web.mandiri.dokumen.berkas', [$kk->id, 'unduh']))->assertNotFound();

        // Pindah KK: tidak lagi melihat dokumen keluarga lama
        Penduduk::where('nik', $this->keluarga->nik)->update(['no_kk' => '3203010101109999']);
        $this->masuk($this->keluarga);
        $this->get(route('web.mandiri.dokumen.berkas', [$kk->id, 'lihat']))->assertNotFound();
    }

    public function test_hapus_menghapus_berkas(): void
    {
        $this->masuk($this->akun);
        $this->unggah();
        $d = DokumenWarga::sole();
        $this->delete(route('web.mandiri.dokumen.hapus', $d->id))->assertRedirect(route('web.mandiri.dokumen'));
        $this->assertSame(0, DokumenWarga::count());
        Storage::disk('local')->assertMissing($d->berkas);
    }

    public function test_lampirkan_ke_permohonan_dan_petugas_membukanya(): void
    {
        $this->masuk($this->akun);
        $this->unggah(['nama' => 'KTP Siti']);
        $d = DokumenWarga::sole();
        $p = PermohonanSurat::create(['warga_akun_id' => $this->akun->id, 'penduduk_id' => $this->akun->penduduk_id, 'sumber' => 'Online',
            'nama_surat' => 'Keterangan Usaha', 'nama_pemohon' => 'Siti Aminah', 'keperluan' => 'x', 'tanggal_kirim' => now(),
            'status' => PermohonanSurat::BELUM_LENGKAP, 'catatan' => 'Lampirkan KTP']);
        $p->forceFill(['updated_at' => now()->subMinute()])->saveQuietly();

        $this->get(route('web.mandiri.surat.saya'))->assertOk()->assertSee('Petugas meminta dokumen?')->assertSee('KTP Siti');
        $this->post(route('web.mandiri.dokumen.lampirkan', $p->id), ['dokumen' => [$d->id]])
            ->assertRedirect(route('web.mandiri.surat.saya').'#permohonan-'.$p->id)->assertSessionHas('sukses');
        $this->assertSame([$d->id], $p->lampiran()->pluck('dokumen_warga.id')->all());
        $this->get(route('web.mandiri.surat.saya'))->assertSee('Lampiran terkirim ke petugas')->assertSee('Semua dokumen Anda sudah dilampirkan');

        // Dokumen yang masih dilampirkan pada permohonan berjalan tidak bisa dihapus
        $this->delete(route('web.mandiri.dokumen.hapus', $d->id))->assertSessionHas('gagal');
        $this->assertSame(1, DokumenWarga::count());

        // Petugas: notifikasi, tautan di daftar, dan berkasnya
        $n = Notifikasi::untuk($this->admin)->first(fn ($x) => str_contains((string) $x['teks'], 'melampirkan dokumen'));
        $this->assertNotNull($n);
        $this->get(route('permohonan-surat.index'))->assertOk()->assertSee('Lampiran warga')->assertSee(route('permohonan-surat.lampiran', [$p, $d->id]));
        $this->get(route('permohonan-surat.lampiran', [$p, $d->id]))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        // Petugas hanya bisa membuka dokumen yang dilampirkan pada permohonan itu
        $lainDok = DokumenWarga::create(['warga_akun_id' => $this->akun->id, 'nama' => 'Rahasia', 'jenis' => 'Lainnya', 'berkas' => 'x/y', 'mime' => 'application/pdf', 'ukuran' => 1]);
        $this->get(route('permohonan-surat.lampiran', [$p, $lainDok->id]))->assertNotFound();
        $this->actingAs($this->buatPengguna($this->buatPeran('Operator Lain', ['penduduk' => ['lihat']])));
        $this->get(route('permohonan-surat.lampiran', [$p, $d->id]))->assertForbidden();
    }

    public function test_lampiran_ditolak_untuk_dokumen_atau_permohonan_orang_lain_dan_yang_sudah_diproses(): void
    {
        $milikLain = DokumenWarga::create(['warga_akun_id' => $this->lain->id, 'nama' => 'X', 'jenis' => 'KTP', 'berkas' => 'a/b', 'mime' => 'application/pdf', 'ukuran' => 1]);
        $milikSaya = DokumenWarga::create(['warga_akun_id' => $this->akun->id, 'nama' => 'Y', 'jenis' => 'KTP', 'berkas' => 'a/c', 'mime' => 'application/pdf', 'ukuran' => 1]);
        $buat = fn (WargaAkun $a, string $status) => PermohonanSurat::create(['warga_akun_id' => $a->id, 'penduduk_id' => $a->penduduk_id, 'sumber' => 'Online',
            'nama_surat' => 'S', 'nama_pemohon' => $a->nama, 'keperluan' => 'x', 'tanggal_kirim' => now(), 'status' => $status]);
        $punyaSaya = $buat($this->akun, PermohonanSurat::DIPERIKSA);
        $punyaLain = $buat($this->lain, PermohonanSurat::DIPERIKSA);
        $selesai = $buat($this->akun, PermohonanSurat::SIAP_DIAMBIL);

        $this->masuk($this->akun);
        $this->post(route('web.mandiri.dokumen.lampirkan', $punyaSaya->id), ['dokumen' => [$milikLain->id]])->assertNotFound();
        $this->post(route('web.mandiri.dokumen.lampirkan', $punyaLain->id), ['dokumen' => [$milikSaya->id]])->assertNotFound();
        $this->post(route('web.mandiri.dokumen.lampirkan', $selesai->id), ['dokumen' => [$milikSaya->id]])->assertSessionHas('gagal');
        $this->assertSame(0, \DB::table('permohonan_lampiran')->count());
    }

    public function test_tamu_dan_akun_belum_aktif_tidak_bisa_mengakses(): void
    {
        $this->get(route('web.mandiri.dokumen'))->assertRedirect();
        $this->post(route('web.mandiri.dokumen.simpan'), ['nama' => 'a', 'jenis' => 'KTP', 'berkas' => $this->pdf()])->assertRedirect();
        $this->assertSame(0, DokumenWarga::count());
    }
}
