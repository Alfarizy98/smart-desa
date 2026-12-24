<?php

namespace Tests\Feature;

use App\Contracts\PengirimPesan;
use App\Http\Controllers\WebMandiriController;
use App\Models\HakAkses;
use App\Models\Penduduk;
use App\Models\Pengaduan;
use App\Models\WargaAkun;
use Database\Seeders\IdentitasDesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Akun Layanan Mandiri: landing, daftar + OTP, verifikasi petugas, masuk, lupa kata sandi, kartu data. */
class LayananMandiriTest extends TestCase
{
    use RefreshDatabase;

    protected bool $tanpaLogin = true;

    private const NIK = '3203015708900002';

    private const SANDI = '583920';

    private Penduduk $warga;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(IdentitasDesaSeeder::class);
        $this->warga = Penduduk::create(['nama' => 'Siti Aminah', 'nik' => self::NIK, 'no_kk' => '3203010101100001', 'tempat_lahir' => 'Cianjur',
            'jenis_kelamin' => 'P', 'tanggal_lahir' => '1990-08-17', 'telepon' => '0812-3456-789', 'agama' => 'Islam']);
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    private function data(array $ubah = []): array
    {
        return array_merge(['no_kk' => '3203010101100001', 'nama' => 'Siti Aminah', 'tempat_lahir' => 'Cianjur', 'tanggal_lahir' => '17/08/1990', 'no_hp' => '0812 3456 789', 'email' => 'siti@contoh.test', 'kanal' => 'hp',
            'password' => self::SANDI, 'password_confirmation' => self::SANDI, 'setuju' => '1'], $ubah);
    }

    private function kirimData(array $ubah = [], string $nik = self::NIK)
    {
        $this->post(route('web.mandiri.daftar.nik'), ['nik' => $nik])->assertRedirect(route('web.mandiri.data'));

        return $this->post(route('web.mandiri.daftar.data'), $this->data($ubah));
    }

    private function daftar(array $ubah = [], string $nik = self::NIK): WargaAkun
    {
        $this->kirimData($ubah, $nik)->assertSessionHasNoErrors()->assertRedirect(route('web.mandiri.kode'));

        return WargaAkun::where('nik', $nik)->sole();
    }

    /** Data tidak cocok: tidak ada OTP, warga mengajukan verifikasi ke petugas lewat pop-up. */
    private function ajukan(array $ubah = [], string $nik = self::NIK): WargaAkun
    {
        for ($i = 1; $i <= 3; $i++) {
            $this->kirimData($ubah, $nik)->assertSessionHas('tidak_cocok')->assertRedirect(route('web.mandiri.data'));
        }
        $this->post(route('web.mandiri.daftar.verifikasi'))->assertRedirect(route('web.mandiri.beranda'));

        return WargaAkun::where('nik', $nik)->sole();
    }

    private function budi(): void
    {
        Penduduk::create(['nama' => 'Budi', 'nik' => '3203010101900009', 'no_kk' => '3203010101100001', 'tempat_lahir' => 'Cianjur', 'tanggal_lahir' => '1990-01-01']);
    }

    private function otp(string $otp)
    {
        return $this->post(route('web.mandiri.kode.proses'), ['otp' => $otp]);
    }

    private function masuk(string $sandi = self::SANDI, string $id = self::NIK)
    {
        return $this->post(route('web.mandiri.masuk.proses'), ['nik' => $id, 'password' => $sandi]);
    }

    private function akunAktif(): WargaAkun
    {
        $a = (new WargaAkun)->forceFill(['nik' => self::NIK, 'nama_pendaftar' => 'Siti Aminah', 'tempat_lahir' => 'Cianjur', 'tanggal_lahir' => '1990-08-17',
            'no_hp' => '08123456789', 'diminta_at' => now()->subHour(), 'sandi' => Hash::make(self::SANDI)]);
        $a->selesaikanPendaftaran();

        return $a;
    }

    private function salah(string $otp): string
    {
        return $otp === '111111' ? '222222' : '111111';
    }

    private function superAdmin(): void
    {
        $this->actingAs($this->buatPengguna(HakAkses::create(['nama' => 'Super Admin', 'status' => 'Aktif', 'inti' => true, 'izin' => []])));
    }

    /* ------------------------------------------------------------- daftar */

    public function test_halaman_publik_terbuka(): void
    {
        $this->get(route('web.mandiri'))->assertRedirect(route('web.mandiri.masuk'));
        foreach (['web.mandiri.masuk', 'web.mandiri.daftar', 'web.mandiri.lupa', 'web.mandiri.sandi', 'web.mandiri.surat'] as $r) {
            $this->get(route($r))->assertOk();
        }
        $this->get(route('web.mandiri.data'))->assertRedirect(route('web.mandiri.daftar'));
        $this->get(route('web.mandiri.kode'))->assertRedirect(route('web.mandiri.masuk'));
        $this->get(route('web.mandiri.beranda'))->assertRedirect(route('web.mandiri.masuk'));
        $this->get(route('web.mandiri.koreksi'))->assertRedirect(route('web.mandiri.masuk'));
    }

    public function test_data_cocok_langsung_aktif_setelah_otp(): void
    {
        $a = $this->daftar();
        $this->assertSame([WargaAkun::MENUNGGU, '08123456789', false], [$a->status, $a->no_hp, $a->terverifikasi()]);
        $this->assertNotNull($a->setuju_pada);
        $this->assertTrue(Hash::check(self::SANDI, $a->sandi));
        $this->assertStringNotContainsString($a->otp, DB::table('warga_akun')->value('otp'));   // terenkripsi
        $this->assertSame([], array_intersect(['otp', 'sandi'], array_keys($a->toArray())));
        $this->get(route('web.mandiri.kode'))->assertOk()->assertDontSee($a->otp)->assertDontSee('08123456789')->assertSee('0812****789');

        $this->otp($a->otp)->assertRedirect(route('web.mandiri.beranda'));
        $a->refresh();
        $this->assertSame([WargaAkun::AKTIF, null, $this->warga->id], [$a->status, $a->otp, $a->penduduk_id]);

        $this->post(route('web.mandiri.keluar'));
        $this->get(route('web.mandiri.beranda'))->assertRedirect(route('web.mandiri.masuk'));
        $this->masuk()->assertRedirect(route('web.mandiri.beranda'));
        $this->post(route('web.mandiri.keluar'));
        $this->masuk(id: '+62 812-3456-789')->assertSessionHasErrors(['nik' => 'NIK harus 16 digit angka sesuai KTP.']); // masuk hanya dengan NIK
    }

    public function test_nama_dan_tempat_lahir_harus_cocok_agar_aktif(): void
    {
        foreach ([['nama' => 'Siti Aminah Putri'], ['tempat_lahir' => 'Bandung']] as $beda) {
            $this->kirimData($beda)->assertSessionHas('tidak_cocok')->assertRedirect(route('web.mandiri.data'));
        }
        $this->assertSame(0, WargaAkun::count()); // OTP tidak dibuat
        $this->get(route('web.mandiri.data'))->assertOk();

        // Beda huruf besar/kecil, spasi, dan tanda baca tetap dianggap sama
        $a = $this->daftar(['nama' => '  SITI   AMINAH. ', 'tempat_lahir' => 'cianjur']);
        $this->otp($a->otp);
        $this->assertSame(WargaAkun::AKTIF, $a->fresh()->status);
    }

    public function test_tempat_lahir_kosong_di_data_desa_menunggu_petugas(): void
    {
        $this->warga->update(['tempat_lahir' => null]);
        $this->assertSame(WargaAkun::MENUNGGU, $this->ajukan()->status);
    }

    public function test_data_tidak_cocok_tanpa_otp_lalu_mengajukan_verifikasi(): void
    {
        // Percobaan 1 & 2: hanya diminta memperbaiki, belum bisa mengajukan
        for ($i = 1; $i <= 2; $i++) {
            $this->kirimData(['tempat_lahir' => 'Bandung'])->assertSessionHas('tidak_cocok');
            $this->get(route('web.mandiri.data'))->assertOk()->assertSee('Data tidak cocok')->assertSee('kode OTP belum dikirim')->assertDontSee('Ajukan Verifikasi');
            $this->post(route('web.mandiri.daftar.verifikasi'))->assertRedirect(route('web.mandiri.daftar'));
        }
        $this->kirimData(['tempat_lahir' => 'Bandung'])->assertSessionHas('tidak_cocok');
        $this->get(route('web.mandiri.data'))->assertOk()->assertSee('Ajukan Verifikasi');
        $this->assertSame(0, WargaAkun::count());

        $this->post(route('web.mandiri.daftar.verifikasi'))->assertRedirect(route('web.mandiri.beranda'))->assertSessionHas('sukses');
        $a = WargaAkun::sole();
        $this->assertSame([WargaAkun::MENUNGGU, null, false, true], [$a->status, $a->otp, $a->terverifikasi(), $a->terdaftar()]);
        $this->assertSame(1, WargaAkun::perluDiperiksa()->count());
        $this->get(route('web.mandiri.beranda'))->assertSee('Pengajuan verifikasi dikirim')->assertDontSee('id="wmVerifikasi"', false);

        $this->post(route('web.mandiri.keluar'));
        $this->masuk()->assertRedirect(route('web.mandiri.beranda'));
        $this->post(route('web.mandiri.keluar'));
        $this->post(route('web.mandiri.daftar.nik'), ['nik' => self::NIK])->assertSessionHasErrors('nik'); // tidak bisa ditimpa
        $this->post(route('web.mandiri.daftar.verifikasi'))->assertRedirect(route('web.mandiri.daftar'));
    }

    public function test_data_desa_berubah_setelah_otp_dibuat_bisa_diajukan_dari_status_akun(): void
    {
        $a = $this->daftar();
        $this->warga->update(['tempat_lahir' => 'Bandung']);
        $this->otp($a->otp);
        $this->assertSame([WargaAkun::MENUNGGU, 0], [$a->fresh()->status, WargaAkun::perluDiperiksa()->count()]);
        $this->get(route('web.mandiri.beranda'))->assertSee('id="wmVerifikasi"', false);

        $this->post(route('web.mandiri.verifikasi'))->assertSessionHas('sukses');
        $waktu = $a->fresh()->verifikasi_diajukan_at;
        $this->travel(1)->minutes();
        $this->post(route('web.mandiri.verifikasi'));
        $this->assertEquals($waktu, $a->fresh()->verifikasi_diajukan_at); // sekali saja
    }

    public function test_tebakan_data_dibatasi_per_hari(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->kirimData(['tempat_lahir' => 'Kota '.$i])->assertSessionHas('tidak_cocok');
        }
        $this->kirimData(['tempat_lahir' => 'Bogor'])->assertSessionHasErrors('otp');
    }

    public function test_pengajuan_verifikasi_wajib_masuk(): void
    {
        $this->post(route('web.mandiri.verifikasi'))->assertRedirect(route('web.mandiri.masuk'));
    }

    public function test_nik_salah_format_dan_sudah_terdaftar(): void
    {
        foreach (['123', '3203019908900002', '3203015713900002'] as $nik) { // pendek, tanggal 99, bulan 13
            $this->post(route('web.mandiri.daftar.nik'), ['nik' => $nik])->assertSessionHasErrors('nik');
        }
        $this->assertSame('170890', WebMandiriController::tanggalDariNik(self::NIK)); // perempuan: 57 − 40
        $this->assertSame('290200', WebMandiriController::tanggalDariNik('3203012902000001'));

        $this->akunAktif();
        $this->post(route('web.mandiri.daftar.nik'), ['nik' => self::NIK])->assertSessionHasErrors(['nik' => 'NIK sudah terdaftar. Silakan masuk, atau gunakan Lupa PIN.']);
    }

    public function test_isian_data_diri_ditolak(): void
    {
        $kasus = [
            [['tanggal_lahir' => '18/08/1990'], 'tanggal_lahir'], [['tanggal_lahir' => '31/02/1990'], 'tanggal_lahir'], [['tanggal_lahir' => '1990-08-17'], 'tanggal_lahir'],
            [['no_hp' => '0211234567'], 'no_hp'], [['email' => ''], 'email'], [['tempat_lahir' => ''], 'tempat_lahir'], [['kanal' => 'sms'], 'kanal'], [['email' => 'bukan-email'], 'email'],
            [['password' => '12345', 'password_confirmation' => '12345'], 'password'], [['password' => 'abcdef', 'password_confirmation' => 'abcdef'], 'password'],
            [['password' => '123456', 'password_confirmation' => '123456'], 'password'], [['password' => '777777', 'password_confirmation' => '777777'], 'password'],
            [['password' => '170890', 'password_confirmation' => '170890'], 'password'], [['password' => '456789', 'password_confirmation' => '456789'], 'password'],
            [['password_confirmation' => '583921'], 'password'], [['password' => '015708', 'password_confirmation' => '015708'], 'password'],
            [['setuju' => null], 'setuju'],
        ];
        foreach ($kasus as [$ubah, $kolom]) {
            $this->kirimData($ubah)->assertSessionHasErrors($kolom);
        }
        $this->assertSame(0, WargaAkun::count());
        $this->assertNull(old('password'));
    }

    public function test_di_bawah_17_tahun_hanya_bila_sudah_menikah(): void
    {
        $lahir = now()->subYears(16);
        $nik = '320301'.$lahir->format('dmy').'0007';
        $this->kirimData(['tanggal_lahir' => $lahir->format('d/m/Y')], $nik)->assertSessionHasErrors('tanggal_lahir');
        Penduduk::create(['nama' => 'Siti Aminah', 'no_kk' => '3203010101100001', 'tempat_lahir' => 'Cianjur', 'nik' => $nik, 'tanggal_lahir' => $lahir->toDateString(), 'status_kawin' => 'Kawin']);
        $this->kirimData(['tanggal_lahir' => $lahir->format('d/m/Y')], $nik)->assertRedirect(route('web.mandiri.kode'));
    }

    public function test_kontak_yang_sudah_dipakai_akun_lain_ditolak(): void
    {
        $this->akunAktif()->forceFill(['email' => 'siti@contoh.test'])->save();
        $nik = '3203010101900009';
        $this->budi();
        $lain = ['nama' => 'Budi', 'tanggal_lahir' => '01/01/1990', 'email' => 'budi@contoh.test'];
        $this->kirimData($lain + ['no_hp' => '+628123456789'], $nik)->assertSessionHasErrors('no_hp');
        $this->kirimData(['no_hp' => '081299999999', 'email' => 'SITI@contoh.test'] + $lain, $nik)->assertSessionHasErrors('email');
        $this->kirimData($lain + ['no_hp' => '081299999999'], $nik)->assertSessionHasNoErrors();
    }

    public function test_nomor_yang_dibuktikan_lebih_dulu_menang(): void
    {
        $this->budi();
        $b = $this->daftar(['nama' => 'Budi', 'tanggal_lahir' => '01/01/1990'], '3203010101900009'); // nomor sama, belum OTP
        $this->akunAktif();
        $this->otp($b->otp)->assertSessionHasErrors('otp');
        $this->assertFalse($b->fresh()->terverifikasi());
    }

    /* ---------------------------------------------------------------- OTP */

    public function test_otp_salah_hangus_kedaluwarsa_dan_kirim_ulang(): void
    {
        $a = $this->daftar();
        for ($i = 1; $i <= WargaAkun::MAKS_OTP_GAGAL; $i++) {
            $this->otp($this->salah($a->otp))->assertSessionHasErrors('otp');
        }
        $this->otp($a->otp)->assertSessionHasErrors('otp'); // benar pun ditolak: hangus

        $this->post(route('web.mandiri.kode.ulang'))->assertSessionHasErrors('otp'); // jeda 60 detik
        $this->travel(61)->seconds();
        $this->post(route('web.mandiri.kode.ulang'))->assertSessionHas('sukses');
        $this->travel(WargaAkun::OTP_JAM + 1)->hours();
        $this->otp($a->fresh()->otp)->assertSessionHasErrors(['otp' => 'Kode OTP sudah kedaluwarsa. Minta kode baru.']);
    }

    public function test_batas_kirim_ulang_harian(): void
    {
        $this->daftar(); // 1
        for ($i = 2; $i <= 6; $i++) {
            $this->travel(61)->seconds();
            $r = $this->post(route('web.mandiri.kode.ulang'));
            $i <= 5 ? $r->assertSessionHas('sukses') : $r->assertSessionHasErrors('otp');
        }
        $this->otp(WargaAkun::sole()->otp)->assertRedirect(route('web.mandiri.beranda')); // kode terakhir tetap berlaku
    }

    public function test_pendaftaran_yang_ditimpa_orang_lain_tidak_bisa_dilanjutkan_korban(): void
    {
        $a = $this->daftar();
        $sesiKorban = session()->all();
        // Penyerang menimpa pendaftaran dengan kata sandinya, tetapi memakai no. HP korban
        $this->flushSession();
        $this->daftar(['password' => '730418', 'password_confirmation' => '730418']);
        $kode = $a->fresh()->otp;
        // Korban menerima kode itu di HP-nya dan memasukkannya: tidak boleh mengaktifkan akun penyerang
        $this->flushSession();
        $this->withSession(['mandiri' => $sesiKorban['mandiri']]);
        $this->otp($kode)->assertRedirect(route('web.mandiri.kode'));
        $this->assertFalse($a->fresh()->terverifikasi());
    }

    public function test_belum_otp_bisa_dilanjutkan_lewat_masuk(): void
    {
        $a = $this->daftar();
        $this->flushSession();
        $this->masuk('salah12345')->assertSessionHasErrors('nik');
        $this->masuk()->assertRedirect(route('web.mandiri.kode'));
        $this->assertFalse(Auth::guard('warga')->check());
        $this->otp($a->otp)->assertRedirect(route('web.mandiri.beranda'));
    }

    /* -------------------------------------------------- verifikasi petugas */

    public function test_data_tidak_cocok_menunggu_lalu_disetujui(): void
    {
        $this->warga->update(['tanggal_lahir' => '1990-08-18']);
        $a = $this->ajukan();
        $this->assertSame([WargaAkun::MENUNGGU, null], [$a->status, $a->penduduk_id]);
        $this->get(route('web.mandiri.beranda'))->assertOk()->assertSee('membawa KTP dan KK')->assertDontSee('ws-ektp', false)->assertDontSee(self::NIK);
        $this->get(route('web.mandiri.koreksi'))->assertRedirect(route('web.mandiri.beranda'));

        $this->superAdmin();
        $this->get(route('notifikasi.index'))->assertSee('menunggu verifikasi');
        $this->get(route('warga-akun.index'))->assertOk()->assertSee('Setujui')->assertSee('di data desa 18-08-1990');
        $this->warga->update(['status_dasar' => 'mati']);
        $this->put(route('warga-akun.status', $a), ['status' => WargaAkun::AKTIF])->assertSessionHas('gagal');
        $this->warga->update(['status_dasar' => 'hidup']);
        $this->put(route('warga-akun.status', $a), ['status' => WargaAkun::AKTIF])->assertSessionHas('sukses');
        $this->assertSame([WargaAkun::AKTIF, $this->warga->id], [$a->fresh()->status, $a->fresh()->penduduk_id]);
        Auth::forgetGuards();
        $this->get(route('web.mandiri.biodata'))->assertOk()->assertSee('ws-ektp', false);
    }

    public function test_ditolak_menampilkan_alasan_dan_boleh_daftar_ulang(): void
    {
        $this->warga->update(['status_dasar' => 'pindah']);
        $a = $this->ajukan();
        $this->superAdmin();
        $this->put(route('warga-akun.status', $a), ['status' => WargaAkun::DITOLAK])->assertSessionHasErrors('alasan');
        $this->put(route('warga-akun.status', $a), ['status' => WargaAkun::DITOLAK, 'alasan' => 'Sudah pindah domisili'])->assertSessionHas('sukses');
        Auth::forgetGuards();
        $this->get(route('web.mandiri.beranda'))->assertOk()->assertSee('Sudah pindah domisili')->assertSee('Daftar Ulang');

        $this->warga->update(['status_dasar' => 'hidup']);
        $this->otp($this->daftar()->otp);
        $this->assertSame([WargaAkun::AKTIF, null], [$a->fresh()->status, $a->fresh()->alasan_tolak]);
    }

    public function test_admin_melihat_dan_meneruskan_kode(): void
    {
        $a = $this->daftar(['no_hp' => '089999999999']);
        $this->superAdmin();
        $this->get(route('beranda'))->assertOk()->assertSee($a->otp)->assertSee('No. HP berbeda')
            ->assertSee('https://wa.me/6289999999999', false);
        $this->get(route('warga-akun.index', ['q' => 'siti']))->assertOk()->assertSee($a->otp);
        $this->get(route('notifikasi.index'))->assertSee('meminta kode OTP')->assertDontSee($a->otp);
        $this->put(route('warga-akun.status', $a), ['status' => WargaAkun::AKTIF])->assertSessionHasErrors('status'); // tak bisa lewati OTP

        $e = $this->daftar(['kanal' => 'email', 'email' => 'siti@contoh.test']);
        $this->get(route('beranda'))->assertSee('mailto:siti@contoh.test', false)->assertSee($e->otp);
    }

    public function test_kode_tidak_ditampilkan_ke_petugas_bila_pengirim_otomatis(): void
    {
        $kirim = new class implements PengirimPesan
        {
            public array $otp = [];

            public function kirimOtp(WargaAkun $akun): void
            {
                $this->otp[] = $akun->otp;
            }

            public function kirimNotifikasi(string $noHp, string $pesan): void {}

            public function lewatPetugas(): bool
            {
                return false;
            }
        };
        $this->app->instance(PengirimPesan::class, $kirim);
        $a = $this->daftar();
        $this->assertSame([$a->otp], $kirim->otp);
        $this->superAdmin();
        foreach (['beranda', 'warga-akun.index'] as $r) {
            $this->get(route($r))->assertOk()->assertDontSee($a->otp);
        }
    }

    public function test_peran_lihat_saja_tidak_melihat_kode(): void
    {
        $a = $this->daftar();
        $this->actingAs($this->buatPengguna($this->buatPeran('Pemantau', ['warga_akun' => ['lihat']])));
        $this->get(route('beranda'))->assertOk()->assertDontSee($a->otp);
        $this->get(route('warga-akun.index'))->assertOk()->assertSee('Siti Aminah')->assertDontSee($a->otp);
        $this->put(route('warga-akun.kode', $a))->assertForbidden();
        $this->put(route('warga-akun.status', $a), ['status' => WargaAkun::AKTIF])->assertForbidden();
        $this->actingAs($this->buatPengguna($this->buatPeran('Lain', ['penduduk' => ['lihat']])));
        $this->get(route('warga-akun.index'))->assertForbidden();
    }

    /* ----------------------------------------------- masuk & kata sandi */

    public function test_penguncian_masuk_seragam_dan_satu_hitungan(): void
    {
        $this->akunAktif();
        $pesan = [];
        foreach ([self::NIK, '3203010101909999'] as $nik) { // terdaftar & tidak: pesan harus sama
            for ($i = 0; $i < 6; $i++) {
                $this->masuk('salah12345', $nik)->assertSessionHasErrors('nik');
                $pesan[$nik][] = session('errors')->first('nik');
            }
        }
        $this->assertSame(...array_values($pesan));
        $this->assertStringContainsString('Terlalu banyak', $pesan[self::NIK][5]);
        $this->masuk(id: '08123456789')->assertSessionHasErrors('nik'); // no. HP tidak bisa dipakai masuk
        $this->travel(16)->minutes();
        $this->masuk()->assertRedirect(route('web.mandiri.beranda'));
    }

    public function test_lupa_kata_sandi(): void
    {
        $a = $this->akunAktif();
        $jawab = [];
        foreach ([self::NIK, '3203010101909999'] as $nik) {
            $this->post(route('web.mandiri.lupa.proses'), ['nik' => $nik])->assertRedirect(route('web.mandiri.sandi'));
            $jawab[] = session('sukses');
        }
        $this->assertSame($jawab[0], $jawab[1]);
        $kode = $a->fresh()->otp;
        $this->assertNotNull($kode);

        $isi = fn (array $u = []) => $u + ['nik' => self::NIK, 'otp' => $kode, 'password' => '947261', 'password_confirmation' => '947261'];
        $this->post(route('web.mandiri.sandi.proses'), $isi(['password' => '123', 'password_confirmation' => '123']))->assertSessionHasErrors('password');
        $this->assertSame(0, $a->fresh()->otp_gagal); // kata sandi lemah tidak menghabiskan jatah OTP
        $this->post(route('web.mandiri.sandi.proses'), $isi(['otp' => $this->salah($kode)]))->assertSessionHasErrors('otp');
        $this->post(route('web.mandiri.sandi.proses'), $isi())->assertRedirect(route('web.mandiri.masuk'));
        $this->post(route('web.mandiri.sandi.proses'), $isi())->assertSessionHasErrors('otp'); // sekali pakai
        $this->masuk()->assertSessionHasErrors('nik');
        $this->masuk('947261')->assertRedirect(route('web.mandiri.beranda'));
    }

    public function test_kode_pendaftaran_tidak_bisa_dipakai_mengganti_kata_sandi(): void
    {
        $a = $this->daftar();
        $this->post(route('web.mandiri.sandi.proses'), ['nik' => self::NIK, 'otp' => $a->otp, 'password' => '947261', 'password_confirmation' => '947261'])
            ->assertSessionHasErrors('otp');
        $this->assertTrue(Hash::check(self::SANDI, $a->fresh()->sandi));
    }

    public function test_sesi_berakhir_bila_diam_diblokir_pindah_atau_sandi_diganti(): void
    {
        $a = $this->akunAktif();
        $akhiri = [
            fn () => $this->travel(16)->minutes(),
            fn () => $a->fresh()->forceFill(['status' => WargaAkun::DIBLOKIR])->save(),
            fn () => $this->warga->fresh()->update(['status_dasar' => 'pindah']),
            fn () => $a->fresh()->gantiSandi('947261'),
        ];
        foreach ($akhiri as $i => $f) {
            $this->warga->fresh()->update(['status_dasar' => 'hidup']);
            $a->fresh()->forceFill(['status' => WargaAkun::AKTIF, 'sandi' => Hash::make(self::SANDI)])->save();
            $this->masuk()->assertRedirect(route('web.mandiri.beranda'));
            Auth::forgetGuards();
            $this->get(route('web.mandiri.beranda'))->assertOk();
            $f();
            Auth::forgetGuards();
            $this->get(route('web.mandiri.beranda'))->assertRedirect(route('web.mandiri.masuk'));
            $this->assertFalse(Auth::guard('warga')->check(), "kasus {$i}");
        }
    }

    /* ---------------------------------------------- kartu data & koreksi */

    public function test_kartu_data_warga_dan_koreksi(): void
    {
        $lain = Penduduk::create(['nama' => 'Budi Luar', 'nik' => '3203010101900009']);
        $this->akunAktif();
        $this->masuk();
        $this->get(route('web.mandiri.biodata', ['id' => $lain->id]))->assertOk()
            ->assertSeeInOrder(['PROVINSI ', 'KABUPATEN ', self::NIK, 'SITI AMINAH', 'CIANJUR, 17-08-1990', 'PEREMPUAN', 'ISLAM', 'SEUMUR HIDUP', 'SA', now()->format('d-m-Y')])
            ->assertSee('<span>Gol. Darah</span> : -</span>', false)
            ->assertDontSee('BUDI LUAR')->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/admin')->assertRedirect(route('login'));

        $this->post(route('web.mandiri.koreksi.kirim'), ['bagian' => 'Sandi', 'seharusnya' => 'x'])->assertSessionHasErrors('bagian');
        $this->post(route('web.mandiri.koreksi.kirim'), ['bagian' => 'Agama', 'seharusnya' => 'Kristen'])->assertSessionHas('sukses');
        $t = Pengaduan::sole();
        $this->assertSame([$this->warga->id, 'Koreksi data penduduk: Agama'], [$t->penduduk_id, $t->judul]);
        $this->assertStringContainsString('Tercatat: Islam', $t->isi);
        $this->assertSame('Islam', $this->warga->fresh()->agama); // hanya laporan, data tidak berubah
    }
}
