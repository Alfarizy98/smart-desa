<?php

namespace App\Exports;

use App\Models\PemerintahDesa;
use App\Models\Penduduk;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/** Daftar perangkat desa mengikuti filter/urutan aktif di list. NIK disamarkan. */
class PemerintahDesaExport implements FromArray, WithHeadings, ShouldAutoSize
{
    public function __construct(private array $filter = []) {}

    public function headings(): array
    {
        return ['No', 'Nama', 'NIK', 'NIP', 'NIPD', 'Jabatan', 'L/P', 'Pendidikan', 'Pangkat/Gol.',
            'No. SK Pengangkatan', 'Tgl SK Pengangkatan', 'Masa Jabatan', 'Status'];
    }

    public function array(): array
    {
        return PemerintahDesa::with('jabatan:id,nama')
            ->filter($this->filter)
            ->urut($this->filter['sort'] ?? null, $this->filter['dir'] ?? null)
            ->get()->values()
            ->map(fn (PemerintahDesa $p, int $i) => [
                $i + 1, $p->nama_lengkap, Penduduk::samarkanNik($p->nik) ?? '-', $p->nip ?? '-', $p->nipd ?? '-',
                $p->jabatan?->nama ?? '-', $p->jenis_kelamin, $p->pendidikan ?? '-', $p->pangkat_golongan ?? '-',
                $p->no_sk_pengangkatan ?? '-', $p->tanggal_sk_pengangkatan?->format('d-m-Y') ?? '-',
                $p->masa_jabatan ?? '-', $p->status_pegawai,
            ])->all();
    }
}
