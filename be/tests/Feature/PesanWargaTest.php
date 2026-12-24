<?php

namespace Tests\Feature;

use App\Contracts\PengirimPesan;
use App\Models\Penduduk;
use App\Models\Pesan;
use App\Models\WargaAkun;
use App\Support\Notifikasi;
use Database\Seeders\IdentitasDesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/** Modul Pesan: warga menulis & membalas, petugas membaca & membalas dari panel admin. */
class PesanWargaTest extends TestCase
{
    use RefreshDatabase;

    private WargaAkun $akun;

    private WargaAkun $akunLain;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(IdentitasDesaSeeder::class);
        $this->akun = $this->buatAkun('Siti Aminah', '3203015708900002', '08123456789');
        $this->akunLain = $this->buatAkun('Budi Tetangga', '3203010101900009', '08129999999');
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    private function buatAkun(string $nama, string $nik, string $hp): WargaAkun
    {
        Penduduk::create(['nama' => $nama, 'nik' => $nik, 'no_kk' => substr($nik, 0, 15).'1', 'tempat_lahir' => 'Cianjur', 'tanggal_lahir' => '1990-01-01']);
        $a = (new WargaAkun)->forceFill(['nik' => $nik, 'nama_pendaftar' => $nama, 'tempat_lahir' => 'Cianjur', 'tanggal_lahir' => '1990-01-01',
            'no_hp' => $hp, 'diminta_at' => now(), 'sandi' => 'x']);
        $a->selesaikanPendaftaran();

        return $a->fresh();
    }

    private function masuk(?WargaAkun $a = null): void
    {
        $a = ($a ?? $this->akun)->fresh();
        Auth::guard('warga')->login($a);
        session(['mandiri.masuk' => ['aktif' => now()->getTimestamp(), 'sidik' => $a->sidikSandi()]]);
    }

    private function pesanWarga(?WargaAkun $a = null, string $subjek = 'Syarat SKCK'): Pesan
    {
        return Pesan::create(['warga_akun_id' => ($a ?? $this->akun)->id, 'dari' => Pesan::WARGA, 'subjek' => $subjek, 'isi' => 'Apa saja syaratnya?']);
    }

    private function balasPetugas(Pesan $akar, string $isi = 'Bawa KTP dan KK.'): Pesan
    {
        return Pesan::create(['warga_akun_id' => $akar->warga_akun_id, 'utas_id' => $akar->id, 'dari' => Pesan::PETUGAS,
            'user_id' => $this->admin->id, 'subjek' => $akar->subjek, 'isi' => $isi]);
    }

    public function test_warga_menulis_pesan_dan_melihatnya_di_terkirim(): void
    {
        $this->masuk();
        $this->get(route('web.mandiri.pesan.tulis'))->assertOk()
            ->assertSee('Contoh: Pertanyaan syarat SKCK')->assertSee('Kirim pesan');

        $r = $this->post(route('web.mandiri.pesan.kirim'), ['subjek' => '  Syarat   SKCK ', 'isi' => "Baris satu\r\nBaris dua"]);
        $p = Pesan::sole();
        $r->assertRedirect(route('web.mandiri.pesan.lihat', $p->id))->assertSessionHas('sukses');
        $this->assertSame(['Syarat SKCK', "Baris satu\nBaris dua", Pesan::WARGA, $this->akun->id, null],
            [$p->subjek, $p->isi, $p->dari, $p->warga_akun_id, $p->utas_id]);

        $this->get(route('web.mandiri.pesan.lihat', $p->id))->assertOk()->assertSee('Baris satu<br />', false)->assertSee('Menunggu balasan petugas');
        $this->get(route('web.mandiri.pesan', ['tab' => 'terkirim']))->assertOk()->assertSee('Syarat SKCK')->assertSee('Terkirim');
        $this->get(route('web.mandiri.pesan'))->assertOk()->assertDontSee('Syarat SKCK')->assertSee('Belum ada pesan dari petugas');
    }

    public function test_validasi_dan_batas_harian(): void
    {
        $this->masuk();
        $this->post(route('web.mandiri.pesan.kirim'), ['subjek' => ' ', 'isi' => ''])->assertSessionHasErrors(['subjek', 'isi']);
        $this->post(route('web.mandiri.pesan.kirim'), ['subjek' => str_repeat('a', 101), 'isi' => 'x'])->assertSessionHasErrors('subjek');

        for ($i = 0; $i < Pesan::MAKS_WARGA_SEHARI; $i++) {
            $this->pesanWarga();
        }
        $this->post(route('web.mandiri.pesan.kirim'), ['subjek' => 'Lagi', 'isi' => 'x'])->assertSessionHasErrors('isi');
        $this->assertSame(Pesan::MAKS_WARGA_SEHARI, Pesan::count());
        // Membalas percakapan yang sudah ada tetap boleh
        $this->post(route('web.mandiri.pesan.balas', Pesan::first()->id), ['isi' => 'Tambahan'])->assertSessionHasNoErrors();
    }

    public function test_warga_hanya_bisa_membuka_dan_membalas_pesannya_sendiri(): void
    {
        $milikLain = $this->pesanWarga($this->akunLain, 'Rahasia tetangga');
        $this->masuk();
        $this->get(route('web.mandiri.pesan.lihat', $milikLain->id))->assertNotFound();
        $this->post(route('web.mandiri.pesan.balas', $milikLain->id), ['isi' => 'Iseng'])->assertNotFound();
        $this->get(route('web.mandiri.pesan', ['tab' => 'terkirim']))->assertDontSee('Rahasia tetangga');
        $this->assertSame(1, Pesan::count());
    }

    public function test_akun_belum_aktif_atau_tamu_tidak_bisa_membuka_pesan(): void
    {
        $this->get(route('web.mandiri.pesan'))->assertRedirect();
        $this->akun->forceFill(['status' => WargaAkun::DIBLOKIR])->save();
        $this->post(route('web.mandiri.pesan.kirim'), ['subjek' => 'a', 'isi' => 'b'])->assertRedirect();
        $this->assertSame(0, Pesan::count());
    }

    public function test_balasan_petugas_masuk_kotak_masuk_dan_ditandai_dibaca_saat_dibuka(): void
    {
        $akar = $this->pesanWarga();
        $balas = $this->balasPetugas($akar);
        $this->masuk();

        $this->get(route('web.mandiri.beranda'))->assertSee('Balasan petugas: Syarat SKCK');
        $this->get(route('web.mandiri.pesan'))->assertOk()
            ->assertSee('Re: Syarat SKCK')->assertSee('Baru')->assertSee('ws-sisi__lencana', false)
            ->assertSee($balas->created_at->translatedFormat('d F Y H:i:s'));

        $this->get(route('web.mandiri.pesan.lihat', $balas->id))->assertOk()
            ->assertSeeInOrder(['Apa saja syaratnya?', 'Petugas Desa', 'Bawa KTP dan KK.'])->assertDontSee('Menunggu balasan petugas');
        $this->assertNotNull($balas->fresh()->dibaca_at);
        $this->assertNull($akar->fresh()->dibaca_at, 'Pesan warga sendiri tidak ikut ditandai oleh warga');

        $this->get(route('web.mandiri.pesan'))->assertSee('Dibaca')->assertDontSee('ws-sisi__lencana', false);
    }

    public function test_warga_membalas_masuk_ke_utas_yang_sama(): void
    {
        $akar = $this->pesanWarga();
        $balas = $this->balasPetugas($akar);
        $this->masuk();
        // Membalas dari id balasan petugas tetap tercatat pada pesan pertama
        $r = $this->post(route('web.mandiri.pesan.balas', $balas->id), ['isi' => 'Terima kasih']);
        $baru = Pesan::latest('id')->first();
        $r->assertRedirect(route('web.mandiri.pesan.lihat', $akar->id).'#pesan-'.$baru->id);
        $this->assertSame([$akar->id, 'Syarat SKCK', Pesan::WARGA], [$baru->utas_id, $baru->subjek, $baru->dari]);
    }

    public function test_admin_melihat_daftar_membuka_dan_membalas(): void
    {
        $akar = $this->pesanWarga();
        $this->pesanWarga($this->akunLain, 'Jadwal posyandu');

        $this->get(route('pesan-warga.index'))->assertOk()
            ->assertSee('Syarat SKCK')->assertSee('Jadwal posyandu')->assertSee('Belum dibaca (2)')->assertSee('Pesan Warga');
        $this->get(route('pesan-warga.index', ['q' => 'Budi']))->assertSee('Jadwal posyandu')->assertDontSee(route('pesan-warga.show', $akar->id).'"', false);

        $this->get(route('pesan-warga.show', $akar->id))->assertOk()->assertSee('Apa saja syaratnya?')->assertSee('Kirim Balasan');
        $this->assertNotNull($akar->fresh()->dibaca_at);
        $this->get(route('pesan-warga.index'))->assertSee('Belum dibaca (1)')->assertDontSee('Syarat SKCK');
        $this->get(route('pesan-warga.index', ['filter' => 'semua']))->assertSee('Syarat SKCK')->assertSee('Perlu dibalas');

        $this->mock(PengirimPesan::class, function ($m) {
            $m->shouldReceive('kirimNotifikasi')->once()->withArgs(fn ($hp, $teks) => $hp === '08123456789' && str_contains($teks, 'Syarat SKCK'));
            $m->shouldIgnoreMissing();
        });
        $this->post(route('pesan-warga.balas', $akar->id), ['isi' => ''])->assertSessionHasErrors('isi');
        $r = $this->post(route('pesan-warga.balas', $akar->id), ['isi' => 'Bawa KTP.']);
        $b = Pesan::latest('id')->first();
        $r->assertRedirect(route('pesan-warga.show', $akar->id).'#pesan-'.$b->id);
        $this->assertSame([Pesan::PETUGAS, $akar->id, $this->admin->id, $this->akun->id], [$b->dari, $b->utas_id, $b->user_id, $b->warga_akun_id]);
        $this->get(route('pesan-warga.index', ['filter' => 'semua']))->assertSee('Sudah dibalas');

        // Membuka id balasan diarahkan ke pesan pertama
        $this->get(route('pesan-warga.show', $b->id))->assertRedirect(route('pesan-warga.show', $akar->id));
    }

    public function test_peran_lihat_saja_tidak_bisa_membalas_dan_tidak_menandai_dibaca(): void
    {
        $akar = $this->pesanWarga();
        $this->actingAs($this->buatPengguna($this->buatPeran('Tamu Uji', ['pesan_warga' => ['lihat']])));
        $this->get(route('pesan-warga.show', $akar->id))->assertOk()->assertSee('Anda hanya bisa membaca')->assertDontSee('Kirim Balasan');
        $this->assertNull($akar->fresh()->dibaca_at);
        $this->post(route('pesan-warga.balas', $akar->id), ['isi' => 'x'])->assertForbidden();

        $this->actingAs($this->buatPengguna($this->buatPeran('Operator Lain', ['penduduk' => ['lihat']])));
        $this->get(route('pesan-warga.index'))->assertForbidden();
    }

    public function test_notifikasi_admin_untuk_pesan_warga_belum_dibaca(): void
    {
        $akar = $this->pesanWarga();
        $n = Notifikasi::untuk($this->admin)->firstWhere('jenis', 'Pesan Warga');
        $this->assertNotNull($n);
        $this->assertStringContainsString('Syarat SKCK', (string) $n['teks']);
        $this->assertSame(route('pesan-warga.show', $akar->id).'#pesan-'.$akar->id, $n['url']);

        $akar->forceFill(['dibaca_at' => now()])->save();
        $this->assertNull(Notifikasi::untuk($this->admin)->firstWhere('jenis', 'Pesan Warga'));
    }

    public function test_izin_pesan_diturunkan_dari_izin_pengaduan(): void
    {
        $this->assertSame(['lihat', 'tambah'], \App\Models\HakAkses::denganIzinPesan(['pengaduan' => ['lihat', 'ubah']])['pesan_warga']);
        $this->assertSame(['lihat'], \App\Models\HakAkses::denganIzinPesan(['pengaduan' => ['lihat']])['pesan_warga']);
        $this->assertArrayNotHasKey('pesan_warga', \App\Models\HakAkses::denganIzinPesan(['penduduk' => ['lihat']]));
    }
}
