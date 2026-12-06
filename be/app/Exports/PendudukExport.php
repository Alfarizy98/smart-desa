<?php

namespace App\Exports;

use App\Models\Penduduk;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PendudukExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    /**
     * @param array $filter query string halaman list (dusun, q, dst.)
     * @param int[]|null $ids batasi ke id tertentu (Ekspor Terpilih)
     */
    public function __construct(
        private array $filter = [],
        private ?array $ids = null,
    ) {}

    public function collection(): Collection
    {
        return Penduduk::semua()->with('wilayahRt.parent.parent')
            ->filter($this->filter)
            ->when($this->ids, fn ($q) => $q->whereIn('id', $this->ids))
            ->urut($this->filter['sort'] ?? null, $this->filter['dir'] ?? null)
            ->get();
    }

    public function headings(): array
    {
        return [
            'No', 'NIK', 'No. KK', 'Nama', 'L/P', 'Tempat Lahir', 'Tanggal Lahir',
            'Umur', 'Agama', 'Pendidikan', 'Pekerjaan', 'Status Kawin', 'SHDK',
            'Dusun', 'RW', 'RT', 'Alamat', 'Status Penduduk', 'Status Dasar', 'Telepon',
        ];
    }

    public function map($p): array
    {
        static $no = 0;

        return [
            ++$no, $p->nik_tersamar, $p->no_kk, $p->nama, $p->jenis_kelamin,
            $p->tempat_lahir, $p->tanggal_lahir?->format('Y-m-d'), $p->umur,
            $p->agama, $p->pendidikan_kk, $p->pekerjaan, $p->status_kawin, $p->shdk,
            $p->dusun, $p->rw, $p->rt, $p->alamat, $p->status_penduduk,
            ucfirst($p->status_dasar), $p->telepon,
        ];
    }
}
