<?php

namespace Database\Seeders;

use App\Models\Lembaga;
use App\Models\Penduduk;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/** Contoh lembaga desa + pengurus/anggota diambil dari penduduk (warga hidup). */
class LembagaSeeder extends Seeder
{
    public function run(): void
    {
        if (Lembaga::exists()) {
            return;
        }

        $warga = Penduduk::where('status_dasar', 'hidup')->whereNotNull('tanggal_lahir')->get(['id', 'jenis_kelamin', 'tanggal_lahir']);
        $dewasa = $warga->filter(fn ($p) => $p->tanggal_lahir->age >= 17);

        $data = [
            ['BPD', 'Badan Permusyawaratan Desa', 'Menampung aspirasi masyarakat, membahas dan menyepakati rancangan peraturan desa, serta mengawasi kinerja kepala desa.', $dewasa->filter(fn ($p) => $p->tanggal_lahir->age >= 25), 7],
            ['LPM', 'Lembaga Pemberdayaan Masyarakat', 'Mitra pemerintah desa dalam menyusun rencana pembangunan partisipatif dan menggerakkan swadaya gotong royong.', $dewasa, 9],
            ['PKK', 'Tim Penggerak PKK Desa', 'Pemberdayaan dan kesejahteraan keluarga melalui 10 program pokok PKK.', $dewasa->where('jenis_kelamin', 'P'), 12],
            ['Karang Taruna', 'Karang Taruna Tunas Harapan', 'Wadah pengembangan generasi muda di bidang kesejahteraan sosial, olahraga, dan kewirausahaan.', $warga->filter(fn ($p) => $p->tanggal_lahir->age >= 13 && $p->tanggal_lahir->age <= 45), 10],
            ['Posyandu', 'Posyandu Melati', 'Pelayanan kesehatan dasar ibu, balita, dan lansia setiap bulan.', $dewasa->where('jenis_kelamin', 'P'), 6],
            ['Linmas', 'Satuan Perlindungan Masyarakat', 'Membantu ketenteraman, ketertiban, dan penanggulangan bencana di desa.', $dewasa->where('jenis_kelamin', 'L'), 8],
        ];

        foreach ($data as $i => [$kategori, $nama, $deskripsi, $calon, $jumlah]) {
            $lembaga = Lembaga::create([
                'kode' => sprintf('LMB-%03d', $i + 1),
                'nama' => $nama,
                'kategori' => $kategori,
                'no_sk' => sprintf('%03d/SK/DS/%s', 140 + $i, now()->subYears(2)->year),
                'tanggal_sk' => now()->subYears(2)->startOfYear()->addDays(10 + $i * 7),
                'alamat' => 'Kantor Desa',
                'deskripsi' => $deskripsi,
                'status' => 'Aktif',
            ]);

            $this->isiAnggota($lembaga, $calon->shuffle()->take($jumlah)->values());
        }
    }

    private function isiAnggota(Lembaga $lembaga, Collection $orang): void
    {
        $jabatan = ['Ketua', 'Sekretaris', 'Bendahara'];

        foreach ($orang as $n => $p) {
            $lembaga->anggota()->create([
                'penduduk_id' => $p->id,
                'jabatan' => $jabatan[$n] ?? 'Anggota',
                'no_anggota' => sprintf('%s-%02d', $lembaga->kode, $n + 1),
                'tanggal_bergabung' => $lembaga->tanggal_sk,
            ]);
        }
    }
}
