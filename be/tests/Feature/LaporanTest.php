<?php

namespace Tests\Feature;

use App\Exports\LaporanExport;
use App\Models\Kelahiran;
use App\Models\Kematian;
use App\Models\Mutasi;
use App\Models\Penduduk;
use App\Models\Pengaduan;
use App\Models\Surat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private function buatDataContoh(): void
    {
        Penduduk::create([
            'nik' => '3201010101900001',
            'nama' => 'Budi Santoso',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1990-01-01',
            'agama' => 'Islam',
            'pendidikan_kk' => 'SLTA/Sederajat',
            'pekerjaan' => 'Petani',
            'status_kawin' => 'Kawin',
            'status_dasar' => 'hidup',
            'status_warga' => 'warga',
        ]);
        Penduduk::create([
            'nik' => '3201010202950002',
            'nama' => 'Siti Aminah',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '1995-02-02',
            'agama' => 'Islam',
            'pendidikan_kk' => 'Strata I',
            'pekerjaan' => 'Guru',
            'status_kawin' => 'Kawin',
            'status_dasar' => 'hidup',
            'status_warga' => 'warga',
        ]);

        Kelahiran::create([
            'nama_anak' => 'Bayi Pertama',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2026-07-10',
            'status' => 'Tercatat',
        ]);

        Kematian::create([
            'nik' => '3201010101400009',
            'nama' => 'Warga Lansia',
            'jenis_kelamin' => 'P',
            'tanggal_mati' => '2026-07-12',
            'status' => 'Tercatat',
        ]);

        Mutasi::create([
            'nik' => '3201010101880005',
            'nama' => 'Pendatang Baru',
            'jenis_kelamin' => 'L',
            'jenis_mutasi' => 'Pindah Masuk',
            'tanggal' => '2026-07-15',
            'status' => 'Tercatat',
        ]);

        Surat::create([
            'no_surat' => '470/001/VII/2026',
            'nama_surat' => 'Surat Keterangan Domisili',
            'nama_pemohon' => 'Budi Santoso',
            'nik_pemohon' => '3201010101900001',
            'tanggal' => '2026-07-18',
            'status' => 'Selesai',
        ]);

        Pengaduan::create([
            'kode_tiket' => 'ADU-2026-0001',
            'nama_pelapor' => 'Budi Santoso',
            'kategori' => 'Infrastruktur',
            'judul' => 'Jalan berlubang',
            'isi' => 'Mohon perbaikan jalan dusun.',
            'tanggal_lapor' => '2026-07-20',
            'status' => 'Diproses',
        ]);
    }

    public function test_semua_tab_laporan_tampil_dengan_data_akurat(): void
    {
        $this->buatDataContoh();

        // Tab 1: Kependudukan & Peristiwa
        $this->get(route('laporan.index', ['tab' => 'kependudukan', 'tahun' => 2026, 'bulan' => 7]))
            ->assertOk()
            ->assertSee('Laporan Kependudukan &amp; Peristiwa', false)
            ->assertSee('Juli 2026')
            ->assertSee('Peristiwa Kelahiran')
            ->assertSee('Mutasi Pindah Masuk');

        // Tab 2: Demografi (kelompok agama & umur)
        $this->get(route('laporan.index', ['tab' => 'demografi', 'kelompok' => 'agama']))
            ->assertOk()
            ->assertSee('Laporan Demografi Penduduk — Agama')
            ->assertSee('Islam');

        $this->get(route('laporan.index', ['tab' => 'demografi', 'kelompok' => 'umur']))
            ->assertOk()
            ->assertSee('25–44 Tahun (Dewasa Muda)');

        // Tab 3: Layanan Surat
        $this->get(route('laporan.index', ['tab' => 'surat', 'tahun' => 2026, 'bulan' => 7]))
            ->assertOk()
            ->assertSee('Laporan Rekap Layanan Surat')
            ->assertSee('Surat Keterangan Domisili');

        // Tab 4: Pengaduan Warga
        $this->get(route('laporan.index', ['tab' => 'pengaduan', 'tahun' => 2026, 'bulan' => 7]))
            ->assertOk()
            ->assertSee('Laporan Rekap Pengaduan Warga')
            ->assertSee('Infrastruktur');
    }

    public function test_ekspor_excel_dan_pdf_berhasil(): void
    {
        $this->buatDataContoh();

        Excel::fake();
        $this->get(route('laporan.ekspor', ['format' => 'excel', 'tab' => 'kependudukan', 'tahun' => 2026, 'bulan' => 7]))
            ->assertOk();
        Excel::assertDownloaded('laporan-kependudukan-2026-07.xlsx', fn (LaporanExport $e) => count($e->array()) === 6);

        $pdf = $this->get(route('laporan.ekspor', ['format' => 'pdf', 'tab' => 'surat', 'tahun' => 2026]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
    }

    public function test_hak_akses_laporan_ditegakkan(): void
    {
        $tanpaIzin = $this->buatPeran('Operator Biasa', ['penduduk' => ['lihat']]);
        $this->actingAs($this->buatPengguna($tanpaIzin, ['username' => 'op1']));

        $this->get(route('laporan.index'))->assertForbidden();
        $this->get(route('laporan.ekspor', ['format' => 'pdf']))->assertForbidden();

        $bolehLaporan = $this->buatPeran('Analis', ['laporan' => ['lihat']]);
        $this->actingAs($this->buatPengguna($bolehLaporan, ['username' => 'analis']));

        $this->get(route('laporan.index'))->assertOk();
    }
}
