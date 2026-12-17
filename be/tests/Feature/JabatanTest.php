<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use Database\Seeders\JabatanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class JabatanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(JabatanSeeder::class);
    }

    private function j(string $nama): Jabatan
    {
        return Jabatan::where('nama', $nama)->firstOrFail();
    }

    private function dataValid(array $ubah = []): array
    {
        return array_merge([
            'nama' => 'Kaur Pembangunan',
            'kode' => 'kaur bang',
            'jabatan_atasan_id' => $this->j('Sekretaris Desa')->id,
            'status' => 'Aktif',
            'tupoksi' => 'Mengelola administrasi pembangunan desa.',
            'bagan_tingkat' => '3',
            'bagan_offset' => '25',
            'bagan_layout' => 'Tidak Ada Layout',
            'bagan_warna' => '#37b877',
            'urutan' => '',
        ], $ubah);
    }

    public function test_seeder_sesuai_json_dan_hierarki(): void
    {
        $this->assertSame(12, Jabatan::count());
        $this->assertNull($this->j('Kepala Desa')->jabatan_atasan_id);
        $this->assertSame('Sekretaris Desa', $this->j('Kaur Keuangan')->atasan->nama);
        $this->assertSame(['total' => 12, 'aktif' => 12, 'terisi' => 0, 'lowong' => 12], Jabatan::stats());

        // Turunan Sekdes = 3 Kaur; turunan Kades = semua selain dirinya
        $this->assertCount(3, $this->j('Sekretaris Desa')->idTurunan());
        $this->assertCount(11, $this->j('Kepala Desa')->idTurunan());
    }

    public function test_list_pencarian_dan_urut(): void
    {
        $baris = fn (string $nama) => 'aria-label="Rincian '.e($nama).'"';

        $this->get(route('jabatan.index'))->assertOk()
            ->assertSee('Master')->assertSee($baris('Kepala Desa'), false)->assertSee('— (Puncak)');

        $this->get(route('jabatan.index', ['q' => 'kaur']))->assertOk()
            ->assertSee($baris('Kaur Keuangan'), false)->assertDontSee($baris('Kepala Desa'), false);
        $this->get(route('jabatan.index', ['q' => 'KADUS-MAWA']))->assertOk()
            ->assertSee($baris('Kepala Dusun Mawar'), false)->assertDontSee($baris('Kaur Keuangan'), false);

        $this->get(route('jabatan.index', ['sort' => 'nama', 'dir' => 'asc']))->assertOk()
            ->assertSeeInOrder([$baris('Kasi Kesejahteraan'), $baris('Kaur Keuangan'), $baris('Sekretaris Desa')], false);
        // kolom sort liar diabaikan (urutan default)
        $this->get(route('jabatan.index', ['sort' => 'id;drop', 'dir' => 'x']))->assertOk()
            ->assertSeeInOrder([$baris('Kepala Desa'), $baris('Sekretaris Desa')], false);
    }

    public function test_tambah_jabatan_dengan_normalisasi(): void
    {
        $this->get(route('jabatan.create'))->assertOk()->assertSee('Tambah')->assertSee('id="orgData"', false);

        $this->post(route('jabatan.store'), $this->dataValid())
            ->assertRedirect(route('jabatan.index'))->assertSessionHas('sukses');

        $j = $this->j('Kaur Pembangunan');
        $this->assertSame('KAUR-BANG', $j->kode);
        $this->assertSame('25%', $j->bagan_offset);
        $this->assertSame('#37B877', $j->bagan_warna);
        $this->assertSame(3, $j->bagan_tingkat);
        $this->assertSame(13, $j->urutan); // urutan kosong → paling akhir
        $this->assertSame('Sekretaris Desa', $j->atasan->nama);
    }

    public function test_tambah_ditolak_bila_tidak_valid(): void
    {
        $this->post(route('jabatan.store'), $this->dataValid(['nama' => '']))->assertSessionHasErrors('nama');
        $this->post(route('jabatan.store'), $this->dataValid(['nama' => 'kepala desa']))->assertSessionHasErrors('nama');
        $this->post(route('jabatan.store'), $this->dataValid(['kode' => 'kades']))->assertSessionHasErrors('kode');
        $this->post(route('jabatan.store'), $this->dataValid(['kode' => 'KAUR/BANG']))->assertSessionHasErrors('kode');
        $this->post(route('jabatan.store'), $this->dataValid(['jabatan_atasan_id' => 9999]))->assertSessionHasErrors('jabatan_atasan_id');
        $this->post(route('jabatan.store'), $this->dataValid(['status' => 'Cuti']))->assertSessionHasErrors('status');
        $this->post(route('jabatan.store'), $this->dataValid(['bagan_layout' => 'Melingkar']))->assertSessionHasErrors('bagan_layout');
        $this->post(route('jabatan.store'), $this->dataValid(['bagan_warna' => 'hijau']))->assertSessionHasErrors('bagan_warna');
        $this->post(route('jabatan.store'), $this->dataValid(['bagan_offset' => 'kiri']))->assertSessionHasErrors('bagan_offset');
        $this->post(route('jabatan.store'), $this->dataValid(['bagan_tingkat' => '0']))->assertSessionHasErrors('bagan_tingkat');

        $this->assertSame(12, Jabatan::count());
    }

    public function test_error_validasi_tampil_di_form_dan_popup_server(): void
    {
        $this->from(route('jabatan.create'))->followingRedirects()
            ->post(route('jabatan.store'), $this->dataValid(['nama' => 'Kepala Desa']))
            ->assertOk()
            ->assertSee('id="sdServerErrors"', false)
            ->assertSee('sudah dipakai jabatan lain')
            ->assertSee('value="Kepala Desa"', false);
    }

    public function test_ubah_jabatan_dan_tolak_struktur_melingkar(): void
    {
        $sekdes = $this->j('Sekretaris Desa');
        $kaur = $this->j('Kaur Keuangan');

        $this->get(route('jabatan.edit', $sekdes))->assertOk()
            ->assertSee('Ubah')->assertSee('value="Sekretaris Desa"', false)
            // dropdown atasan tidak memuat dirinya & bawahannya
            ->assertDontSee('<option value="'.$kaur->id.'"', false)
            ->assertDontSee('<option value="'.$sekdes->id.'"', false);

        $this->put(route('jabatan.update', $sekdes), $this->dataValid(['nama' => 'Sekretaris Desa', 'kode' => 'SEKDES', 'jabatan_atasan_id' => $kaur->id]))
            ->assertSessionHasErrors('jabatan_atasan_id');
        $this->put(route('jabatan.update', $sekdes), $this->dataValid(['nama' => 'Sekretaris Desa', 'kode' => 'SEKDES', 'jabatan_atasan_id' => $sekdes->id]))
            ->assertSessionHasErrors('jabatan_atasan_id');

        // Nama & kode sama dgn dirinya sendiri boleh; urutan kosong → tetap
        $this->put(route('jabatan.update', $sekdes), $this->dataValid([
            'nama' => 'Sekretaris Desa', 'kode' => 'SEKDES', 'jabatan_atasan_id' => $this->j('Kepala Desa')->id, 'status' => 'Nonaktif',
        ]))->assertRedirect(route('jabatan.index'))->assertSessionHas('sukses');

        $sekdes->refresh();
        $this->assertSame(['Nonaktif', 2, '#37B877'], [$sekdes->status, $sekdes->urutan, $sekdes->bagan_warna]);
        $this->assertSame(11, Jabatan::stats()['aktif']);
    }

    public function test_hapus_ditolak_bila_masih_atasan_atau_dipakai_perangkat(): void
    {
        $sekdes = $this->j('Sekretaris Desa');
        $this->delete(route('jabatan.destroy', $sekdes))->assertSessionHas('gagal');
        $this->assertModelExists($sekdes);

        $kaur = $this->j('Kaur Keuangan');
        $this->delete(route('jabatan.destroy', $kaur))->assertRedirect(route('jabatan.index'))->assertSessionHas('sukses');
        $this->assertModelMissing($kaur);

        // Simulasi tabel pemerintah_desa (modul berikutnya): jabatan dipakai → ditolak
        Schema::create('pemerintah_desa', function ($t) {
            $t->id();
            $t->foreignId('jabatan_id')->nullable();
            $t->string('status')->default('Aktif');
        });
        $kasi = $this->j('Kasi Pelayanan');
        DB::table('pemerintah_desa')->insert(['jabatan_id' => $kasi->id]);

        $this->assertSame(1, Jabatan::stats()['terisi']);
        $this->delete(route('jabatan.destroy', $kasi))->assertSessionHas('gagal');
        $this->assertModelExists($kasi);
    }

    public function test_urutan_naik_turun(): void
    {
        $urut = fn () => Jabatan::query()->urut(null, null)->limit(3)->pluck('nama')->all();

        $this->put(route('jabatan.urutan', $this->j('Kaur Keuangan')), ['arah' => 'naik'])->assertRedirect();
        $this->assertSame(['Kepala Desa', 'Kaur Keuangan', 'Sekretaris Desa'], $urut());

        $this->put(route('jabatan.urutan', $this->j('Kepala Desa')), ['arah' => 'naik']); // sudah teratas
        $this->assertSame(['Kepala Desa', 'Kaur Keuangan', 'Sekretaris Desa'], $urut());
        $this->assertSame(range(1, 12), Jabatan::orderBy('urutan')->pluck('urutan')->all());

        $this->put(route('jabatan.urutan', $this->j('Kaur Keuangan')), ['arah' => 'atas'])->assertSessionHasErrors('arah');
    }

    public function test_data_bagan_organisasi(): void
    {
        $kades = $this->j('Kepala Desa');
        $sekdes = $this->j('Sekretaris Desa');
        $bagan = Jabatan::dataBagan();

        $this->assertCount(12, $bagan['nodes']);
        $this->assertCount(11, $bagan['links']);
        $this->assertContains(['j'.$kades->id, 'j'.$sekdes->id], $bagan['links']);
        // warna putih default diganti warna tema (teks putih tetap terbaca)
        $node = collect($bagan['nodes'])->firstWhere('id', 'j'.$sekdes->id);
        $this->assertSame('#198754', $node['color']);
        $this->assertSame('hanging', $node['layout']); // punya bawahan

        // Mode ubah: node diri dikeluarkan, tapi link ke bawahannya tetap ada
        $ubah = Jabatan::dataBagan($sekdes->id);
        $this->assertCount(11, $ubah['nodes']);
        $this->assertSame('j'.$sekdes->id, $ubah['self']);
        $this->assertContains(['j'.$sekdes->id, 'j'.$this->j('Kaur Keuangan')->id], $ubah['links']);
    }

    public function test_simpan_gagal_sistem_flash_gagal(): void
    {
        Jabatan::creating(fn () => throw new \RuntimeException('DB down'));

        $this->from(route('jabatan.create'))
            ->post(route('jabatan.store'), $this->dataValid())
            ->assertRedirect(route('jabatan.create'))
            ->assertSessionHas('gagal');

        $this->assertSame(12, Jabatan::count());
    }

    public function test_ekspor_dan_menu(): void
    {
        $this->get(route('jabatan.ekspor', ['format' => 'excel']))->assertOk()->assertDownload();
        $this->get(route('jabatan.ekspor', ['format' => 'pdf', 'q' => 'kaur']))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/jabatan/ekspor/csv')->assertNotFound();

        $this->get(route('jabatan.index'))->assertOk()
            ->assertSee('<li class="breadcrumb-item active" aria-current="page">Jabatan</li>', false)
            ->assertSee('href="'.route('jabatan.index').'"', false);
    }
}
