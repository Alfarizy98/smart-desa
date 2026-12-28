<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Inventaris dan Kekayaan Desa: seluruh aset desa per golongan Permendagri 1/2016 —
 * termasuk Tanah (Tanah Kas Desa) dengan rincian bidangnya (luas, hak, sertifikat, …).
 */
class InventarisDesa extends Model
{
    protected $table = 'inventaris_desa';

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_hapus' => 'date', 'tanggal_perolehan' => 'date', 'harga' => 'integer', 'jumlah' => 'integer', 'tahun_perolehan' => 'integer',
        'luas' => 'decimal:2', 'patok_batas' => 'boolean', 'papan_nama' => 'boolean',
    ];

    public const TANAH = 'Tanah';

    /** Golongan aset desa (Permendagri 1/2016 Pasal 2) => [ikon, tint, kode KIB]. */
    public const GOLONGAN_INFO = [
        self::TANAH => ['bi-bounding-box', 'tint-amber', 'A'],
        'Peralatan dan Mesin' => ['bi-pc-display', 'tint-blue', 'B'],
        'Gedung dan Bangunan' => ['bi-building', 'tint-green', 'C'],
        'Jalan, Irigasi dan Jaringan' => ['bi-signpost-split', 'tint-purple', 'D'],
        'Aset Tetap Lainnya' => ['bi-box-seam', 'tint-cyan', 'E'],
        'Konstruksi Dalam Pengerjaan' => ['bi-cone-striped', 'tint-rose', 'F'],
    ];

    public const GOLONGAN = [
        self::TANAH,
        'Peralatan dan Mesin',
        'Gedung dan Bangunan',
        'Jalan, Irigasi dan Jaringan',
        'Aset Tetap Lainnya',
        'Konstruksi Dalam Pengerjaan',
    ];

    /** Asal perolehan aset (kolom "Asal Barang/Bangunan" & "Asal Tanah Kas Desa"). */
    public const ASAL = [
        'Asli Milik Desa',
        'Dibeli Sendiri',
        'Pengadaan',
        'Bantuan Pemerintah',
        'Bantuan Provinsi',
        'Bantuan Kabupaten/Kota',
        'Sumbangan/Hibah',
        'Lain-lain',
    ];

    public const KONDISI = ['Baik', 'Rusak Ringan', 'Rusak Berat'];

    public const ALASAN_HAPUS = ['Rusak', 'Dijual', 'Disumbangkan', 'Hilang', 'Tukar Menukar', 'Lainnya'];

    public const STATUS_HAK = [
        'Hak Milik', 'Hak Guna Bangunan', 'Hak Pakai', 'Hak Guna Usaha', 'Hak Pengelolaan',
        'Hak Milik Adat', 'Tanah Negara', 'Belum Bersertifikat',
    ];

    public const PENGGUNAAN = [
        'Sawah', 'Tegalan/Ladang', 'Perkebunan', 'Tambak/Kolam', 'Peternakan', 'Hutan',
        'Perumahan', 'Perkantoran', 'Perdagangan/Jasa', 'Industri', 'Fasilitas Umum', 'Tanah Kosong', 'Lainnya',
    ];

    public const SORTABLE = ['kode_barang', 'nama_barang', 'tahun_perolehan', 'harga'];

    public function isTanah(): bool
    {
        return $this->golongan === self::TANAH;
    }

    public function getDihapusAttribute(): bool
    {
        return $this->tanggal_hapus !== null;
    }

    public function getHargaTeksAttribute(): string
    {
        return self::rupiah($this->harga);
    }

    public function getLuasTeksAttribute(): ?string
    {
        return $this->luas === null ? null : self::luas((float) $this->luas);
    }

    /** "3 Unit" untuk barang, "1.850 m²" untuk tanah. */
    public function getJumlahTeksAttribute(): string
    {
        return $this->isTanah() && $this->luas !== null ? $this->luas_teks : $this->jumlah.' '.$this->satuan;
    }

    public function getKondisiTeksAttribute(): string
    {
        return $this->dihapus ? 'Dihapus ('.$this->alasan_hapus.')' : ($this->isTanah() ? 'Dikuasai Desa' : $this->kondisi);
    }

    public function getBadgeKondisiAttribute(): string
    {
        return match (true) {
            $this->dihapus => 'is-dead',
            $this->isTanah(), $this->kondisi === 'Baik' => 'is-active',
            $this->kondisi === 'Rusak Ringan' => 'is-pending',
            default => 'is-inactive',
        };
    }

    public static function rupiah(int|float $n): string
    {
        return 'Rp '.number_format($n, 0, ',', '.');
    }

    public static function luas(float $m2): string
    {
        return rtrim(rtrim(number_format($m2, 2, ',', '.'), '0'), ',').' m²';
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

    /** Masih dimiliki desa pada akhir tahun $tahun (sudah diperoleh & belum dihapus s.d. 31 Desember). */
    public function scopePosisi(Builder $q, int $tahun): Builder
    {
        return $q->where('tahun_perolehan', '<=', $tahun)
            ->where(fn ($q) => $q->whereNull('tanggal_hapus')->orWhereDate('tanggal_hapus', '>', Carbon::create($tahun)->endOfYear()->toDateString()));
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when($in['q'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('nama_barang', 'like', "%{$v}%")->orWhere('kode_barang', 'like', "%{$v}%")
                ->orWhere('merk_tipe', 'like', "%{$v}%")->orWhere('lokasi', 'like', "%{$v}%")
                ->orWhere('nomor_sertifikat', 'like', "%{$v}%")))
            ->when(in_array($in['golongan'] ?? null, self::GOLONGAN, true), fn ($q) => $q->where('golongan', $in['golongan']))
            ->when(in_array($in['asal'] ?? null, self::ASAL, true), fn ($q) => $q->where('asal', $in['asal']))
            ->when(($in['status'] ?? null) === 'aktif', fn ($q) => $q->whereNull('tanggal_hapus'))
            ->when(($in['status'] ?? null) === 'dihapus', fn ($q) => $q->whereNotNull('tanggal_hapus'))
            ->when(in_array($in['kondisi'] ?? null, self::KONDISI, true), fn ($q) => $q->where('kondisi', $in['kondisi'])->where('golongan', '!=', self::TANAH));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        return in_array($sort, self::SORTABLE, true)
            ? $q->orderBy($sort, $dir === 'desc' ? 'desc' : 'asc')->orderBy('id')
            : $q->orderBy('kode_barang');
    }
}
