<?php

namespace App\Exports;

use App\Models\Pengaduan;
use App\Models\Penduduk;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/** Daftar pengaduan mengikuti filter/urutan aktif. Pelapor anonim tidak dibuka; NIK disamarkan. */
class PengaduanExport implements FromArray, WithHeadings, ShouldAutoSize
{
    public function __construct(private array $filter = []) {}

    public function headings(): array
    {
        return ['No', 'Kode Tiket', 'Tanggal Lapor', 'Pelapor', 'NIK', 'Kontak', 'Kategori', 'Dusun', 'Judul', 'Lokasi', 'Status', 'Tanggapan'];
    }

    public function array(): array
    {
        return Pengaduan::with('dusun:id,nama')->withCount('tanggapan')
            ->filter($this->filter)
            ->urut($this->filter['sort'] ?? null, $this->filter['dir'] ?? null)
            ->get()->values()
            ->map(fn (Pengaduan $p, int $i) => [
                $i + 1, $p->kode_tiket, $p->tanggal_lapor->format('d-m-Y'),
                $p->anonim ? 'Pelapor Anonim' : ($p->nama_pelapor ?? '-'),
                $p->anonim ? '-' : (Penduduk::samarkanNik($p->nik_pelapor) ?? '-'),
                $p->anonim ? '-' : ($p->kontak ?? '-'),
                $p->kategori, $p->dusun?->nama ?? '-', $p->judul, $p->lokasi ?? '-', $p->status, $p->tanggapan_count,
            ])->all();
    }
}
