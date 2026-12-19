<?php

namespace Database\Seeders;

use App\Http\Requests\CetakSuratRequest;
use App\Models\IdentitasDesa;
use App\Models\JenisSurat;
use App\Models\Penduduk;
use App\Models\Surat;
use App\Models\User;
use App\Support\KodeIsianRegistry;
use App\Support\SuratMerge;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Arsip surat dari surat.json (18 baris).
 * - Nama jenis di surat.json tidak selalu sama dgn surat-jenis.json → dipetakan;
 *   yang tak ada padanannya: jenis_surat_id NULL, nama tetap di nama_surat.
 * - Pemohon di-link via NIK (penduduk tanpa WargaScope).
 * - "penandatangan" di JSON = jabatan → nama diambil dari Identitas Desa (kades/sekdes).
 * - isi_html: bila jenisnya bertemplate, di-merge dgn SuratMerge (arsip bisa
 *   dicetak/PDF); selain itu NULL (operator dapat mengunggah PDF).
 * - surat_counter disinkronkan ke nomor urut terbesar per tahun.
 */
class SuratSeeder extends Seeder
{
    /** nama di surat.json => nama di surat-jenis.json */
    private const PETA_JENIS = [
        'Surat Pengantar KTP' => 'Pengantar Permohonan KTP',
        'Surat Keterangan Kelahiran' => 'Keterangan Lahir',
        'Surat Keterangan Kematian' => 'Keterangan Kematian',
        'Surat Pengantar SKCK' => 'Keterangan Pengantar SKCK',
    ];

    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/surat.json')), true);
        $jenisPerNama = JenisSurat::all()->keyBy('nama');
        $pendudukPerNik = Penduduk::semua()->whereNotNull('nik')->get()->keyBy('nik');
        $desa = IdentitasDesa::ambil();
        $ttd = CetakSuratRequest::penandatangan($desa);
        $merge = new SuratMerge($desa);
        $userId = User::where('username', 'andi.baso')->value('id'); // operator penerbit dummy

        foreach ($data as $row) {
            $jenis = $jenisPerNama[self::PETA_JENIS[$row['jenis_surat']] ?? $row['jenis_surat']] ?? null;
            $pemohon = $pendudukPerNik[$row['nik_pemohon']] ?? null;
            [$tahun, $nomor] = $this->urai($row['no_surat']);
            $tanggal = Carbon::parse($row['tanggal']);
            $penandatangan = $this->penandatangan($row['penandatangan'], $ttd);

            $isi = $jenis?->template_html && $pemohon
                ? $merge->gabung($jenis->template_html, [
                    'jenis' => $jenis,
                    'penduduk' => $pemohon,
                    'nomor_surat' => $row['no_surat'],
                    'tanggal' => $tanggal,
                    'keperluan' => $row['keperluan'],
                    'penandatangan' => $penandatangan,
                    // data impor tak punya nilai isian manual → tampil "-"
                    'manual' => KodeIsianRegistry::manualDalam($jenis->template_html)
                        ->mapWithKeys(fn ($k) => [$k->kode => SuratMerge::KOSONG])->all(),
                ])
                : null;

            Surat::updateOrCreate(['no_surat' => $row['no_surat']], [
                'jenis_surat_id' => $jenis?->id,
                'nama_surat' => $jenis?->nama ?? $row['jenis_surat'],
                'tahun' => $tahun ?? $tanggal->year,
                'nomor_urut' => $nomor,
                'penduduk_id' => $pemohon?->id,
                'nik_pemohon' => $row['nik_pemohon'] ?: null,
                'nama_pemohon' => $row['nama_pemohon'],
                'tanggal' => $tanggal->toDateString(),
                'keperluan' => $row['keperluan'] ?: null,
                'penandatangan' => $penandatangan['nama'],
                'jabatan_penandatangan' => $penandatangan['jabatan'],
                'status' => in_array($row['status'], Surat::STATUS, true) ? $row['status'] : 'Selesai',
                'keterangan' => $row['keterangan'] ?: null,
                'isi_html' => $isi,
                'user_id' => $userId,
            ]);
        }

        // Counter = nomor urut terbesar per tahun (surat berikutnya melanjutkan)
        Surat::whereNotNull('tahun')->selectRaw('tahun, MAX(nomor_urut) as maks')->groupBy('tahun')->get()
            ->each(fn ($r) => DB::table('surat_counter')->updateOrInsert(
                ['tahun' => $r->tahun], ['nomor_terakhir' => (int) $r->maks]
            ));
    }

    /** "470/001/DS/2026" → [2026, 1]. */
    private function urai(string $noSurat): array
    {
        return preg_match('#/(\d+)/[^/]+/(\d{4})$#', $noSurat, $m) ? [(int) $m[2], (int) $m[1]] : [null, null];
    }

    /** Jabatan di JSON → [nama, jabatan]; nama dari Identitas Desa bila ada. */
    private function penandatangan(string $jabatan, array $ttd): array
    {
        $kunci = match (true) {
            str_starts_with($jabatan, 'Kepala') => 'kades',
            str_starts_with($jabatan, 'Sekretaris') => 'sekdes',
            default => null,
        };

        return [
            'nama' => $kunci ? ($ttd[$kunci]['nama'] ?? null) : null,
            'jabatan' => $kunci ? ($ttd[$kunci]['jabatan'] ?? $jabatan) : $jabatan,
        ];
    }
}
