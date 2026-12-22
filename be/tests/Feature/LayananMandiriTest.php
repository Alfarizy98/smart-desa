<?php

namespace Tests\Feature;

use App\Http\Controllers\WebMandiriController;
use App\Models\HakAkses;
use App\Models\Penduduk;
use App\Models\PermohonanSurat;
use App\Models\WargaAkun;
use Database\Seeders\IdentitasDesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Akun warga Layanan Mandiri: daftar 3 langkah, OTP lewat admin, masuk NIK + PIN. */
class LayananMandiriTest extends TestCase
{
    use RefreshDatabase;

    protected bool $tanpaLogin = true;

    private const NIK = '3203015708900002';

    private const PIN = '274916';

    private Penduduk $warga;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(IdentitasDesaSeeder::class);
        $this->warga = Penduduk::create(['nama' => 'Siti Aminah', 'nik' => self::NIK, 'no_kk' => '3203010101100001',
            'jenis_kelamin' => 'P', 'tanggal_lahir' => '1990-08-17', 'telepon' => '0812-3456-789']);
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
    }

    private function data(array $ubah = []): array
    {
        return array_merge(['nama' => 'Siti Aminah', 'tanggal_lahir' => '1990-08-17', 'no_kk' => '3203010101100001', 'no_hp' => '0812 3456 789'], $ubah);
    }

    private function daftar(array $ubah = []): WargaAkun
    {
        $this->post(route('web.mandiri.daftar.nik'), ['nik' => self::NIK])->assertRedirect(route('web.mandiri.data'));
        $this->post(route('web.mandiri.daftar.data'), $this->data($ubah))->assertRedirect(route('web.mandiri.kode'));
        $this->post(route('web.mandiri.daftar.ajukan'))->assertRedirect(route('web.mandiri.aktivasi'));

        return WargaAkun::sole();
    }

    private function akunAktif(): WargaAkun
    {
        $a = new WargaAkun(['penduduk_id' => $this->warga->id, 'nama_pendaftar' => 'Siti Aminah', 'no_hp' => '08123456789', 'diminta_at' => now()]);
        $a->aktifkan(self::PIN);

        return $a;
    }

    private function masuk(string $pin = self::PIN, string $nik = self::NIK)
    {
        return $this->post(route('web.mandiri.masuk'), ['nik' => $nik, 'pin' => $pin]);
    }

    private function aktivasi(string $otp, string $pin = self::PIN)
    {
        return $this->post(route('web.mandiri.aktivasi.proses'), ['nik' => self::NIK, 'otp' => $otp, 'pin' => $pin, 'pin_confirmation' => $pin]);
    }

    private function salah(string $otp): string
    {
        return $otp === '111111' ? '222222' : '111111';
    }

    public function test_daftar_sampai_masuk(): void
    {
        foreach (['web.mandiri', 'web.mandiri.daftar', 'web.mandiri.aktivasi'] as $r) {
            $this->get(route($r))->assertOk();
        }
        // Langkah tidak bisa dilompati
        $this->get(route('web.mandiri.data'))->assertRedirect(route('web.mandiri.daftar'));
        $this->post(route('web.mandiri.daftar.ajukan'))->assertRedirect(route('web.mandiri.daftar'));

        $a = $this->daftar();
        $this->assertSame([WargaAkun::MENUNGGU, '08123456789', null], [$a->status, $a->no_hp, $a->pin]);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $a->otp);
        $this->assertStringNotContainsString($a->otp, DB::table('warga_akun')->value('otp'));   // terenkripsi
        $this->assertArrayNotHasKey('otp', $a->toArray());
        $this->get(route('web.mandiri.aktivasi'))->assertDontSee($a->otp);                       // tak bocor ke pendaftar
        $this->masuk()->assertSessionHasErrors('nik');                                            // belum aktif

        $this->aktivasi($a->otp)->assertRedirect(route('web.mandiri.beranda'));
        $a->refresh();
        $this->assertSame([WargaAkun::AKTIF, null], [$a->status, $a->otp]);
        $this->assertNotSame(self::PIN, $a->pin);
        $this->get(route('web.mandiri.beranda'))->assertOk()->assertSee('Siti Aminah')->assertDontSee(self::NIK);

        $this->post(route('web.mandiri.keluar'));
        $this->get(route('web.mandiri.beranda'))->assertRedirect(route('web.mandiri'));
        $this->masuk()->assertRedirect(route('web.mandiri.beranda'));
    }

    public function test_data_diri_tidak_cocok_pesan_seragam(): void
    {
        $coba = function (string $nik, array $ubah = []) {
            $this->post(route('web.mandiri.daftar.nik'), ['nik' => $nik])->assertRedirect(route('web.mandiri.data'));
            $this->post(route('web.mandiri.daftar.data'), $this->data($ubah))->assertSessionHas('gagal');

            return session('gagal');
        };
        $pesan = $coba('3203010101909999');
        $this->assertSame($pesan, $coba(self::NIK, ['no_kk' => '3203010101109999']));
        $this->assertSame($pesan, $coba(self::NIK, ['tanggal_lahir' => '1991-08-17']));
        $this->warga->update(['status_dasar' => 'mati']);
        $this->assertSame($pesan, $coba(self::NIK));
        $this->warga->update(['status_dasar' => 'hidup', 'tanggal_lahir' => now()->subYears(10)]);
        $this->assertStringContainsString('17 tahun', $coba(self::NIK, ['tanggal_lahir' => now()->subYears(10)->toDateString()]));
        $this->assertSame(0, WargaAkun::count());
    }

    public function test_akun_aktif_atau_diblokir_tidak_bisa_didaftarkan_ulang(): void
    {
        $a = $this->akunAktif();
        foreach ([WargaAkun::AKTIF, WargaAkun::DIBLOKIR] as $s) {
            $a->forceFill(['status' => $s])->save();
            $this->post(route('web.mandiri.daftar.nik'), ['nik' => self::NIK]);
            $this->post(route('web.mandiri.daftar.data'), $this->data(['no_hp' => '089999999999']))->assertRedirect(route('web.mandiri'));
        }
        $this->assertSame('08123456789', $a->fresh()->no_hp);
    }

    public function test_otp_hangus_kedaluwarsa_dan_pin_lemah(): void
    {
        $a = $this->daftar();
        $this->aktivasi($a->otp, '123456')->assertSessionHasErrors('pin');
        $this->assertSame(0, $a->fresh()->otp_gagal); // PIN lemah tidak menghabiskan jatah OTP

        for ($i = 0; $i < WargaAkun::MAKS_OTP_GAGAL; $i++) {
            $this->aktivasi($this->salah($a->otp))->assertSessionHasErrors('otp');
        }
        $this->aktivasi($a->otp)->assertSessionHasErrors('otp'); // benar pun ditolak: hangus

        $a->fresh()->buatOtp();
        $a->refresh();
        $this->travel(WargaAkun::OTP_JAM + 1)->hours();
        $this->aktivasi($a->otp)->assertSessionHasErrors('otp');
        $this->assertSame(WargaAkun::MENUNGGU, $a->fresh()->status);
    }

    public function test_kode_ke_5_masih_bisa_benar(): void
    {
        $a = $this->daftar();
        for ($i = 0; $i < WargaAkun::MAKS_OTP_GAGAL - 1; $i++) {
            $this->aktivasi($this->salah($a->otp));
        }
        $this->aktivasi($a->otp)->assertRedirect(route('web.mandiri.beranda'));
    }

    public function test_pin_lemah(): void
    {
        foreach (['000000', '121212', '123123', '345678', '987654', '170890', '900817', '570890'] as $p) {
            $this->assertTrue((bool) WebMandiriController::pinLemah($p, self::NIK), $p);
        }
        $this->assertFalse((bool) WebMandiriController::pinLemah(self::PIN, self::NIK));
    }

    public function test_penguncian_masuk(): void
    {
        $a = $this->akunAktif();
        $pesan = [];
        foreach ([self::NIK, '3203010101909999'] as $nik) { // terdaftar & tidak: pesan harus sama
            for ($i = 0; $i < 6; $i++) {
                $this->masuk('111222', $nik)->assertSessionHasErrors('nik');
                $pesan[$nik][] = session('errors')->first('nik');
            }
        }
        $this->assertSame(...array_values($pesan));
        $this->assertStringContainsString('Terlalu banyak', $pesan[self::NIK][5]);
        $this->masuk()->assertSessionHasErrors('nik');

        $this->travel(16)->minutes();
        for ($i = 0; $i < 5; $i++) {
            $this->masuk('111222');
        }
        $this->assertTrue($a->fresh()->pinTerkunci());
        $this->travel(16)->minutes();
        $this->masuk()->assertSessionHasErrors('nik'); // PIN benar pun ditolak sampai dibuat ulang

        $a->fresh()->buatOtp();
        $this->aktivasi($a->fresh()->otp, '835207')->assertRedirect(route('web.mandiri.beranda'));
    }

    public function test_sesi_berakhir_bila_diam_diblokir_pindah_atau_pin_diganti(): void
    {
        $a = $this->akunAktif();
        $akhiri = [
            fn () => $this->travel(16)->minutes(),
            fn () => $a->fresh()->forceFill(['status' => WargaAkun::DIBLOKIR])->save(),
            fn () => $this->warga->fresh()->update(['status_dasar' => 'pindah']),
            fn () => $a->fresh()->aktifkan('835207'),
        ];
        foreach ($akhiri as $i => $f) {
            $this->warga->fresh()->update(['status_dasar' => 'hidup']);
            $a->fresh()->aktifkan(self::PIN);
            $this->masuk()->assertRedirect(route('web.mandiri.beranda'));
            Auth::forgetGuards();
            $this->get(route('web.mandiri.beranda'))->assertOk();
            $f();
            Auth::forgetGuards();
            $this->get(route('web.mandiri.beranda'))->assertRedirect(route('web.mandiri'));
            $this->assertFalse(Auth::guard('warga')->check(), "kasus {$i}");
        }
    }

    public function test_warga_tidak_bisa_masuk_admin_dan_hanya_melihat_permohonannya(): void
    {
        $this->akunAktif();
        $lain = Penduduk::create(['nama' => 'Budi', 'nik' => '3203010101900009']);
        foreach ([[$this->warga, 'Surat Milik Saya'], [$lain, 'Surat Orang Lain']] as [$p, $nama]) {
            PermohonanSurat::create(['penduduk_id' => $p->id, 'nama_surat' => $nama, 'nama_pemohon' => $p->nama, 'keperluan' => 'x', 'tanggal_kirim' => now()]);
        }
        $this->masuk();
        $this->get(route('web.mandiri.beranda'))->assertSee('Surat Milik Saya')->assertDontSee('Surat Orang Lain');
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/')->assertOk();
    }

    public function test_admin_melihat_dan_mengelola_kode(): void
    {
        $a = $this->daftar(['no_hp' => '089999999999', 'nama' => 'Orang Lain']);
        $admin = $this->buatPengguna(HakAkses::create(['nama' => 'Super Admin', 'status' => 'Aktif', 'inti' => true, 'izin' => []]));
        $this->actingAs($admin);
        $this->get(route('beranda'))->assertOk()->assertSee($a->otp)->assertSee('No. HP berbeda')->assertSee('Mengisi nama')
            ->assertSee('https://wa.me/6289999999999', false);
        $this->get(route('warga-akun.index', ['q' => 'siti']))->assertOk()->assertSee($a->otp);
        $this->get(route('notifikasi.index'))->assertSee('meminta kode OTP')->assertDontSee($a->otp);

        $this->put(route('warga-akun.status', $a), ['status' => WargaAkun::AKTIF])->assertSessionHasErrors('status'); // tak bisa lewati OTP
        $this->put(route('warga-akun.kode', $a))->assertSessionHas('sukses');
        $this->put(route('warga-akun.status', $a), ['status' => WargaAkun::DITOLAK])->assertSessionHas('sukses');
        $this->assertNull($a->fresh()->otp);
        $this->put(route('warga-akun.kode', $a))->assertSessionHas('gagal');
    }

    public function test_peran_lihat_saja_tidak_melihat_kode(): void
    {
        $a = $this->daftar();
        $this->actingAs($this->buatPengguna($this->buatPeran('Pemantau', ['warga_akun' => ['lihat']])));
        $this->get(route('beranda'))->assertOk()->assertDontSee($a->otp);
        $this->get(route('warga-akun.index'))->assertOk()->assertSee('Siti Aminah')->assertDontSee($a->otp);
        $this->put(route('warga-akun.kode', $a))->assertForbidden();
        $this->actingAs($this->buatPengguna($this->buatPeran('Lain', ['penduduk' => ['lihat']])));
        $this->get(route('warga-akun.index'))->assertForbidden();
    }
}
