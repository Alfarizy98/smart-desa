<?php

namespace App\Exports;

use App\Models\Wilayah;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Daftar anak satu simpul wilayah (dusun / RW / RT) + agregat, mengikuti
 * pencarian aktif (?q=). NIK ketua DISAMARKAN (data pribadi di berkas ekspor).
 */
class WilayahExport implements FromArray, WithHeadings, ShouldAutoSize, WithTitle
{
    private string $level;

    public function __construct(private ?Wilayah $induk = null, private array $filter = [])
    {
        $this->level = $induk?->levelAnak() ?? 'dusun';
    }

    public function judul(): string
    {
        return match ($this->level) {
            'dusun' => 'Wilayah Administratif — Daftar Dusun',
            'rw' => 'Daftar RW — '.$this->induk->label,
            'rt' => 'Daftar RT — '.$this->induk->parent?->label.' / '.$this->induk->label,
        };
    }

    public function title(): string
    {
        return 'Daftar '.Wilayah::LABEL[$this->level];
    }

    public function headings(): array
    {
        $ketua = $this->level === 'dusun' ? 'Kepala Dusun' : 'Ketua '.Wilayah::LABEL[$this->level];

        return array_merge(
            ['No', Wilayah::LABEL[$this->level], $ketua, 'NIK Ketua'],
            match ($this->level) {
                'dusun' => ['RW', 'RT'],
                'rw' => ['RT'],
                'rt' => [],
            },
            ['KK', 'L+P', 'L', 'P'],
        );
    }

    public function array(): array
    {
        $rekap = Wilayah::rekap();

        return Wilayah::anakDari($this->induk)->with('ketua:id,nik,nama')
            ->filter($this->filter)->get()
            ->values()
            ->map(function (Wilayah $w, int $i) use ($rekap) {
                $r = $rekap[$w->id];

                return array_merge(
                    [$i + 1, $w->level === 'dusun' ? mb_strtoupper($w->nama) : $w->label,
                        $w->ketua?->nama ?? '-', $w->ketua?->nik_tersamar ?? '-'],
                    match ($this->level) {
                        'dusun' => [$r['rw'], $r['rt']],
                        'rw' => [$r['rt']],
                        'rt' => [],
                    },
                    [$r['kk'], $r['jiwa'], $r['l'], $r['p']],
                );
            })->all();
    }
}
