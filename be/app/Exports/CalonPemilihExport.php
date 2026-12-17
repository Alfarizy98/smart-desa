<?php

namespace App\Exports;

use App\Models\Penduduk;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/** Daftar calon pemilih sesuai filter halaman. NIK & No. KK disamarkan (data pribadi). */
class CalonPemilihExport implements FromArray, WithHeadings, ShouldAutoSize
{
    public function __construct(private Collection $calon, private Carbon $tanggal) {}

    public function headings(): array
    {
        return ['No', 'NIK', 'Tag ID Card', 'Nama', 'L/P', 'No. KK', 'Alamat', 'Dusun', 'RW', 'RT',
            'Pendidikan dalam KK', 'Umur pada '.$this->tanggal->format('d-m-Y'), 'Pekerjaan', 'Kawin'];
    }

    public function array(): array
    {
        return $this->calon->values()->map(fn (Penduduk $p, int $i) => [
            $i + 1, Penduduk::samarkanNik($p->nik) ?? '-', $p->tag_id_card ?? '-', $p->nama, $p->jenis_kelamin ?? '-',
            Penduduk::samarkanNik($p->no_kk) ?? '-', $p->alamat ?? '-', $p->dusun ?? '-', $p->rw ?? '-', $p->rt ?? '-',
            $p->pendidikan_kk ?? '-', $p->umurPada($this->tanggal) ?? '-', $p->pekerjaan ?? '-', $p->status_kawin ?? '-',
        ])->all();
    }
}
