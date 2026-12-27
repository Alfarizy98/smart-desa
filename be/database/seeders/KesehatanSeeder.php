<?php

namespace Database\Seeders;

use App\Models\KesehatanKehamilan;
use App\Models\KesehatanPengukuran;
use App\Models\Lembaga;
use App\Models\Penduduk;
use App\Services\KesehatanService;
use App\Support\Antropometri;
use Illuminate\Database\Seeder;

/**
 * Contoh data kesehatan: penimbangan bulanan balita 8 bulan terakhir (nilai dari kurva
 * WHO dengan simpangan tetap per anak → ada yang normal, ada yang stunting) dan ibu hamil.
 */
class KesehatanSeeder extends Seeder
{
    public function run(KesehatanService $layanan): void
    {
        if (KesehatanPengukuran::exists() || KesehatanKehamilan::exists()) {
            return;
        }
        $posyandu = Lembaga::posyandu()->value('id');

        foreach (Penduduk::balita()->orderBy('id')->get() as $i => $anak) {
            // simpangan z per anak: normal, pendek, sangat pendek, normal tinggi — berulang
            $zTb = [-0.4, -2.4, -3.2, 0.6][$i % 4];
            $zBb = [-0.2, -1.6, -2.6, 0.9][$i % 4];
            $sex = $anak->jenis_kelamin === 'P' ? 2 : 1;

            for ($m = 7; $m >= 0; $m--) {
                $tgl = now()->subMonths($m)->startOfMonth()->addDays(9);
                $hari = (int) $anak->tanggal_lahir->diffInDays($tgl);
                if ($hari < 0 || $hari > Antropometri::UMUR_MAKS_HARI || $tgl->isFuture()) {
                    continue;
                }
                $geser = (($i * 7 + $m * 3) % 5 - 2) * 0.05;   // variasi kecil antarbulan
                $cara = $hari < 731 ? 'Telentang' : 'Berdiri';
                $layanan->simpanPengukuran([
                    'penduduk_id' => $anak->id,
                    'posyandu_id' => $posyandu,
                    'tanggal_ukur' => $tgl->toDateString(),
                    'berat_badan' => round(Antropometri::nilaiPadaZ('bb_u', $sex, $hari, $zBb + $geser), 1),
                    'tinggi_badan' => round(Antropometri::nilaiPadaZ('pb_tb_u', $sex, $hari, $zTb + $geser), 1),
                    'cara_ukur' => $cara,
                    'vitamin_a' => in_array((int) $tgl->month, [2, 8], true),
                ]);
            }
        }

        $ibu = Penduduk::where('jenis_kelamin', 'P')->where('status_dasar', 'hidup')
            ->whereBetween('tanggal_lahir', [now()->subYears(40)->toDateString(), now()->subYears(19)->toDateString()])
            ->orderBy('id')->take(3)->get();
        foreach ($ibu as $n => $p) {
            $layanan->simpanKehamilan([
                'penduduk_id' => $p->id,
                'posyandu_id' => $posyandu,
                'kehamilan_ke' => [1, 2, 4][$n],
                'hpht' => now()->subWeeks([10, 26, 37][$n])->toDateString(),
                'lila' => [25.5, 22.8, 24.0][$n],
                'tinggi_badan' => [156, 150, 148][$n],
                'faktor_risiko' => $n === 2 ? ['Anemia'] : [],
                'buku_kia' => $n !== 1,
                'status' => 'Hamil',
            ]);
        }
    }
}
