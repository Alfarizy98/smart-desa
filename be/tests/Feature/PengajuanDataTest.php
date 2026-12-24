<?php

namespace Tests\Feature;

use App\Models\HakAkses;
use App\Models\PengajuanData;
use App\Models\Penduduk;
use App\Models\WargaAkun;
use Database\Seeders\IdentitasDesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Daftar Layanan Mandiri saat data belum ada di database (kirim foto KK) atau No. KK salah. */
class PengajuanDataTest extends TestCase
{
    use RefreshDatabase;

    protected bool $tanpaLogin = true;

    private const NIK = '3203015708900002';

    private const KK = '3203010101100001';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(IdentitasDesaSeeder::class);
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    private function isiData(array $ubah = [])
    {
        $this->post(route('web.mandiri.daftar.nik'), ['nik' => self::NIK]);

        return $this->post(route('web.mandiri.daftar.data'), array_merge(['no_kk' => self::KK, 'nama' => 'Siti Aminah', 'tempat_lahir' => 'Cianjur',
            'tanggal_lahir' => '17/08/1990', 'no_hp' => '08123456789', 'email' => 'siti@contoh.test', 'kanal' => 'hp',
            'password' => '583920', 'password_confirmation' => '583920', 'setuju' => '1'], $ubah));
    }

    private function penduduk(array $ubah = []): Penduduk
    {
        return Penduduk::create(array_merge(['nama' => 'Siti Aminah', 'nik' => self::NIK, 'no_kk' => self::KK, 'tempat_lahir' => 'Cianjur', 'tanggal_lahir' => '1990-08-17'], $ubah));
    }

    private function kirimFoto(?UploadedFile $foto = null)
    {
        return $this->post(route('web.mandiri.daftar.data-baru'), ['foto_kk' => $foto ?? UploadedFile::fake()->image('kk.jpg'), 'hp_kabar' => '+62 812-3456-789']);
    }

    private function superAdmin(): void
    {
        $this->actingAs($this->buatPengguna(HakAkses::create(['nama' => 'Super Admin', 'status' => 'Aktif', 'inti' => true, 'izin' => []])));
    }

    public function test_no_kk_salah_tidak_cocok_dan_tanpa_otp(): void
    {
        $this->penduduk();
        $this->isiData(['no_kk' => '3203010101100999'])->assertSessionHas('tidak_cocok');
        $this->assertSame(0, WargaAkun::count());
    }

    public function test_nik_dan_kk_salah_tetapi_nama_dan_tanggal_lahir_ada_dianggap_tidak_cocok(): void
    {
        $this->penduduk(['nik' => '3203015708900099', 'no_kk' => '3203010101100999']);
        $this->isiData()->assertSessionHas('tidak_cocok')->assertSessionMissing('belum_ada');
    }

    public function test_data_belum_ada_warga_mengirim_foto_kk_lalu_petugas_menginput(): void
    {
        $this->isiData()->assertSessionHas('belum_ada')->assertRedirect(route('web.mandiri.data'));
        $this->get(route('web.mandiri.data'))->assertOk()->assertSee('Data Anda belum ada di database')->assertSee('name="foto_kk"', false);
        $this->kirimFoto()->assertRedirect(route('web.mandiri.masuk'))->assertSessionHas('sukses');

        $p = PengajuanData::sole();
        $this->assertSame([self::NIK, self::KK, 'Siti Aminah', '08123456789', null], [$p->nik, $p->no_kk, $p->nama, $p->no_hp, $p->selesai_at]);
        Storage::disk('local')->assertExists($p->foto_kk);
        $this->assertSame(0, WargaAkun::count()); // NIK tidak terkunci: warga mendaftar setelah diinput

        $this->get(route('warga-akun.pengajuan.foto', $p))->assertRedirect(route('login'));
        $this->superAdmin();
        $this->get(route('notifikasi.index'))->assertSee('mengirim foto KK');
        $this->get(route('warga-akun.index'))->assertOk()->assertSee('Pengajuan input data')->assertSee('Siti Aminah');
        $this->get(route('warga-akun.pengajuan.foto', $p))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->put(route('warga-akun.pengajuan.selesai', $p))->assertSessionHas('gagal'); // belum diinput

        $this->penduduk();
        $this->put(route('warga-akun.pengajuan.selesai', $p))->assertSessionHas('sukses');
        $this->assertNotNull($p->fresh()->selesai_at);
        $this->assertNull($p->fresh()->foto_kk);
        Storage::disk('local')->assertMissing($p->foto_kk);
        $this->get(route('warga-akun.index'))->assertSee('https://wa.me/628123456789', false);

        $this->delete(route('warga-akun.pengajuan.hapus', $p))->assertSessionHas('sukses');
        $this->assertSame(0, PengajuanData::count());
    }

    public function test_berkas_dan_pengiriman_ulang_ditolak(): void
    {
        $this->kirimFoto()->assertRedirect(route('web.mandiri.daftar')); // belum mengisi data diri

        $this->isiData();
        $this->kirimFoto(UploadedFile::fake()->create('kk.php', 10, 'application/x-php'))->assertSessionHasErrors('foto_kk');
        $this->kirimFoto(UploadedFile::fake()->image('kk.jpg')->size(PengajuanData::MAKS_KB + 1))->assertSessionHasErrors('foto_kk');
        $this->assertSame([0, []], [PengajuanData::count(), Storage::disk('local')->allFiles()]);
        $this->kirimFoto()->assertSessionHas('sukses');

        $this->isiData()->assertSessionHas('belum_ada');
        $this->kirimFoto()->assertSessionHasErrors('foto_kk');
        $this->assertSame([1, 1], [PengajuanData::count(), count(Storage::disk('local')->allFiles())]);
    }
}
