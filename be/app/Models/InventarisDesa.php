<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Buku Inventaris dan Kekayaan Desa (barang & bangunan; tanah dicatat di TanahDesa). */
class InventarisDesa extends Model
{
    protected $table = 'inventaris_desa';

    protected $guarded = ['id'];

    protected $casts = ['tanggal_hapus' => 'date', 'harga' => 'integer', 'jumlah' => 'integer'];

    /** Golongan aset desa (Permendagri 1/2016, di luar tanah). */
    public const GOLONGAN = [
        'Peralatan dan Mesin',
        'Gedung dan Bangunan',
        'Jalan, Irigasi dan Jaringan',
        'Aset Tetap Lainnya',
        'Konstruksi Dalam Pengerjaan',
    ];

    /** Kolom "Asal Barang/Bangunan" pada buku inventaris. */
    public const ASAL = [
        'Dibeli Sendiri',
        'Bantuan Pemerintah',
        'Bantuan Provinsi',
        'Bantuan Kabupaten/Kota',
        'Sumbangan/Hibah',
    ];

    public const KONDISI = ['Baik', 'Rusak Ringan', 'Rusak Berat'];

    public const ALASAN_HAPUS = ['Rusak', 'Dijual', 'Disumbangkan', 'Hilang'];

    public const SORTABLE = ['kode_barang', 'nama_barang', 'tahun_perolehan', 'harga'];

    public function getDihapusAttribute(): bool
    {
        return $this->tanggal_hapus !== null;
    }

    public function getHargaTeksAttribute(): string
    {
        return 'Rp '.number_format($this->harga, 0, ',', '.');
    }

    public function getBadgeKondisiAttribute(): string
    {
        return match (true) {
            $this->dihapus => 'is-dead',
            $this->kondisi === 'Baik' => 'is-active',
            $this->kondisi === 'Rusak Ringan' => 'is-pending',
            default => 'is-inactive',
        };
    }

    /** Kode register berikutnya: INV-2026-001. */
    public static function kodeBerikutnya(?int $tahun = null): string
    {
        $tahun ??= (int) now()->year;
        $awal = "INV-{$tahun}-";
        $akhir = static::where('kode_barang', 'like', $awal.'%')->pluck('kode_barang')
            ->map(fn ($k) => (int) substr($k, strlen($awal)))->max() ?? 0;

        return $awal.str_pad((string) ($akhir + 1), 3, '0', STR_PAD_LEFT);
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when($in['q'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('nama_barang', 'like', "%{$v}%")->orWhere('kode_barang', 'like', "%{$v}%")
                ->orWhere('merk_tipe', 'like', "%{$v}%")->orWhere('lokasi', 'like', "%{$v}%")))
            ->when(in_array($in['golongan'] ?? null, self::GOLONGAN, true), fn ($q) => $q->where('golongan', $in['golongan']))
            ->when(in_array($in['asal'] ?? null, self::ASAL, true), fn ($q) => $q->where('asal', $in['asal']))
            ->when(($in['status'] ?? null) === 'aktif', fn ($q) => $q->whereNull('tanggal_hapus'))
            ->when(($in['status'] ?? null) === 'dihapus', fn ($q) => $q->whereNotNull('tanggal_hapus'))
            ->when(in_array($in['kondisi'] ?? null, self::KONDISI, true), fn ($q) => $q->where('kondisi', $in['kondisi']));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        return in_array($sort, self::SORTABLE, true)
            ? $q->orderBy($sort, $dir === 'desc' ? 'desc' : 'asc')->orderBy('id')
            : $q->orderBy('kode_barang');
    }
}
