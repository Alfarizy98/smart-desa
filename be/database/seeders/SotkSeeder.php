<?php

namespace Database\Seeders;

use App\Models\PemerintahDesa;
use App\Models\Sotk;
use Illuminate\Database\Seeder;

class SotkSeeder extends Seeder
{
    /**
     * Bagan SOTK awal. Semua slot dibuat dengan jabatan bawaan (Sotk::SLOT); slot yang
     * jabatannya punya padanan di master jabatan (kode) diisi dari perangkat AKTIF
     * pemegangnya. Kepala dusun diisi berurutan kadus_l1, kadus_l2, … Butuh
     * JabatanSeeder + PemerintahDesaSeeder. Slot yang sudah berisi tidak ditimpa.
     */
    public function run(): void
    {
        $slot = Sotk::semua();
        $perangkat = PemerintahDesa::aktif()->with('jabatan')->urut(null, null)->get();
        $perKode = $perangkat->groupBy(fn ($p) => $p->jabatan?->kode);

        $peta = [
            'kades' => 'KADES', 'sekdes' => 'SEKDES',
            'kasi_left_1' => 'KASI-PEM', 'kasi_left_2' => 'KASI-KESRA', 'kasi_left_3' => 'KASI-YAN',
            'kaur_right_1' => 'KAUR-UMUM', 'kaur_right_2' => 'KAUR-KEU', 'kaur_right_3' => 'KAUR-REN',
        ];
        $pasangan = [];
        foreach ($peta as $s => $kode) {
            if ($p = $perKode->get($kode)?->first()) {
                $pasangan[$s] = $p;
            }
        }
        $kadus = $perangkat->filter(fn ($p) => str_starts_with((string) $p->jabatan?->kode, 'KADUS'))->values();
        foreach (['kadus_l1', 'kadus_l2', 'kadus_l3', 'kadus_l4', 'kadus_l5', 'kadus_l6', 'kadus_l7', 'kadus_r1', 'kadus_r2', 'kadus_r3', 'kadus_r4', 'kadus_r5', 'kadus_r6', 'kadus_r7'] as $i => $s) {
            if (isset($kadus[$i])) {
                $pasangan[$s] = $kadus[$i];
            }
        }

        foreach ($pasangan as $s => $p) {
            $row = $slot[$s];
            if (! $row->isLowong()) {
                continue;
            }
            $row->update([
                'jabatan' => mb_strtoupper($p->jabatan->nama),
                'nama' => $p->nama_lengkap,
                'nipd' => $p->nipd,
                'kosong' => false,
                'pemerintah_desa_id' => $p->id,
            ]);
        }
    }
}
