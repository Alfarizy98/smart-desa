<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Penilaian status gizi anak 0–60 bulan menurut Standar Antropometri Anak
 * (Permenkes RI No. 2 Tahun 2020 = Standar Pertumbuhan Anak WHO 2006).
 *
 * Rumus z-skor LMS: z = ((X / M)^L − 1) / (L · S). Untuk indikator berbasis
 * berat (BB/U, BB/PB, BB/TB) nilai di luar ±3 SD memakai koreksi WHO
 * ("restricted"), sama seperti paket WHO Anthro. Koreksi cara ukur:
 * anak < 24 bulan diukur berdiri → +0,7 cm; ≥ 24 bulan diukur telentang → −0,7 cm.
 */
final class Antropometri
{
    public const UMUR_MAKS_HARI = 1826;   // 60 bulan

    public const CARA_UKUR = ['Telentang', 'Berdiri'];

    /** Kategori TB/U yang termasuk stunting. */
    public const STUNTING = ['Sangat Pendek', 'Pendek'];

    /** Kategori BB/TB yang termasuk wasting. */
    public const WASTING = ['Gizi Buruk', 'Gizi Kurang'];

    /** Kategori BB/U yang termasuk underweight. */
    public const UNDERWEIGHT = ['Berat Badan Sangat Kurang', 'Berat Badan Kurang'];

    /** Kelas badge per kategori (design system badge-soft). */
    public const BADGE = [
        'Sangat Pendek' => 'is-dead', 'Pendek' => 'is-pending', 'Normal' => 'is-active', 'Tinggi' => 'is-info',
        'Berat Badan Sangat Kurang' => 'is-dead', 'Berat Badan Kurang' => 'is-pending', 'Risiko Berat Badan Lebih' => 'is-purple',
        'Gizi Buruk' => 'is-dead', 'Gizi Kurang' => 'is-pending', 'Gizi Baik' => 'is-active',
        'Berisiko Gizi Lebih' => 'is-info', 'Gizi Lebih' => 'is-purple', 'Obesitas' => 'is-dead',
    ];

    /** Batas kewajaran z-skor (WHO flag) — di luar ini kemungkinan salah ukur/salah input. */
    private const WAJAR = ['bb_u' => [-6, 5], 'pb_tb_u' => [-6, 6], 'bb_tb' => [-5, 5]];

    private static array $tabel = [];

    /**
     * Hitung semua indikator satu pengukuran.
     *
     * @param  string  $jk  'L' | 'P'
     * @return array{umur_hari:int, umur_bulan:int, tinggi_koreksi:?float, z_bbu:?float, z_tbu:?float, z_bbtb:?float,
     *               status_bbu:?string, status_tbu:?string, status_bbtb:?string, tidak_wajar:list<string>}
     */
    public static function hitung(string $jk, CarbonInterface $lahir, CarbonInterface $ukur, ?float $berat, ?float $tinggi, ?string $cara = null): array
    {
        $sex = $jk === 'P' ? 2 : 1;
        $hari = (int) $lahir->copy()->startOfDay()->diffInDays($ukur->copy()->startOfDay());
        $dalamRentang = $hari >= 0 && $hari <= self::UMUR_MAKS_HARI;

        $tinggiKoreksi = null;
        if ($tinggi !== null && $tinggi > 0) {
            $tinggiKoreksi = $tinggi;
            if ($hari < 731 && $cara === 'Berdiri') {
                $tinggiKoreksi += 0.7;
            } elseif ($hari >= 731 && $cara === 'Telentang') {
                $tinggiKoreksi -= 0.7;
            }
            $tinggiKoreksi = round($tinggiKoreksi, 1);
        }

        $zBbu = $dalamRentang && $berat ? self::z('bb_u', $sex, $hari, $berat, true) : null;
        $zTbu = $dalamRentang && $tinggiKoreksi ? self::z('pb_tb_u', $sex, $hari, $tinggiKoreksi, false) : null;
        $zBbtb = null;
        if ($dalamRentang && $berat && $tinggiKoreksi) {
            // < 24 bulan memakai tabel BB/PB (45–110 cm), selebihnya BB/TB (65–120 cm)
            $zBbtb = self::z($hari < 731 ? 'bb_pb' : 'bb_tb', $sex, $tinggiKoreksi, $berat, true);
        }

        $tidakWajar = [];
        foreach (['bb_u' => $zBbu, 'pb_tb_u' => $zTbu, 'bb_tb' => $zBbtb] as $ind => $z) {
            if ($z !== null && ($z < self::WAJAR[$ind][0] || $z > self::WAJAR[$ind][1])) {
                $tidakWajar[] = ['bb_u' => 'BB/U', 'pb_tb_u' => 'TB/U', 'bb_tb' => 'BB/TB'][$ind];
            }
        }

        return [
            'umur_hari' => $hari,
            'umur_bulan' => self::bulan($hari),
            'tinggi_koreksi' => $tinggiKoreksi,
            'z_bbu' => $zBbu,
            'z_tbu' => $zTbu,
            'z_bbtb' => $zBbtb,
            'status_bbu' => self::statusBbu($zBbu),
            'status_tbu' => self::statusTbu($zTbu),
            'status_bbtb' => self::statusBbtb($zBbtb),
            'tidak_wajar' => $tidakWajar,
        ];
    }

    /** Umur bulan penuh (WHO: hari / 30,4375). */
    public static function bulan(int $hari): int
    {
        return (int) floor($hari / 30.4375);
    }

    /**
     * Z-skor satu indikator. $kunci = umur (hari) atau panjang/tinggi (cm).
     * Mengembalikan null bila di luar rentang tabel.
     */
    public static function z(string $tabel, int $sex, float $kunci, float $x, bool $terbatas): ?float
    {
        $lms = self::lms($tabel, $sex, $kunci);
        if (! $lms || $x <= 0) {
            return null;
        }
        [$l, $m, $s] = $lms;

        $z = abs($l) < 1e-9 ? log($x / $m) / $s : (pow($x / $m, $l) - 1) / ($l * $s);

        if ($terbatas && abs($z) > 3) {
            $sd3 = self::nilai($l, $m, $s, $z > 0 ? 3 : -3);
            $sd2 = self::nilai($l, $m, $s, $z > 0 ? 2 : -2);
            $z = $z > 0
                ? 3 + ($x - $sd3) / ($sd3 - $sd2)
                : -3 + ($x - $sd3) / ($sd2 - $sd3);
        }

        return round($z, 2);
    }

    /** Nilai ukur pada z tertentu (untuk garis kurva grafik). */
    public static function nilaiPadaZ(string $tabel, int $sex, float $kunci, float $z): ?float
    {
        $lms = self::lms($tabel, $sex, $kunci);

        return $lms ? self::nilai(...[...$lms, $z]) : null;
    }

    private static function nilai(float $l, float $m, float $s, float $z): float
    {
        return abs($l) < 1e-9 ? $m * exp($s * $z) : $m * pow(1 + $l * $s * $z, 1 / $l);
    }

    /** [L, M, S]; tabel umur diindeks per hari, tabel panjang/tinggi per 0,1 cm (interpolasi linear). */
    private static function lms(string $tabel, int $sex, float $kunci): ?array
    {
        $data = self::$tabel[$tabel] ??= require resource_path("data/antropometri/{$tabel}.php");
        $baris = $data[$sex] ?? [];

        if (in_array($tabel, ['bb_u', 'pb_tb_u'], true)) {
            return $baris[(int) round($kunci)] ?? null;
        }

        $mm = $kunci * 10;
        $bawah = (int) floor($mm + 1e-9);
        $atas = (int) ceil($mm - 1e-9);
        if (! isset($baris[$bawah], $baris[$atas])) {
            return null;
        }
        if ($bawah === $atas) {
            return $baris[$bawah];
        }
        $t = $mm - $bawah;

        return array_map(fn ($a, $b) => $a + ($b - $a) * $t, $baris[$bawah], $baris[$atas]);
    }

    public static function statusBbu(?float $z): ?string
    {
        return match (true) {
            $z === null => null,
            $z < -3 => 'Berat Badan Sangat Kurang',
            $z < -2 => 'Berat Badan Kurang',
            $z <= 1 => 'Normal',
            default => 'Risiko Berat Badan Lebih',
        };
    }

    public static function statusTbu(?float $z): ?string
    {
        return match (true) {
            $z === null => null,
            $z < -3 => 'Sangat Pendek',
            $z < -2 => 'Pendek',
            $z <= 3 => 'Normal',
            default => 'Tinggi',
        };
    }

    public static function statusBbtb(?float $z): ?string
    {
        return match (true) {
            $z === null => null,
            $z < -3 => 'Gizi Buruk',
            $z < -2 => 'Gizi Kurang',
            $z <= 1 => 'Gizi Baik',
            $z <= 2 => 'Berisiko Gizi Lebih',
            $z <= 3 => 'Gizi Lebih',
            default => 'Obesitas',
        };
    }

    /**
     * Garis kurva per bulan 0–60 untuk grafik: [z => [[bulan, nilai], ...]].
     *
     * @param  list<int>  $daftarZ
     */
    public static function kurva(string $tabel, string $jk, array $daftarZ = [-3, -2, 0, 2, 3]): array
    {
        $sex = $jk === 'P' ? 2 : 1;
        $hasil = [];
        foreach ($daftarZ as $z) {
            for ($b = 0; $b <= 60; $b++) {
                $v = self::nilaiPadaZ($tabel, $sex, min(self::UMUR_MAKS_HARI, (int) round($b * 30.4375)), $z);
                if ($v !== null) {
                    $hasil[$z][] = [$b, round($v, 2)];
                }
            }
        }

        return $hasil;
    }
}
