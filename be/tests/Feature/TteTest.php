<?php

namespace Tests\Feature;

use App\Models\HakAkses;
use App\Models\Jabatan;
use App\Models\JenisSurat;
use App\Models\PemerintahDesa;
use App\Models\PengaturanSurat;
use App\Models\PermohonanSurat;
use App\Models\Surat;
use App\Models\TteDokumen;
use App\Models\TtePejabat;
use Database\Seeders\IdentitasDesaSeeder;
use Database\Seeders\JenisSuratSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Tanda Tangan Elektronik: TTE Web Desa, TTE BSrE, PIN per pejabat, verifikasi publik. */
class TteTest extends TestCase
{
    use RefreshDatabase;

    private PemerintahDesa $kades;

    private Surat $surat;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        Storage::fake(Surat::DISK);
        $this->seed([ReferensiSeeder::class, IdentitasDesaSeeder::class, JenisSuratSeeder::class]);

        $jab = Jabatan::create(['urutan' => 1, 'nama' => 'Kepala Desa', 'kode' => PemerintahDesa::KODE_KADES, 'status' => 'Aktif']);
        $this->kades = PemerintahDesa::create([
            'urutan' => 1, 'jabatan_id' => $jab->id, 'nama' => 'Sudirman', 'gelar_depan' => 'H.', 'gelar_belakang' => 'S.Sos',
            'jenis_kelamin' => 'L', 'status_pegawai' => 'Aktif', 'nip' => '197001012000011001', 'nik' => '7302010101700001',
        ]);
        $jenis = JenisSurat::where('nama', 'Surat Keterangan Domisili')->firstOrFail();
        $this->surat = Surat::create([
            'jenis_surat_id' => $jenis->id, 'nama_surat' => $jenis->nama, 'no_surat' => 'S-09/001/DS/2026',
            'tahun' => 2026, 'nomor_urut' => 1, 'nik_pemohon' => '3203010101900002', 'nama_pemohon' => 'Siti Aminah',
            'tanggal' => '2026-07-20', 'status' => 'Selesai', 'isi_html' => '<p>Isi surat domisili</p>',
            'penandatangan' => $this->kades->nama_lengkap, 'jabatan_penandatangan' => 'Kepala Desa',
        ]);
        $this->aktifkanTte(true);
    }

    private function aktifkanTte(bool $aktif): void
    {
        $p = PengaturanSurat::query()->first() ?? PengaturanSurat::standar();
        $p->forceFill(['tte_aktif' => $aktif])->save();
    }

    private function aturPin(string $pin = 'Rahasia#482915'): TtePejabat
    {
        $a = TtePejabat::untuk($this->kades);
        $a->aturPin($pin);

        return $a;
    }

    private function tandatangani(array $data = []): \Illuminate\Testing\TestResponse
    {
        return $this->post(route('surat.tte', $this->surat), $data + ['jenis' => 'web', 'passphrase_tte' => 'Rahasia#482915']);
    }

    public function test_atur_dan_ganti_pin_pejabat(): void
    {
        $this->get(route('pengaturan-surat.edit', ['tab' => 'tte']))->assertOk()->assertSee('Aktifkan TTE Web Desa')->assertSee('H. Sudirman, S.Sos')->assertSee('Belum diatur');

        $this->put(route('pengaturan-surat.tte.pin', $this->kades), ['passphrase_tte' => '123', 'passphrase_tte_confirmation' => '123'])->assertSessionHasErrors('passphrase_tte');
        $this->put(route('pengaturan-surat.tte.pin', $this->kades), ['passphrase_tte' => '123456', 'passphrase_tte_confirmation' => '123456'])->assertSessionHasErrors('passphrase_tte');
        $this->put(route('pengaturan-surat.tte.pin', $this->kades), ['passphrase_tte' => 'Rahasia#482915', 'passphrase_tte_confirmation' => 'Rahasia#482915'])->assertSessionHas('sukses');

        $a = TtePejabat::untuk($this->kades);
        $this->assertTrue($a->punyaPin());
        $this->assertNotSame('Rahasia#482915', $a->pin_hash);   // tersimpan sebagai hash

        // ganti PIN wajib PIN lama yang benar
        $this->put(route('pengaturan-surat.tte.pin', $this->kades), ['passphrase_tte' => 'Rahasia#730264', 'passphrase_tte_confirmation' => 'Rahasia#730264'])->assertSessionHasErrors('passphrase_lama');
        $this->put(route('pengaturan-surat.tte.pin', $this->kades), ['passphrase_lama' => '000001', 'passphrase_tte' => 'Rahasia#730264', 'passphrase_tte_confirmation' => 'Rahasia#730264'])->assertSessionHasErrors('passphrase_lama');
        $this->put(route('pengaturan-surat.tte.pin', $this->kades), ['passphrase_lama' => 'Rahasia#482915', 'passphrase_tte' => 'Rahasia#730264', 'passphrase_tte_confirmation' => 'Rahasia#730264'])->assertSessionHas('sukses');
        $this->assertTrue($a->fresh()->cocokPin('Rahasia#730264'));
    }

    public function test_pin_dan_passphrase_tidak_tersimpan_di_session(): void
    {
        $this->put(route('pengaturan-surat.tte.pin', $this->kades), ['passphrase_tte' => '123', 'passphrase_tte_confirmation' => '123', 'bagian' => 'tte'])
            ->assertSessionHasErrors('passphrase_tte');
        $this->assertSame('tte', session()->getOldInput('bagian'));
        $this->assertNull(session()->getOldInput('passphrase_tte'));
        $this->assertNull(session()->getOldInput('passphrase_tte_confirmation'));

        $this->post(route('surat.tte', $this->surat), ['jenis' => 'ngawur', 'passphrase_tte' => 'Rahasia#482915', 'passphrase' => 'rahasia-bsre'])
            ->assertSessionHasErrors('jenis');
        $this->assertNull(session()->getOldInput('passphrase_tte'));
        $this->assertNull(session()->getOldInput('passphrase'));
    }

    public function test_passphrase_harus_kombinasi_huruf_angka_karakter(): void
    {
        foreach (['482915', 'semuahuruf!', 'TanpaKarakter1', 'tanpabesar#1', 'Ab#1'] as $lemah) {
            $this->put(route('pengaturan-surat.tte.pin', $this->kades), ['passphrase_tte' => $lemah, 'passphrase_tte_confirmation' => $lemah])
                ->assertSessionHasErrors('passphrase_tte');
        }
        $this->assertFalse(TtePejabat::untuk($this->kades)->punyaPin());
    }

    public function test_pin_lama_tidak_bisa_menandatangani_sebelum_diganti(): void
    {
        $this->aturPin('482913')->forceFill(['wajib_ganti' => true])->save();
        $this->tandatangani(['passphrase_tte' => '482913'])->assertSessionHasErrors('passphrase_tte');
        $this->assertSame(0, TteDokumen::count());

        $this->put(route('pengaturan-surat.tte.pin', $this->kades), ['passphrase_lama' => '482913', 'passphrase_tte' => 'Baru#2026ok', 'passphrase_tte_confirmation' => 'Baru#2026ok'])
            ->assertSessionHas('sukses');
        $this->tandatangani(['passphrase_tte' => 'Baru#2026ok'])->assertSessionHas('sukses');
    }

    public function test_penanda_tangan_hanya_kades_dan_sekdes(): void
    {
        $sekJab = Jabatan::create(['urutan' => 2, 'nama' => 'Sekretaris Desa', 'kode' => PemerintahDesa::KODE_SEKDES, 'status' => 'Aktif']);
        $sekdes = PemerintahDesa::create(['urutan' => 2, 'jabatan_id' => $sekJab->id, 'nama' => 'Ujang Sekdes', 'jenis_kelamin' => 'L', 'status_pegawai' => 'Aktif']);
        $kaurJab = Jabatan::create(['urutan' => 3, 'nama' => 'Kaur Keuangan', 'kode' => 'KAUR-KEU', 'status' => 'Aktif']);
        $kaur = PemerintahDesa::create(['urutan' => 3, 'jabatan_id' => $kaurJab->id, 'nama' => 'Siti Kaur', 'jenis_kelamin' => 'P', 'status_pegawai' => 'Aktif']);

        $this->get(route('pengaturan-surat.edit', ['tab' => 'tte']))->assertOk()
            ->assertSee('H. Sudirman, S.Sos')->assertSee('Ujang Sekdes')->assertDontSee('Siti Kaur');
        $this->put(route('pengaturan-surat.tte.pin', $sekdes), ['passphrase_tte' => 'Rahasia#482915', 'passphrase_tte_confirmation' => 'Rahasia#482915', 'bagian' => 'tte'])->assertSessionHas('sukses');
        $this->put(route('pengaturan-surat.tte.pin', $kaur), ['passphrase_tte' => 'Rahasia#482915', 'passphrase_tte_confirmation' => 'Rahasia#482915'])->assertNotFound();
        $this->put(route('pengaturan-surat.tte.bsre', $kaur), ['bsre_aktif' => '0'])->assertNotFound();

        // surat yang penanda tangannya bukan Kades/Sekdes tidak bisa di-TTE meski orangnya ada di Pemerintah Desa
        $this->surat->update(['penandatangan' => 'Siti Kaur']);
        $this->get(route('surat.show', $this->surat))->assertSee('bukan Kepala Desa/Sekretaris Desa');
        $this->surat->update(['penandatangan' => 'Ujang Sekdes']);
        $this->tandatangani()->assertSessionHas('sukses');
        $this->assertSame('Ujang Sekdes', TteDokumen::sole()->penandatangan);
    }

    public function test_surat_tanpa_pin_belum_bisa_ditandatangani(): void
    {
        $this->get(route('surat.show', $this->surat))->assertOk()->assertSee('belum memiliki passphrase TTE');
        $this->tandatangani()->assertSessionHasErrors('passphrase_tte');
        $this->assertSame(0, TteDokumen::count());
    }

    public function test_tte_web_membuat_pdf_ber_qr_dan_catatan_bertanda_tangan(): void
    {
        $this->aturPin();
        $this->get(route('surat.show', $this->surat))->assertOk()->assertSee('Tanda Tangani Elektronik');

        $this->tandatangani()->assertRedirect(route('surat.show', $this->surat))->assertSessionHas('sukses');

        $tte = TteDokumen::sole();
        $this->assertMatchesRegularExpression('/^TTE-[A-Z2-9]{4}-[A-Z2-9]{4}$/', $tte->kode);
        $this->assertSame([TteDokumen::WEB, TteDokumen::SAH, 'H. Sudirman, S.Sos', '197001012000011001'], [$tte->jenis, $tte->status, $tte->penandatangan, $tte->nip]);
        $this->assertTrue($tte->integritasCatatan());

        $surat = $this->surat->fresh();
        $this->assertSame($tte->file_pdf, $surat->file_pdf);
        $pdf = Storage::disk(Surat::DISK)->get($surat->file_pdf);
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertSame(hash('sha256', $pdf), $tte->hash_dokumen);

        // unduhan = PDF bertanda tangan; halaman surat menampilkan status
        $this->get(route('surat.pdf', $this->surat))->assertOk()->assertDownload();
        $this->get(route('surat.show', $this->surat))->assertSee($tte->kode)->assertSee('PDF ber-TTE');

        // sudah ber-TTE: tidak bisa ditandatangani dua kali, PDF tidak bisa diganti unggahan
        $this->tandatangani()->assertSessionHasErrors('passphrase_tte');
        $this->post(route('surat.pdf.unggah', $this->surat), ['file_pdf' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('file_pdf');
    }

    public function test_pin_salah_dihitung_dan_dikunci(): void
    {
        $this->aturPin();
        $this->tandatangani(['passphrase_tte' => '111222'])->assertSessionHasErrors(['passphrase_tte' => 'Passphrase salah. Sisa percobaan: 4.']);
        foreach (range(1, 4) as $_) {
            $this->tandatangani(['passphrase_tte' => '111222']);
        }
        $a = TtePejabat::untuk($this->kades);
        $this->assertTrue($a->terkunci());
        // PIN benar pun ditolak selama terkunci
        $this->tandatangani()->assertSessionHasErrors('passphrase_tte');
        $this->assertSame(0, TteDokumen::count());

        $this->travel(TtePejabat::MENIT_KUNCI + 1)->minutes();
        $this->tandatangani()->assertSessionHas('sukses');
    }

    public function test_tte_memajukan_permohonan_menunggu_tandatangan(): void
    {
        $this->aturPin();
        $p = PermohonanSurat::create([
            'jenis_surat_id' => $this->surat->jenis_surat_id, 'surat_id' => $this->surat->id, 'sumber' => 'Online',
            'nama_surat' => $this->surat->nama_surat, 'nama_pemohon' => 'Siti Aminah', 'keperluan' => 'x',
            'tanggal_kirim' => now(), 'status' => PermohonanSurat::MENUNGGU_TTD,
        ]);
        $this->tandatangani()->assertSessionHas('sukses');
        $this->assertSame(PermohonanSurat::SIAP_DIAMBIL, $p->fresh()->status);
    }

    public function test_halaman_verifikasi_publik_dan_cocokkan_berkas(): void
    {
        $this->aturPin();
        $this->tandatangani();
        $tte = TteDokumen::sole();
        auth()->logout();

        $this->get(route('web.verifikasi'))->assertOk()->assertSee('Kode verifikasi');
        $this->get(route('web.verifikasi', ['kode' => strtolower($tte->kode)]))->assertRedirect(route('web.verifikasi.show', $tte->kode));

        $this->get($tte->url_verifikasi)->assertOk()
            ->assertSee('Tanda tangan elektronik SAH')
            ->assertSee('S-09/001/DS/2026')
            ->assertSee('H. Sudirman, S.Sos')
            ->assertSee('S*** A****')               // nama pemohon disamarkan
            ->assertDontSee('Siti Aminah')
            ->assertDontSee('3203010101900002')      // NIK tidak pernah tampil
            ->assertSee($tte->hash_dokumen);

        $asli = Storage::disk(Surat::DISK)->get($tte->file_pdf);
        $this->post(route('web.verifikasi.cocokkan', $tte->kode), ['berkas' => UploadedFile::fake()->createWithContent('surat.pdf', $asli)])
            ->assertRedirect($tte->url_verifikasi)->assertSessionHas('hasil_cocok', true);
        $this->post(route('web.verifikasi.cocokkan', $tte->kode), ['berkas' => UploadedFile::fake()->createWithContent('surat.pdf', $asli.' ')])
            ->assertSessionHas('hasil_cocok', false);
        $this->get(route('web.verifikasi.show', 'TTE-ZZZZ-ZZZZ'))->assertOk()->assertSee('Kode tidak ditemukan');
    }

    public function test_catatan_yang_diubah_di_database_terdeteksi(): void
    {
        $this->aturPin();
        $this->tandatangani();
        $tte = TteDokumen::sole();
        DB::table('tte_dokumen')->where('id', $tte->id)->update(['nama_surat' => 'Surat Keterangan Usaha']);

        $this->assertFalse($tte->fresh()->integritasCatatan());
        $this->get($tte->url_verifikasi)->assertSee('Data TTE TIDAK VALID')->assertDontSee('Tanda tangan elektronik SAH');
    }

    public function test_cabut_tte_dan_tanda_tangani_ulang(): void
    {
        $this->aturPin();
        $this->tandatangani();
        $tte = TteDokumen::sole();

        $this->post(route('surat.tte.cabut', $tte), [])->assertSessionHasErrors('alasan');
        $this->post(route('surat.tte.cabut', $tte), ['alasan' => 'Salah alamat pemohon'])->assertSessionHas('sukses');

        $tte->refresh();
        $this->assertSame(TteDokumen::DICABUT, $tte->status);
        $this->assertNull($this->surat->fresh()->file_pdf);   // PDF ber-TTE dilepas dari surat
        $this->get($tte->url_verifikasi)->assertSee('DICABUT')->assertSee('Salah alamat pemohon');

        // bisa ditandatangani ulang dengan kode baru
        $this->tandatangani()->assertSessionHas('sukses');
        $this->assertSame(2, TteDokumen::count());
        $this->assertNotSame($tte->kode, TteDokumen::sah()->sole()->kode);
    }

    public function test_hapus_arsip_surat_mencabut_tte(): void
    {
        $this->aturPin();
        $this->tandatangani();
        $this->delete(route('surat.destroy', $this->surat))->assertSessionHas('sukses');

        $tte = TteDokumen::sole();
        $this->assertSame([TteDokumen::DICABUT, 'Arsip surat dihapus', null], [$tte->status, $tte->alasan_cabut, $tte->surat_id]);
    }

    public function test_tte_bsre_mengirim_pdf_ke_layanan_bsre(): void
    {
        config(['services.bsre.url' => 'https://esign.contoh.test', 'services.bsre.username' => 'desa', 'services.bsre.password' => 'rahasia']);
        $this->aturPin();

        // belum terdaftar BSrE → ditolak
        $this->tandatangani(['jenis' => 'bsre', 'passphrase' => 'x'])->assertSessionHasErrors('jenis');

        $this->put(route('pengaturan-surat.tte.bsre', $this->kades), ['bsre_aktif' => '1', 'bsre_nik' => '123'])->assertSessionHasErrors('bsre_nik');
        $this->put(route('pengaturan-surat.tte.bsre', $this->kades), ['bsre_aktif' => '1', 'bsre_nik' => '7302010101700001'])->assertSessionHas('sukses');

        Http::fake(['esign.contoh.test/*' => Http::response('%PDF-1.7 bertanda tangan BSrE', 200, ['Content-Type' => 'application/pdf', 'id_dokumen' => 'BSRE-77'])]);

        $this->tandatangani(['jenis' => 'bsre'])->assertSessionHasErrors('passphrase');   // passphrase wajib
        $this->tandatangani(['jenis' => 'bsre', 'passphrase' => 'Rahasia#1'])->assertSessionHas('sukses');

        Http::assertSent(fn ($r) => $r->url() === 'https://esign.contoh.test/api/sign/pdf' && $r->hasHeader('Authorization'));
        $tte = TteDokumen::sole();
        $this->assertSame([TteDokumen::BSRE, 'BSRE-77', null], [$tte->jenis, $tte->bsre_id, $tte->tanda_tangan]);
        $this->assertSame(hash('sha256', '%PDF-1.7 bertanda tangan BSrE'), $tte->hash_dokumen);
        $this->assertNull($tte->integritasCatatan());
        $this->assertStringNotContainsString('Rahasia#1', json_encode(TteDokumen::first()->toArray()).json_encode(TtePejabat::first()->toArray()));
    }

    public function test_bsre_menolak_ditampilkan_dan_tidak_menyimpan_apa_pun(): void
    {
        config(['services.bsre.url' => 'https://esign.contoh.test', 'services.bsre.username' => 'desa']);
        $this->aturPin();
        TtePejabat::untuk($this->kades)->forceFill(['bsre_aktif' => true, 'bsre_nik' => '7302010101700001'])->save();
        Http::fake(['*' => Http::response(['error' => 'Passphrase anda salah'], 400)]);

        $this->tandatangani(['jenis' => 'bsre', 'passphrase' => 'salah'])
            ->assertSessionHasErrors(['passphrase' => 'BSrE menolak penandatanganan: Passphrase anda salah.']);
        $this->assertSame(0, TteDokumen::count());
        $this->assertNull($this->surat->fresh()->file_pdf);
        $this->assertSame([], Storage::disk(Surat::DISK)->allFiles('surat-pdf'));
    }

    public function test_izin_tte_mengikuti_arsip_dan_pengaturan_surat(): void
    {
        $this->aturPin();
        $lihat = $this->buatPeran('Pelihat Arsip', ['surat_arsip' => ['lihat']]);
        $this->actingAs($this->buatPengguna($lihat));
        $this->get(route('surat.show', $this->surat))->assertOk()->assertDontSee('data-bs-target="#tteModal"', false);
        $this->tandatangani()->assertForbidden();
        $this->put(route('pengaturan-surat.tte.pin', $this->kades), ['passphrase_tte' => 'Rahasia#730264', 'passphrase_tte_confirmation' => 'Rahasia#730264'])->assertForbidden();

        $operator = $this->buatPeran('Operator Arsip', ['surat_arsip' => ['lihat', 'ubah']]);
        $this->actingAs($this->buatPengguna($operator));
        $this->get(route('surat.show', $this->surat))->assertSee('data-bs-target="#tteModal"', false);
        $this->tandatangani()->assertSessionHas('sukses');
        $this->post(route('surat.tte.cabut', TteDokumen::sole()), ['alasan' => 'x'])->assertForbidden();   // cabut = hapus

        $this->assertArrayNotHasKey('tte', HakAkses::daftarModul());   // tidak ada modul hak akses terpisah
    }

    public function test_tte_web_bisa_dinonaktifkan_di_pengaturan_umum_surat(): void
    {
        $this->aturPin();
        $this->put(route('pengaturan-surat.update'), ['bagian' => 'tte', 'tte_aktif' => '0'])
            ->assertRedirect(route('pengaturan-surat.edit', ['tab' => 'tte']))->assertSessionHas('sukses');
        $this->assertFalse(PengaturanSurat::ambil()->tte_aktif);

        $this->get(route('surat.show', $this->surat))->assertOk()->assertDontSee('Tanda Tangan Elektronik');
        $this->tandatangani()->assertSessionHasErrors('passphrase_tte');
        $this->assertSame(0, TteDokumen::count());

        $this->put(route('pengaturan-surat.update'), ['bagian' => 'tte', 'tte_aktif' => '1']);
        $this->assertTrue(PengaturanSurat::ambil()->tte_aktif);
        $this->tandatangani()->assertSessionHas('sukses');

        // nonaktif lagi: surat yang sudah ber-TTE tetap terverifikasi & tetap tampil di arsip
        $this->aktifkanTte(false);
        $this->get(TteDokumen::sole()->url_verifikasi)->assertSee('Tanda tangan elektronik SAH');
        $this->get(route('surat.show', $this->surat))->assertSee(TteDokumen::sole()->kode);
    }

    public function test_kode_isian_tte_di_template_surat(): void
    {
        $this->get(route('pengaturan-surat.edit', ['tab' => 'kode-isian']))->assertOk()->assertSee('[qr_tte]')->assertSee('[kode_tte]')->assertSee('[keterangan_tte]');
        // saat cetak (merge), kode TTE dibiarkan untuk diisi ketika ditandatangani
        $this->assertSame('<p>[qr_tte] [kode_tte]</p>', (new \App\Support\SuratMerge)->gabung('<p>[qr_tte] [kode_tte]</p>'));

        $this->surat->update(['isi_html' => '<p>Isi surat</p><div class="ttd">[qr_tte]<br>[kode_tte]<br>[keterangan_tte]</div>']);
        $this->get(route('surat.show', $this->surat))->assertOk()->assertDontSee('[qr_tte]')->assertDontSee('[kode_tte]');
        $this->get(route('surat.pdf', $this->surat))->assertOk();

        $this->aturPin();
        $this->tandatangani()->assertSessionHas('sukses');
        $tte = TteDokumen::sole();
        $this->get(route('surat.show', $this->surat))
            ->assertSee('<div class="ttd"><img src="data:image/png;base64,', false)
            ->assertSee('<br>'.$tte->kode.'<br>Ditandatangani secara elektronik oleh H. Sudirman, S.Sos</div>', false);

        // [qr_tte] di template → tidak ada kotak QR tambahan; tanpa [qr_tte] → kotak ditambahkan
        $svc = app(\App\Services\TteService::class);
        $html = fn (Surat $s) => view('surat.pdf', ['surat' => $s, 'isi' => '', 'tte' => \App\Support\Tte\IsianTte::ada($s->isi_html) ? null : $tte, 'qr' => 'x'])->render();
        $this->assertStringNotContainsString('class="tte"', $html($this->surat->fresh()));
        $this->assertStringContainsString('class="tte"', $html(new Surat(['isi_html' => '<p>tanpa kode</p>'])));
        $this->assertStringStartsWith('%PDF', $svc->renderPdf($this->surat->fresh(), $tte));
    }
}
