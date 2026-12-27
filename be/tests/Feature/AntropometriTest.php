<?php

namespace Tests\Feature;

use App\Support\Antropometri as A;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Penghitungan z-skor dibandingkan nilai tabel Standar Antropometri Anak (WHO 2006 / Permenkes 2/2020). */
class AntropometriTest extends TestCase
{
    public function test_nilai_tabel_cocok_dengan_standar_who(): void
    {
        // BB/U laki-laki 12 bulan: median 9,6 kg; −2 SD 7,7 kg. Perempuan 12 bulan: median 8,9 kg
        $this->assertEqualsWithDelta(9.6, A::nilaiPadaZ('bb_u', 1, 365, 0), 0.05);
        $this->assertEqualsWithDelta(7.7, A::nilaiPadaZ('bb_u', 1, 365, -2), 0.05);
        $this->assertEqualsWithDelta(8.9, A::nilaiPadaZ('bb_u', 2, 365, 0), 0.05);
        // PB/U laki-laki 24 bulan (panjang): −2 SD 81,7 cm; TB/U 60 bulan median 110,0 cm
        $this->assertEqualsWithDelta(81.7, A::nilaiPadaZ('pb_tb_u', 1, 730, -2), 0.05);
        $this->assertEqualsWithDelta(110.0, A::nilaiPadaZ('pb_tb_u', 1, 1826, 0), 0.05);
        // z dari median = 0, dan dari nilai −2 SD = −2
        $this->assertSame(0.0, A::z('pb_tb_u', 2, 500, A::nilaiPadaZ('pb_tb_u', 2, 500, 0), false));
        $this->assertSame(-2.0, A::z('bb_u', 1, 900, A::nilaiPadaZ('bb_u', 1, 900, -2), true));
    }

    public function test_klasifikasi_permenkes(): void
    {
        $this->assertSame('Sangat Pendek', A::statusTbu(-3.01));
        $this->assertSame('Pendek', A::statusTbu(-2.01));
        $this->assertSame('Normal', A::statusTbu(-2.0));
        $this->assertSame('Tinggi', A::statusTbu(3.01));
        $this->assertSame('Berat Badan Kurang', A::statusBbu(-2.5));
        $this->assertSame('Risiko Berat Badan Lebih', A::statusBbu(1.01));
        $this->assertSame('Gizi Buruk', A::statusBbtb(-3.2));
        $this->assertSame('Gizi Baik', A::statusBbtb(1.0));
        $this->assertSame('Berisiko Gizi Lebih', A::statusBbtb(1.5));
        $this->assertSame('Obesitas', A::statusBbtb(3.5));
        $this->assertNull(A::statusTbu(null));
    }

    public function test_koreksi_cara_ukur_dan_rentang_umur(): void
    {
        $lahir = Carbon::parse('2025-01-01');
        // < 24 bulan diukur berdiri → +0,7 cm
        $this->assertSame(75.7, A::hitung('L', $lahir, Carbon::parse('2026-02-01'), 9.5, 75.0, 'Berdiri')['tinggi_koreksi']);
        // ≥ 24 bulan diukur telentang → −0,7 cm
        $this->assertSame(89.3, A::hitung('P', Carbon::parse('2023-01-01'), Carbon::parse('2025-06-01'), 12, 90.0, 'Telentang')['tinggi_koreksi']);

        $lewat = A::hitung('L', Carbon::parse('2019-01-01'), Carbon::parse('2026-01-01'), 20, 115, 'Berdiri');
        $this->assertNull($lewat['z_tbu']);
        $this->assertNull($lewat['status_bbu']);

        // BB/TB memakai tabel BB/PB < 24 bulan, BB/TB ≥ 24 bulan; interpolasi panjang ber-2 desimal
        $this->assertNotNull(A::hitung('L', $lahir, Carbon::parse('2025-10-01'), 8.5, 70.05, 'Telentang')['z_bbtb']);
        $n1 = A::nilaiPadaZ('bb_pb', 1, 80.0, 0);
        $n2 = A::nilaiPadaZ('bb_pb', 1, 80.1, 0);
        $this->assertEqualsWithDelta(($n1 + $n2) / 2, A::nilaiPadaZ('bb_pb', 1, 80.05, 0), 0.0001);
    }

    public function test_koreksi_di_luar_3_sd_dan_tanda_tidak_wajar(): void
    {
        // BB/U terbatas: berat sangat rendah tetap terhitung (bukan NaN) dan < −3
        $z = A::z('bb_u', 1, 365, 5.0, true);
        $this->assertLessThan(-3, $z);
        $h = A::hitung('L', Carbon::parse('2025-01-01'), Carbon::parse('2026-01-01'), 2.0, 74, 'Telentang');
        $this->assertContains('BB/U', $h['tidak_wajar']);
    }
}
