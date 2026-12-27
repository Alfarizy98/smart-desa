<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Data bidang tanah: Buku Tanah Kas Desa (milik desa) & Buku Tanah di Desa
 * (bidang milik perorangan/badan hukum di wilayah desa).
 */
class TanahDesa extends Model
{
    protected $table = 'tanah_desa';

    protected $guarded = ['id'];

    protected $casts = ['tanggal_perolehan' => 'date', 'luas' => 'decimal:2', 'patok_batas' => 'boolean', 'papan_nama' => 'boolean'];

    public const KAS_DESA = 'Tanah Kas Desa';

    public const DI_DESA = 'Tanah di Desa';

    public const KATEGORI = [self::KAS_DESA, self::DI_DESA];

    public const STATUS_HAK = [
        'Hak Milik', 'Hak Guna Bangunan', 'Hak Pakai', 'Hak Guna Usaha', 'Hak Pengelolaan',
        'Hak Milik Adat', 'Tanah Negara', 'Belum Bersertifikat',
    ];

    /** Perolehan Tanah Kas Desa. */
    public const ASAL_PEROLEHAN = ['Asli Milik Desa', 'Pembelian', 'Bantuan Pemerintah', 'Bantuan Provinsi', 'Bantuan Kabupaten/Kota', 'Hibah', 'Lain-lain'];

    public const PENGGUNAAN = [
        'Sawah', 'Tegalan/Ladang', 'Perkebunan', 'Tambak/Kolam', 'Peternakan', 'Hutan',
        'Perumahan', 'Perkantoran', 'Perdagangan/Jasa', 'Industri', 'Fasilitas Umum', 'Tanah Kosong', 'Lainnya',
    ];

    public const SORTABLE = ['pemilik', 'luas', 'tanggal_perolehan'];

    public function getLuasTeksAttribute(): string
    {
        return rtrim(rtrim(number_format((float) $this->luas, 2, ',', '.'), '0'), ',').' m²';
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when($in['q'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('pemilik', 'like', "%{$v}%")->orWhere('nomor_sertifikat', 'like', "%{$v}%")->orWhere('lokasi', 'like', "%{$v}%")))
            ->when(in_array($in['kategori'] ?? null, self::KATEGORI, true), fn ($q) => $q->where('kategori', $in['kategori']))
            ->when(in_array($in['status_hak'] ?? null, self::STATUS_HAK, true), fn ($q) => $q->where('status_hak', $in['status_hak']))
            ->when(in_array($in['penggunaan'] ?? null, self::PENGGUNAAN, true), fn ($q) => $q->where('penggunaan', $in['penggunaan']));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        return in_array($sort, self::SORTABLE, true)
            ? $q->orderBy($sort, $dir === 'desc' ? 'desc' : 'asc')->orderBy('id')
            : $q->orderBy('kategori')->orderBy('id');
    }
}
