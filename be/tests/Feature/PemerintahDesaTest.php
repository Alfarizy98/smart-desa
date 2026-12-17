<?php

namespace Tests\Feature;

use App\Http\Requests\CetakSuratRequest;
use App\Models\IdentitasDesa;
use App\Models\Jabatan;
use App\Models\PemerintahDesa;
use App\Models\Penduduk;
use Database\Seeders\IdentitasDesaSeeder;
use Database\Seeders\JabatanSeeder;
use Database\Seeders\PemerintahDesaSeeder;
use Database\Seeders\PendudukSeeder;
use Database\Seeders\ReferensiSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PemerintahDesaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, IdentitasDesaSeeder::class, WilayahSeeder::class,
            PendudukSeeder::class, JabatanSeeder::class, PemerintahDesaSeeder::class]);
    }

    private function p(string $nama): PemerintahDesa
    {
        return PemerintahDesa::where('nama', $nama)->firstOrFail();
    }

    private function jabatanId(string $nama): int
    {
        return Jabatan::where('nama', $nama)->value('id');
    }

    private function dataValid(array $ubah = []): array
    {
        $warga = Penduduk::query()->whereNotNull('nik')->orderBy('id')->firstOrFail();

        return array_merge([
            'nik' => $warga->nik,
            'nama' => 'Hendra Gunawan',
            'gelar_depan' => '',
            'gelar_belakang' => 'S.T.',
            'nama_dengan_gelar' => '',
            'tag_id_card' => 'TAG2000',
            'tempat_lahir' => 'Cianjur',
            'tanggal_lahir' => '1990-05-12',
            'jenis_kelamin' => 'L',
            'pendidikan' => 'Diploma IV/Strata I',
            'agama' => 'Islam',
            'nipd' => '2020013',
            'nip' => '',
            'pangkat_golongan' => '',
            'no_sk_pengangkatan' => '141/13/Kep-DS/2026',
            'tanggal_sk_pengangkatan' => '2026-01-10',
            'no_sk_pemberhentian' => '',
            'tanggal_sk_pemberhentian' => '',
            'masa_jabatan' => '6 Tahun',
            'status_pegawai' => 'Aktif',
            'jabatan_id' => $this->jabatanId('Kasi Kesejahteraan'),
            'urutan' => '',
        ], $ubah);
    }

    public function test_seeder_sesuai_json_relasi_dan_statistik(): void
    {
        $this->assertSame(12, PemerintahDesa::count());
        $kades = $this->p('Sudirman');
        $this->assertSame('Kepala Desa', $kades->jabatan->nama);
        $this->assertSame('H. Sudirman, S.Sos', $kades->nama_lengkap);
        $this->assertNotNull($kades->penduduk_id); // NIK ada di data penduduk → ter-relasi
        $this->assertSame('Nonaktif', $this->p('Yanti Herawati')->status_pegawai);
        $this->assertSame(['total' => 12, 'aktif' => 11, 'l' => 9, 'p' => 3], PemerintahDesa::stats());

        // Modul Jabatan kini membaca jumlah pegawai aktif yang nyata
        $this->assertSame(['total' => 12, 'aktif' => 12, 'terisi' => 11, 'lowong' => 1], Jabatan::stats());
    }

    public function test_list_filter_dan_pencarian(): void
    {
        $baris = fn (string $nama) => 'aria-label="Rincian '.e($nama).'"';

        $this->get(route('pemerintah-desa.index'))->assertOk()
            ->assertSee('Pemerintah')->assertSee('H. Sudirman, S.Sos')->assertSee($baris('Endang Kusnadi'), false);

        $this->get(route('pemerintah-desa.index', ['status' => 'Nonaktif']))->assertOk()
            ->assertSee($baris('Yanti Herawati'), false)->assertDontSee($baris('Sudirman'), false);

        $this->get(route('pemerintah-desa.index', ['jenis_kelamin' => 'P']))->assertOk()
            ->assertSee($baris('Siti Rohmah'), false)->assertDontSee($baris('Rudi Hartono'), false);

        $this->get(route('pemerintah-desa.index', ['jabatan' => 'Sekretaris Desa']))->assertOk()
            ->assertSee($baris('Ujang Suherman'), false)->assertDontSee($baris('Ujang Solihin'), false);

        $this->get(route('pemerintah-desa.index', ['pendidikan' => 'SMP/Sederajat']))->assertOk()
            ->assertSee($baris('Ujang Solihin'), false)->assertDontSee($baris('Endang Kusnadi'), false);

        // q: nama, NIK, atau nama jabatan
        $this->get(route('pemerintah-desa.index', ['q' => 'dusun mawar']))->assertOk()
            ->assertSee($baris('Dadang Supriatna'), false)->assertDontSee($baris('Asep Sunarya'), false);
        $this->get(route('pemerintah-desa.index', ['q' => '3203020202170007']))->assertOk()
            ->assertSee($baris('Sudirman'), false);
    }

    public function test_tambah_perangkat_dengan_foto(): void
    {
        Storage::fake('public');
        $data = $this->dataValid(['foto' => UploadedFile::fake()->image('foto.jpg', 200, 260)]);

        $this->get(route('pemerintah-desa.create'))->assertOk()->assertSee('Simpan Perangkat');
        $this->post(route('pemerintah-desa.store'), $data)
            ->assertRedirect(route('pemerintah-desa.index'))->assertSessionHas('sukses');

        $p = $this->p('Hendra Gunawan');
        $this->assertSame('Hendra Gunawan, S.T.', $p->nama_dengan_gelar); // disusun otomatis
        $this->assertSame(Penduduk::where('nik', $data['nik'])->value('id'), $p->penduduk_id);
        $this->assertSame(13, $p->urutan); // urutan kosong → paling akhir
        $this->assertSame('2026-01-10', $p->tanggal_sk_pengangkatan->format('Y-m-d'));
        Storage::disk('public')->assertExists($p->foto);
        $this->assertStringStartsWith('pemerintah-desa/', $p->foto);
    }

    public function test_validasi_ditolak_dan_popup_error_server(): void
    {
        $this->from(route('pemerintah-desa.create'))->post(route('pemerintah-desa.store'), $this->dataValid([
            'nik' => '12345', 'jenis_kelamin' => '', 'pendidikan' => 'S4', 'agama' => 'Lainnya',
            'tanggal_lahir' => now()->addDay()->format('Y-m-d'), 'jabatan_id' => 99999,
            'nip' => 'abc', 'foto' => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf'),
        ]))->assertRedirect(route('pemerintah-desa.create'))
            ->assertSessionHasErrors(['nik', 'jenis_kelamin', 'pendidikan', 'agama', 'tanggal_lahir', 'jabatan_id', 'nip', 'foto']);

        // NIK 16 digit tapi tak terdaftar sebagai warga
        $this->post(route('pemerintah-desa.store'), $this->dataValid(['nik' => '9999999999999999']))
            ->assertSessionHasErrors('nik');

        // Jabatan nonaktif tidak bisa dipilih
        Jabatan::where('nama', 'Kasi Pelayanan')->update(['status' => 'Nonaktif']);
        $this->post(route('pemerintah-desa.store'), $this->dataValid(['jabatan_id' => $this->jabatanId('Kasi Pelayanan')]))
            ->assertSessionHasErrors('jabatan_id');

        $this->assertSame(12, PemerintahDesa::count());

        // Error server tampil sebagai popup (#sdServerErrors) di halaman form + isian lama utuh
        $this->followingRedirects()->from(route('pemerintah-desa.create'))
            ->post(route('pemerintah-desa.store'), $this->dataValid(['nik' => '12']))
            ->assertOk()->assertSee('id="sdServerErrors"', false)->assertSee('value="Hendra Gunawan"', false);
    }

    public function test_kades_sekdes_hanya_satu_pemegang_aktif(): void
    {
        $kades = $this->jabatanId('Kepala Desa');

        $this->post(route('pemerintah-desa.store'), $this->dataValid(['jabatan_id' => $kades]))
            ->assertSessionHasErrors(['jabatan_id' => 'Jabatan Kepala Desa masih dipegang H. Sudirman, S.Sos (aktif). Isi SK pemberhentian perangkat tersebut terlebih dahulu.']);

        // Mengedit pemegangnya sendiri tetap boleh
        $p = $this->p('Sudirman');
        $this->put(route('pemerintah-desa.update', $p), $this->dataValid([
            'nik' => $p->nik, 'nama' => 'Sudirman', 'gelar_depan' => 'H.', 'gelar_belakang' => 'S.Sos', 'jabatan_id' => $kades,
        ]))->assertSessionHasNoErrors();

        // Jabatan lain (mis. Kepala Dusun) boleh lebih dari satu & perangkat nonaktif tidak dihitung
        $this->post(route('pemerintah-desa.store'), $this->dataValid(['jabatan_id' => $kades, 'status_pegawai' => 'Nonaktif']))
            ->assertSessionHasNoErrors();
    }

    public function test_sk_pemberhentian_berlaku_otomatis_nonaktif(): void
    {
        $p = $this->p('Rudi Hartono');
        $this->put(route('pemerintah-desa.update', $p), $this->dataValid([
            'nik' => $p->nik, 'nama' => 'Rudi Hartono', 'jabatan_id' => $p->jabatan_id,
            'tanggal_sk_pengangkatan' => '2022-08-15',
            'no_sk_pemberhentian' => '141/20/Kep-DS/2026', 'tanggal_sk_pemberhentian' => now()->format('Y-m-d'),
            'status_pegawai' => 'Aktif',
        ]))->assertRedirect(route('pemerintah-desa.index'));

        $this->assertSame('Nonaktif', $p->fresh()->status_pegawai);

        // Pemberhentian sebelum pengangkatan ditolak
        $this->put(route('pemerintah-desa.update', $p), $this->dataValid([
            'nik' => $p->nik, 'jabatan_id' => $p->jabatan_id,
            'tanggal_sk_pengangkatan' => '2022-08-15', 'tanggal_sk_pemberhentian' => '2020-01-01',
        ]))->assertSessionHasErrors('tanggal_sk_pemberhentian');
    }

    public function test_ubah_perangkat_dan_ganti_foto(): void
    {
        Storage::fake('public');
        $p = $this->p('Siti Rohmah');
        Storage::disk('public')->put('pemerintah-desa/lama.jpg', 'x');
        $p->update(['foto' => 'pemerintah-desa/lama.jpg']);

        $this->get(route('pemerintah-desa.edit', $p))->assertOk()
            ->assertSee('Perbarui Perangkat')->assertSee('value="Siti Rohmah"', false)
            ->assertSee('name="_method" value="PUT"', false);

        $this->put(route('pemerintah-desa.update', $p), $this->dataValid([
            'nik' => $p->nik, 'nama' => 'Siti Rohmah', 'gelar_belakang' => 'A.Md', 'jenis_kelamin' => 'P',
            'jabatan_id' => $p->jabatan_id, 'urutan' => '', 'foto' => UploadedFile::fake()->image('baru.png'),
        ]))->assertRedirect(route('pemerintah-desa.index'));

        $p->refresh();
        $this->assertSame('Siti Rohmah, A.Md', $p->nama_lengkap);
        $this->assertSame(3, $p->urutan); // urutan kosong saat ubah → tetap
        Storage::disk('public')->assertMissing('pemerintah-desa/lama.jpg');
        Storage::disk('public')->assertExists($p->foto);
    }

    public function test_hapus_hanya_perangkat_nonaktif(): void
    {
        $aktif = $this->p('Sudirman');
        $this->delete(route('pemerintah-desa.destroy', $aktif))->assertSessionHas('gagal');
        $this->assertModelExists($aktif);

        $nonaktif = $this->p('Yanti Herawati');
        $this->delete(route('pemerintah-desa.destroy', $nonaktif))
            ->assertRedirect(route('pemerintah-desa.index'))->assertSessionHas('sukses');
        $this->assertModelMissing($nonaktif);
    }

    public function test_urutan_naik_turun(): void
    {
        $urut = fn () => PemerintahDesa::query()->urut(null, null)->limit(3)->pluck('nama')->all();

        $this->put(route('pemerintah-desa.urutan', $this->p('Siti Rohmah')), ['arah' => 'naik'])->assertRedirect();
        $this->assertSame(['Sudirman', 'Siti Rohmah', 'Ujang Suherman'], $urut());

        $this->put(route('pemerintah-desa.urutan', $this->p('Sudirman')), ['arah' => 'naik']); // sudah teratas
        $this->assertSame(['Sudirman', 'Siti Rohmah', 'Ujang Suherman'], $urut());

        $this->put(route('pemerintah-desa.urutan', $this->p('Sudirman')), ['arah' => 'turun']);
        $this->assertSame(['Siti Rohmah', 'Sudirman', 'Ujang Suherman'], $urut());
    }

    public function test_simpan_gagal_sistem_flash_gagal(): void
    {
        PemerintahDesa::creating(fn () => throw new \RuntimeException('DB down'));

        $this->from(route('pemerintah-desa.create'))
            ->post(route('pemerintah-desa.store'), $this->dataValid())
            ->assertRedirect(route('pemerintah-desa.create'))
            ->assertSessionHas('gagal');

        $this->assertSame(12, PemerintahDesa::count());
    }

    public function test_penanda_tangan_surat_dari_pemerintah_desa(): void
    {
        // Bedakan isian cadangan Identitas Desa agar sumber nama terbukti
        IdentitasDesa::ambil()->update(['nama_kepala_desa' => 'Kades Cadangan', 'nama_sekretaris' => 'Sekdes Cadangan']);

        $ttd = CetakSuratRequest::penandatangan();
        $this->assertSame('H. Sudirman, S.Sos', $ttd['kades']['nama']);
        $this->assertSame('Kepala Desa', $ttd['kades']['jabatan']);
        $this->assertSame('Ujang Suherman', $ttd['sekdes']['nama']);

        // Kades diberhentikan & belum ada pengganti → cadangan dari Identitas Desa
        $this->p('Sudirman')->update(['status_pegawai' => 'Nonaktif']);
        $ttd = CetakSuratRequest::penandatangan();
        $this->assertSame('Kades Cadangan', $ttd['kades']['nama']);
        $this->assertSame('Ujang Suherman', $ttd['sekdes']['nama']);

        // Pengganti dilantik → langsung jadi penanda tangan (nama bergelar disusun otomatis)
        $this->post(route('pemerintah-desa.store'), $this->dataValid([
            'nama' => 'Hendra Gunawan', 'gelar_depan' => 'Drs.', 'gelar_belakang' => '', 'jabatan_id' => $this->jabatanId('Kepala Desa'),
        ]))->assertSessionHasNoErrors();
        $this->assertSame('Drs. Hendra Gunawan', CetakSuratRequest::penandatangan()['kades']['nama']);
    }

    public function test_cari_penduduk_detail_untuk_isi_otomatis(): void
    {
        $warga = Penduduk::query()->whereNotNull('nik')->orderBy('id')->firstOrFail();

        $this->getJson(route('penduduk.cari', ['q' => $warga->nik, 'detail' => 1]))->assertOk()
            ->assertJsonFragment(['nik' => $warga->nik, 'nama' => $warga->nama, 'jenis_kelamin' => $warga->jenis_kelamin]);

        // Tanpa detail: bentuk lama {id, nik, text} tidak berubah
        $item = $this->getJson(route('penduduk.cari', ['q' => $warga->nik]))->json(0);
        $this->assertSame(['id', 'nik', 'text'], array_keys($item));
    }

    public function test_ekspor_biodata_dan_menu(): void
    {
        $this->get(route('pemerintah-desa.ekspor', ['format' => 'excel']))->assertOk()
            ->assertHeader('content-disposition');
        $pdf = $this->get(route('pemerintah-desa.ekspor', ['format' => 'pdf', 'status' => 'Aktif']));
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $bio = $this->get(route('pemerintah-desa.biodata', $this->p('Sudirman')));
        $bio->assertOk();
        $this->assertStringStartsWith('%PDF', $bio->getContent());

        // Sidebar → modul ini aktif; Jabatan menautkan angka pegawai ke sini
        $this->get(route('pemerintah-desa.index'))
            ->assertSee('href="'.route('pemerintah-desa.index').'" class="sidebar__link  active', false);
        $this->get(route('jabatan.index'))
            ->assertSee(route('pemerintah-desa.index', ['jabatan' => 'Kepala Desa']), false);
    }
}
