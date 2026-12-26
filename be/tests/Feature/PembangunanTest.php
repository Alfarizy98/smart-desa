<?php

namespace Tests\Feature;

use App\Models\HakAkses;
use App\Models\Media;
use App\Models\Pembangunan;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PembangunanTest extends TestCase
{
    use RefreshDatabase;

    private function inputValid(array $ubah = []): array
    {
        $dusun = Wilayah::firstOrCreate(['level' => 'dusun', 'nama' => 'Dusun Melati', 'parent_id' => null], ['urutan' => 1]);

        return array_merge([
            'judul' => 'Pengaspalan Jalan Lingkungan RT 02',
            'bidang' => 'Pelaksanaan Pembangunan Desa',
            'tahun_anggaran' => 2026,
            'sumber_dana' => 'Dana Desa (DDS)',
            'anggaran' => '185.000.000',
            'sifat_proyek' => 'Baru',
            'volume' => '450 m × 3 m',
            'pelaksana' => 'TPK Desa',
            'tanggal_mulai' => '2026-02-01',
            'tanggal_selesai' => '2026-05-30',
            'wilayah_id' => $dusun->id,
            'lokasi' => 'Jl. Kenanga RT 02',
            'latitude' => '-7.1213450',
            'longitude' => '107.2330670',
            'manfaat' => 'Memperlancar akses warga.',
            'status_publikasi' => 'Terbit',
        ], $ubah);
    }

    public function test_crud_dengan_foto_dan_filter(): void
    {
        Storage::fake('public');

        $this->get(route('pembangunan.index'))->assertOk()->assertSee('Pembangunan <span>Desa</span>', false);
        $this->get(route('pembangunan.create'))->assertOk()->assertSee('data-peta-editor', false);

        $res = $this->post(route('pembangunan.store'), $this->inputValid(['foto' => UploadedFile::fake()->image('jalan.jpg', 800, 500)]));
        $p = Pembangunan::firstOrFail();
        $res->assertRedirect(route('pembangunan.show', $p))->assertSessionHas('sukses');

        $this->assertSame(185000000, $p->anggaran);           // pemisah ribuan dibuang
        $this->assertSame('pengaspalan-jalan-lingkungan-rt-02', $p->slug);
        $this->assertSame(0, $p->progres);
        $this->assertSame('Belum Dimulai', $p->status);
        $this->assertTrue(Media::milikPustaka($p->foto));     // unggahan masuk Media Library
        Storage::disk('public')->assertExists($p->foto);

        $this->get(route('pembangunan.show', $p))->assertOk()->assertSee('Rp 185.000.000')->assertSee('Dusun Melati · Jl. Kenanga RT 02');
        $this->get(route('pembangunan.edit', $p))->assertOk()->assertSee('185.000.000');

        $this->put(route('pembangunan.update', $p), $this->inputValid(['judul' => 'Pengaspalan Jalan RT 02 (Tahap II)', 'tahun_anggaran' => 2025]))
            ->assertRedirect(route('pembangunan.show', $p));
        $p->refresh();
        $this->assertSame('pengaspalan-jalan-rt-02-tahap-ii', $p->slug);
        $this->assertNotNull($p->foto, 'foto tetap bila tidak diganti');

        $this->get(route('pembangunan.index', ['tahun' => 2025, 'q' => 'Tahap']))->assertOk()->assertSee('Tahap II');
        $this->get(route('pembangunan.index', ['tahun' => 2024]))->assertOk()->assertDontSee('Tahap II');
        $this->get(route('pembangunan.index', ['status' => 'Selesai']))->assertOk()->assertDontSee('Tahap II');

        $this->delete(route('pembangunan.destroy', $p))->assertRedirect(route('pembangunan.index'));
        $this->assertDatabaseCount('pembangunan', 0);
        Storage::disk('public')->assertExists($p->foto);       // milik Media Library, tidak ikut terhapus
    }

    public function test_validasi_dan_popup_error_server(): void
    {
        $this->from(route('pembangunan.create'))
            ->post(route('pembangunan.store'), $this->inputValid([
                'judul' => '', 'sumber_dana' => 'Dana Hibah Asing', 'latitude' => '-7.12', 'longitude' => '',
                'tanggal_selesai' => '2026-01-01',
            ]))
            ->assertRedirect(route('pembangunan.create'))
            ->assertSessionHasErrors(['judul', 'sumber_dana', 'longitude', 'tanggal_selesai']);
        $this->assertDatabaseCount('pembangunan', 0);

        $this->followingRedirects()->from(route('pembangunan.create'))
            ->post(route('pembangunan.store'), $this->inputValid(['judul' => '']))
            ->assertSee('id="sdServerErrors"', false);
    }

    public function test_dokumentasi_menentukan_progres_dan_status(): void
    {
        $this->post(route('pembangunan.store'), $this->inputValid());
        $p = Pembangunan::firstOrFail();

        $this->post(route('pembangunan.dokumentasi.store', $p), ['tanggal' => '2026-03-01', 'persentase' => 40, 'keterangan' => 'Pemadatan'])
            ->assertRedirect(route('pembangunan.show', $p));
        $this->post(route('pembangunan.dokumentasi.store', $p), ['tanggal' => '2026-04-01', 'persentase' => 100]);
        // dokumentasi bertanggal lebih lama dicatat belakangan: progres tetap ikut yang terbaru
        $this->post(route('pembangunan.dokumentasi.store', $p), ['tanggal' => '2026-02-15', 'persentase' => 10]);

        $p->refresh();
        $this->assertSame(100, $p->progres);
        $this->assertSame('Selesai', $p->status);

        $terbaru = $p->dokumentasi()->where('persentase', 100)->firstOrFail();
        $this->delete(route('pembangunan.dokumentasi.destroy', [$p, $terbaru]))->assertRedirect(route('pembangunan.show', $p));
        $this->assertSame(40, $p->refresh()->progres);
        $this->assertSame('Berjalan', $p->status);

        // validasi: persen > 100 & tanggal masa depan ditolak
        $this->post(route('pembangunan.dokumentasi.store', $p), ['tanggal' => now()->addDays(3)->toDateString(), 'persentase' => 120])
            ->assertSessionHasErrors(['tanggal', 'persentase']);

        // dokumentasi milik kegiatan lain → 404
        $this->post(route('pembangunan.store'), $this->inputValid(['judul' => 'Kegiatan Lain']));
        $lain = Pembangunan::where('judul', 'Kegiatan Lain')->firstOrFail();
        $dok = $p->dokumentasi()->firstOrFail();
        $this->delete(route('pembangunan.dokumentasi.destroy', [$lain, $dok]))->assertNotFound();
    }

    public function test_gagal_sistem_rollback_dan_flash_gagal(): void
    {
        Pembangunan::creating(fn () => throw new \RuntimeException('DB mati'));

        $this->from(route('pembangunan.create'))->post(route('pembangunan.store'), $this->inputValid())
            ->assertRedirect(route('pembangunan.create'))->assertSessionHas('gagal');
        $this->assertDatabaseCount('pembangunan', 0);
    }

    public function test_publik_hanya_terbit_dan_detail(): void
    {
        $this->post(route('pembangunan.store'), $this->inputValid());
        $this->post(route('pembangunan.store'), $this->inputValid(['judul' => 'Gorong-gorong Rahasia', 'status_publikasi' => 'Draf']));
        $p = Pembangunan::where('status_publikasi', 'Terbit')->firstOrFail();
        $this->post(route('pembangunan.dokumentasi.store', $p), ['tanggal' => '2026-03-01', 'persentase' => 60, 'keterangan' => 'Lapis pondasi selesai']);

        auth()->logout();
        $this->get(route('web.pembangunan'))->assertOk()
            ->assertSee('Pengaspalan Jalan Lingkungan RT 02')->assertDontSee('Gorong-gorong Rahasia')->assertSee('Rp 185.000.000');
        $this->get(route('web.pembangunan', ['status' => 'Berjalan']))->assertOk()->assertSee('Pengaspalan Jalan Lingkungan RT 02');
        $this->get(route('web.pembangunan', ['status' => 'Selesai']))->assertOk()->assertDontSee('Pengaspalan Jalan Lingkungan RT 02');
        $this->get(route('web.pembangunan.detail', $p->slug))->assertOk()
            ->assertSee('Lapis pondasi selesai')->assertSee('60%')->assertSee('data-peta', false);
        $this->get(route('web.pembangunan.detail', 'gorong-gorong-rahasia'))->assertNotFound();
    }

    public function test_izin_modul_pembangunan(): void
    {
        $this->post(route('pembangunan.store'), $this->inputValid());
        $p = Pembangunan::firstOrFail();

        $lihat = $this->buatPeran('Pemantau', ['pembangunan' => ['lihat']]);
        $this->actingAs($this->buatPengguna($lihat, ['username' => 'pantau']));
        $this->get(route('pembangunan.index'))->assertOk()->assertDontSee(route('pembangunan.create'));
        $this->get(route('pembangunan.show', $p))->assertOk()->assertDontSee('Catat Progres');
        $this->post(route('pembangunan.dokumentasi.store', $p), ['tanggal' => '2026-03-01', 'persentase' => 10])->assertForbidden();
        $this->get(route('pembangunan.create'))->assertForbidden();
    }

    public function test_peran_lama_mendapat_izin_dari_wilayah(): void
    {
        $izin = HakAkses::denganIzinPembangunanPeta(['wilayah' => ['lihat', 'ubah'], 'penduduk' => ['lihat']]);
        $this->assertSame(['lihat', 'ubah'], $izin['pembangunan']);
        $this->assertSame(['lihat', 'ubah'], $izin['peta']);
        $this->assertArrayNotHasKey('pembangunan', HakAkses::denganIzinPembangunanPeta(['penduduk' => ['lihat']]));
        $this->assertSame(['lihat'], HakAkses::denganIzinPembangunanPeta(['wilayah' => ['lihat'], 'peta' => ['lihat']])['peta']);
    }
}
