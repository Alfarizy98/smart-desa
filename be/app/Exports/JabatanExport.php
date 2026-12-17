<?php

namespace App\Exports;

use App\Models\Jabatan;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/** Daftar jabatan mengikuti pencarian/urutan aktif di list. */
class JabatanExport implements FromArray, WithHeadings, ShouldAutoSize
{
    public function __construct(private array $filter = []) {}

    public function headings(): array
    {
        return ['No', 'Nama Jabatan', 'Kode', 'Atasan', 'Tingkat', 'Warna', 'Pegawai', 'Status', 'Tupoksi'];
    }

    public function array(): array
    {
        $pegawai = Jabatan::jumlahPegawai();

        return Jabatan::with('atasan:id,nama')
            ->filter($this->filter)
            ->urut($this->filter['sort'] ?? null, $this->filter['dir'] ?? null)
            ->get()->values()
            ->map(fn (Jabatan $j, int $i) => [
                $i + 1, $j->nama, $j->kode ?? '-', $j->atasan?->nama ?? '— (Puncak)',
                $j->bagan_tingkat ?? '-', $j->bagan_warna, $pegawai[$j->id] ?? 0, $j->status, $j->tupoksi ?? '',
            ])->all();
    }
}
