<?php

namespace Tests\Feature;

use App\Models\HakAkses;
use App\Models\Lembaga;
use App\Models\LembagaAnggota;
use App\Models\Media;
use App\Models\Penduduk;
use Database\Seeders\LembagaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LembagaTest extends TestCase
{
    use RefreshDatabase;

    private function warga(string $nama, string $nik, array $ubah = []): Penduduk
    {
        return Penduduk::create(array_merge([
            'nama' => $nama, 'nik' => $nik, 'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Mamuju', 'tanggal_lahir' => '1990-01-01',
        ], $ubah));
    }

    private function inputValid(array $ubah = []): array
    {
        return array_merge([
            'kode' => 'lmb-010',
            'nama' => 'Karang Taruna Tunas Harapan',
            'kategori' => 'Karang Taruna',
            'no_sk' => '141/05/SK/2026',
            'tanggal_sk' => '2026-01-15',
            'alamat' => 'Balai Desa',
            'telepon' => '0812-3456-7890',
            'deskripsi' => 'Wadah generasi muda.',
            'status' => 'Aktif',
        ], $ubah);
    }

    private function lembaga(array $ubah = []): Lembaga
    {
        $this->post(route('lembaga.store'), $this->inputValid($ubah));

        return Lembaga::latest('id')->firstOrFail();
    }

    public function test_crud_lembaga_dengan_logo(): void
    {
        Storage::fake('public');

        $this->get(route('lembaga.index'))->assertOk()->assertSee('Lembaga <span>Desa</span>', false);
        $this->get(route('lembaga.create'))->assertOk()->assertSee('value="LMB-001"', false);

        $res = $this->post(route('lembaga.store'), $this->inputValid(['logo' => UploadedFile::fake()->image('logo.png', 300, 300)]));
        $l = Lembaga::firstOrFail();
        $res->assertRedirect(route('lembaga.show', $l))->assertSessionHas('sukses');

        $this->assertSame('LMB-010', $l->kode);                 // dinormalkan huruf besar
        $this->assertTrue(Media::milikPustaka($l->logo));
        $this->assertSame('LMB-011', Lembaga::kodeBerikutnya());

        $this->get(route('lembaga.show', $l))->assertOk()->assertSee('Karang Taruna Tunas Harapan')->assertSee('141/05/SK/2026');
        $this->get(route('lembaga.edit', $l))->assertOk()->assertSee('Perbarui Lembaga');

        $this->put(route('lembaga.update', $l), $this->inputValid(['kode' => 'LMB-010', 'status' => 'Nonaktif', 'hapus_logo' => 1]))
            ->assertRedirect(route('lembaga.show', $l));
        $l->refresh();
        $this->assertSame('Nonaktif', $l->status);
        $this->assertNull($l->logo);

        $this->get(route('lembaga.index', ['status' => 'Aktif']))->assertOk()->assertDontSee('Karang Taruna Tunas Harapan</a>', false);
        $this->get(route('lembaga.index', ['q' => 'tunas']))->assertOk()->assertSee('Karang Taruna Tunas Harapan');

        $this->delete(route('lembaga.destroy', $l))->assertRedirect(route('lembaga.index'));
        $this->assertDatabaseCount('lembaga', 0);
    }

    public function test_validasi_lembaga(): void
    {
        $this->lembaga();

        $this->from(route('lembaga.create'))
            ->post(route('lembaga.store'), $this->inputValid(['nama' => '', 'kategori' => 'Geng Motor', 'tanggal_sk' => now()->addDay()->format('Y-m-d')]))
            ->assertRedirect(route('lembaga.create'))
            ->assertSessionHasErrors(['kode', 'nama', 'kategori', 'tanggal_sk']);   // kode LMB-010 sudah dipakai
        $this->assertDatabaseCount('lembaga', 1);

        $this->followingRedirects()->from(route('lembaga.create'))
            ->post(route('lembaga.store'), $this->inputValid(['kode' => 'LMB-099', 'nama' => '']))
            ->assertSee('id="sdServerErrors"', false);
    }

    public function test_kelola_anggota(): void
    {
        $l = $this->lembaga();
        $andi = $this->warga('Andi Baso', '7604010101900001');
        $sri = $this->warga('Sri Wahyuni', '7604010101900002', ['jenis_kelamin' => 'P']);

        $this->post(route('lembaga.anggota.store', $l), ['penduduk_id' => $andi->id, 'jabatan' => 'ketua', 'tanggal_bergabung' => '2026-02-01'])
            ->assertRedirect(route('lembaga.show', $l))->assertSessionHas('sukses');
        $a = LembagaAnggota::firstOrFail();
        $this->assertSame('Ketua', $a->jabatan);                // dinormalkan ke penulisan baku

        // penduduk sama tidak boleh dua kali
        $this->post(route('lembaga.anggota.store', $l), ['penduduk_id' => $andi->id, 'jabatan' => 'Anggota'])->assertSessionHasErrors('penduduk_id');
        // hanya satu Ketua
        $this->post(route('lembaga.anggota.store', $l), ['penduduk_id' => $sri->id, 'jabatan' => 'Ketua'])->assertSessionHasErrors('jabatan');
        $this->post(route('lembaga.anggota.store', $l), ['penduduk_id' => $sri->id, 'jabatan' => 'Sekretaris', 'no_anggota' => 'KT-02'])->assertSessionHasNoErrors();

        $this->get(route('lembaga.show', $l))->assertOk()->assertSee('Andi Baso')->assertSee('Sri Wahyuni')->assertSee('KT-02');
        $this->get(route('lembaga.index'))->assertOk()->assertSee('Andi Baso');   // kolom ketua

        // ubah: Ketua boleh tetap Ketua (abaikan diri sendiri), penduduk tidak berubah
        $this->put(route('lembaga.anggota.update', [$l, $a]), ['jabatan' => 'Ketua', 'no_anggota' => 'KT-01', 'penduduk_id' => $sri->id])
            ->assertSessionHasNoErrors();
        $a->refresh();
        $this->assertSame('KT-01', $a->no_anggota);
        $this->assertSame($andi->id, $a->penduduk_id);

        $this->delete(route('lembaga.anggota.destroy', [$l, $a]))->assertRedirect(route('lembaga.show', $l));
        $this->assertDatabaseMissing('lembaga_anggota', ['id' => $a->id]);
        $this->assertDatabaseHas('penduduk', ['id' => $andi->id]);   // penduduk tetap ada

        // hapus lembaga → anggota ikut terhapus
        $this->delete(route('lembaga.destroy', $l));
        $this->assertDatabaseCount('lembaga_anggota', 0);
    }

    public function test_anggota_harus_warga_hidup_dan_milik_lembaga(): void
    {
        $l = $this->lembaga();
        $lain = $this->lembaga(['kode' => 'LMB-020', 'nama' => 'PKK Desa', 'kategori' => 'PKK']);
        $wafat = $this->warga('Almarhum', '7604010101900003', ['status_dasar' => 'mati']);
        $luar = Penduduk::create(['nama' => 'Tamu Luar', 'status_warga' => Penduduk::NON_WARGA, 'alamat' => 'Makassar']);

        $this->post(route('lembaga.anggota.store', $l), ['penduduk_id' => $wafat->id, 'jabatan' => 'Anggota'])->assertSessionHasErrors('penduduk_id');
        $this->post(route('lembaga.anggota.store', $l), ['penduduk_id' => $luar->id, 'jabatan' => 'Anggota'])->assertSessionHasErrors('penduduk_id');
        $this->post(route('lembaga.anggota.store', $l), ['jabatan' => 'Anggota'])->assertSessionHasErrors('penduduk_id');

        $budi = $this->warga('Budi', '7604010101900004');
        $this->post(route('lembaga.anggota.store', $lain), ['penduduk_id' => $budi->id, 'jabatan' => 'Anggota']);
        $a = LembagaAnggota::firstOrFail();

        $this->put(route('lembaga.anggota.update', [$l, $a]), ['jabatan' => 'Ketua'])->assertNotFound();
        $this->delete(route('lembaga.anggota.destroy', [$l, $a]))->assertNotFound();
        $this->assertDatabaseHas('lembaga_anggota', ['id' => $a->id, 'jabatan' => 'Anggota']);
    }

    public function test_izin_modul_lembaga(): void
    {
        $l = $this->lembaga();
        $orang = $this->warga('Andi Baso', '7604010101900001');

        $lihat = $this->buatPeran('Pemantau', ['lembaga' => ['lihat']]);
        $this->actingAs($this->buatPengguna($lihat, ['username' => 'pantau']));
        $this->get(route('lembaga.index'))->assertOk()->assertDontSee(route('lembaga.create'));
        $this->get(route('lembaga.show', $l))->assertOk()->assertDontSee('Tambah Anggota');
        $this->get(route('lembaga.create'))->assertForbidden();
        $this->post(route('lembaga.anggota.store', $l), ['penduduk_id' => $orang->id, 'jabatan' => 'Anggota'])->assertForbidden();
        $this->delete(route('lembaga.destroy', $l))->assertForbidden();

        $tanpa = $this->buatPeran('Operator Surat', ['surat' => ['lihat']]);
        $this->actingAs($this->buatPengguna($tanpa, ['username' => 'surat']));
        $this->get(route('lembaga.index'))->assertForbidden();
    }

    public function test_peran_lama_mendapat_izin_dari_pemdes(): void
    {
        $izin = HakAkses::denganIzinLembaga(['pemdes' => ['lihat', 'ubah']]);
        $this->assertSame(['lihat', 'ubah'], $izin['lembaga']);
        $this->assertArrayNotHasKey('lembaga', HakAkses::denganIzinLembaga(['penduduk' => ['lihat']]));
        $this->assertSame(['lihat'], HakAkses::denganIzinLembaga(['pemdes' => ['lihat', 'ubah'], 'lembaga' => ['lihat']])['lembaga']);
    }

    public function test_bagan_struktur_bpd(): void
    {
        $l = $this->lembaga(['kode' => 'lmb-020', 'nama' => 'BPD Sukamaju', 'kategori' => 'Badan Permusyawaratan Desa (BPD)']);
        foreach (['Ketua', 'Sekretaris', 'Ketua Bidang Pembangunan', 'Anggota Bidang Pembangunan', 'Anggota Bidang Pemerintahan', 'Anggota'] as $i => $jabatan) {
            $l->anggota()->create(['penduduk_id' => $this->warga("Warga {$i}", '760401010190001'.$i)->id, 'jabatan' => $jabatan]);
        }

        $this->assertTrue((new Lembaga(['kategori' => 'BPD']))->isBpd());   // kategori versi seeder
        $s = $l->fresh()->susunanBagan();
        $this->assertSame('Ketua', $s['ketua']->jabatan);
        $this->assertSame('Ketua Bidang Pembangunan', $s['bidang']['pembangunan']['ketua']->jabatan);
        $this->assertCount(1, $s['bidang']['pembangunan']['anggota']);
        $this->assertNull($s['bidang']['pemerintahan']['ketua']);
        $this->assertCount(1, $s['bidang']['pemerintahan']['anggota']);
        $this->assertCount(1, $s['anggota']);

        $this->get(route('lembaga.index'))->assertOk()->assertSee(route('lembaga.struktur', $l));
        $this->get(route('lembaga.struktur', $l))->assertOk()
            ->assertSee('Ketua BPD')->assertSee('Wakil Ketua')->assertSee('Kepala Desa')
            ->assertSee('Bidang Pembangunan Desa &amp; Pemberdayaan Masyarakat', false)->assertSee('Warga 5');

        $lain = $this->lembaga(['kode' => 'lmb-021', 'nama' => 'Karang Taruna Muda']);
        $this->get(route('lembaga.struktur', $lain))->assertOk()->assertDontSee('Kepala Desa')->assertDontSee('Wakil Ketua');
    }

    public function test_seeder_mengambil_anggota_dari_warga_hidup(): void
    {
        $this->warga('Andi Baso', '7604010101900001');
        $this->warga('Sri Wahyuni', '7604010101900002', ['jenis_kelamin' => 'P']);
        $this->warga('Almarhum', '7604010101900003', ['status_dasar' => 'mati']);

        $this->seed(LembagaSeeder::class);
        $this->assertSame(6, Lembaga::count());
        $this->assertSame(1, Lembaga::where('kategori', 'PKK')->firstOrFail()->anggota()->count());   // hanya perempuan
        $this->assertFalse(LembagaAnggota::whereHas('penduduk', fn ($q) => $q->where('status_dasar', 'mati'))->exists());

        $this->seed(LembagaSeeder::class);                     // idempoten
        $this->assertSame(6, Lembaga::count());
    }
}
