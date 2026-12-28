<?php

namespace Database\Seeders;

use App\Models\BantuanProgram;
use App\Models\Keluarga;
use App\Models\Penduduk;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Contoh program bantuan sosial + penerima. Sebagian KK sengaja terdaftar di lebih dari
 * satu program (PKH + BPNT, BPNT + BLT-DD) agar fitur cek tumpang tindih terlihat.
 */
class BantuanSeeder extends Seeder
{
    public function run(): void
    {
        if (BantuanProgram::exists()) {
            return;
        }
        $tahun = (int) now()->year;
        $kk = Keluarga::where('status', 'Aktif')->whereHas('kepala', fn ($q) => $q->where('status_dasar', 'hidup'))
            ->with('kepala')->orderBy('id')->get()->values();
        if ($kk->isEmpty()) {
            return;
        }

        // [nama, sasaran, asal, bentuk, nilai, mulai, selesai, status, indeks KK]
        $program = [
            ['Program Keluarga Harapan (PKH)', 'Pemerintah Pusat', 'Uang Tunai', 750_000, Carbon::create($tahun, 1, 1), null, 'Aktif', range(0, 5)],
            ['Bantuan Pangan Non Tunai (BPNT)', 'Pemerintah Pusat', 'Barang / Sembako', 200_000, Carbon::create($tahun, 1, 1), null, 'Aktif', range(3, 9)],
            ['BLT Dana Desa '.$tahun, 'Dana Desa', 'Uang Tunai', 300_000, Carbon::create($tahun, 3, 1), Carbon::create($tahun, 12, 31), 'Aktif', range(8, 13)],
            ['Bantuan Rumah Tidak Layak Huni (RTLH) '.($tahun - 1), 'Pemerintah Kabupaten/Kota', 'Barang / Sembako', 15_000_000, Carbon::create($tahun - 1, 6, 1), Carbon::create($tahun - 1, 11, 30), 'Selesai', [1, 14]],
        ];
        foreach ($program as [$nama, $asal, $bentuk, $nilai, $mulai, $selesai, $status, $indeks]) {
            $p = BantuanProgram::create([
                'nama' => $nama, 'sasaran' => 'Keluarga', 'asal_dana' => $asal, 'bentuk' => $bentuk, 'nilai' => $nilai,
                'tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai, 'status' => $status,
            ]);
            foreach ($indeks as $n => $i) {
                $k = $kk->get($i);
                if (! $k) {
                    continue;
                }
                $p->penerima()->create([
                    'penduduk_id' => $k->kepala->id, 'keluarga_id' => $k->id,
                    'nomor_kartu' => sprintf('%s-%04d', strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $nama), 0, 3)), $n + 1),
                    'tanggal_terdaftar' => $mulai,
                ]);
            }
        }

        // Program perorangan: Program Indonesia Pintar untuk anak usia sekolah
        $pip = BantuanProgram::create([
            'nama' => 'Program Indonesia Pintar (PIP)', 'sasaran' => 'Penduduk', 'asal_dana' => 'Pemerintah Pusat',
            'bentuk' => 'Uang Tunai', 'nilai' => 450_000, 'tanggal_mulai' => Carbon::create($tahun, 7, 1), 'status' => 'Aktif',
        ]);
        Penduduk::where('status_dasar', 'hidup')->whereNotNull('tanggal_lahir')
            ->whereDate('tanggal_lahir', '<=', now()->subYears(7))->whereDate('tanggal_lahir', '>', now()->subYears(18))
            ->orderBy('id')->limit(5)->get()
            ->each(fn ($anak) => $pip->penerima()->create(['penduduk_id' => $anak->id, 'tanggal_terdaftar' => $pip->tanggal_mulai]));
    }
}
