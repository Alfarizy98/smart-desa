<?php

namespace App\Exports;

use App\Models\Surat;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SuratExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    private int $no = 0;

    /** @param array $filter query string halaman Arsip Layanan (tahun, bulan, dst.) */
    public function __construct(private array $filter = []) {}

    public function collection(): Collection
    {
        return Surat::query()
            ->with(['jenisSurat:id,kode_klasifikasi', 'penduduk.wilayahRt.parent.parent', 'user:id,name'])
            ->filter($this->filter)
            ->urut($this->filter['sort'] ?? null, $this->filter['dir'] ?? null)
            ->get();
    }

    public function headings(): array
    {
        return [
            'No', 'No. Surat', 'Kode Surat', 'No Urut', 'Jenis Surat', 'NIK Pemohon', 'Nama Pemohon',
            'Warga', 'Dusun', 'Keperluan', 'Penanda Tangan', 'Jabatan', 'Tanggal', 'User', 'Status',
        ];
    }

    public function map($s): array
    {
        return [
            ++$this->no, $s->no_surat, $s->kode_surat, $s->nomor_urut, $s->nama_surat,
            $s->nik_pemohon, $s->nama_pemohon, $s->isNonWarga() ? 'Non-warga' : 'Warga',
            $s->penduduk?->dusun, $s->keperluan, $s->penandatangan, $s->jabatan_penandatangan,
            $s->tanggal?->format('Y-m-d'), $s->user?->name, $s->status,
        ];
    }
}
