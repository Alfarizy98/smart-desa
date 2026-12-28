<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Satu rincian APBDes: pendapatan per rekening, kegiatan belanja per bidang, atau pembiayaan. */
class KeuanganAnggaran extends Model
{
    protected $table = 'keuangan_anggaran';

    protected $guarded = ['id'];

    protected $casts = ['anggaran' => 'integer'];

    /** kelompok => [label, ikon, tint] */
    public const KELOMPOK = [
        'pendapatan' => ['Pendapatan', 'bi-arrow-down-left-circle', 'tint-green'],
        'belanja' => ['Belanja', 'bi-arrow-up-right-circle', 'tint-rose'],
        'pembiayaan_terima' => ['Penerimaan Pembiayaan', 'bi-box-arrow-in-down', 'tint-blue'],
        'pembiayaan_keluar' => ['Pengeluaran Pembiayaan', 'bi-box-arrow-up', 'tint-amber'],
    ];

    /** Kode rekening (Permendagri 20/2018). Belanja: bidang kegiatan. */
    public const REKENING = [
        'pendapatan' => [
            '4.1.1' => 'Hasil Usaha Desa',
            '4.1.2' => 'Hasil Aset Desa',
            '4.1.3' => 'Swadaya, Partisipasi & Gotong Royong',
            '4.1.4' => 'Lain-lain Pendapatan Asli Desa',
            '4.2.1' => 'Dana Desa',
            '4.2.2' => 'Bagi Hasil Pajak & Retribusi Daerah',
            '4.2.3' => 'Alokasi Dana Desa',
            '4.2.4' => 'Bantuan Keuangan Provinsi',
            '4.2.5' => 'Bantuan Keuangan Kabupaten/Kota',
            '4.3.4' => 'Hibah & Sumbangan Pihak Ketiga',
            '4.3.6' => 'Bunga Bank',
            '4.3.9' => 'Lain-lain Pendapatan Desa yang Sah',
        ],
        'belanja' => [
            '1' => 'Bidang Penyelenggaraan Pemerintahan Desa',
            '2' => 'Bidang Pelaksanaan Pembangunan Desa',
            '3' => 'Bidang Pembinaan Kemasyarakatan',
            '4' => 'Bidang Pemberdayaan Masyarakat',
            '5' => 'Bidang Penanggulangan Bencana, Darurat & Mendesak Desa',
        ],
        'pembiayaan_terima' => [
            '6.1.1' => 'SiLPA Tahun Sebelumnya',
            '6.1.2' => 'Pencairan Dana Cadangan',
            '6.1.3' => 'Hasil Penjualan Kekayaan Desa yang Dipisahkan',
        ],
        'pembiayaan_keluar' => [
            '6.2.1' => 'Pembentukan Dana Cadangan',
            '6.2.2' => 'Penyertaan Modal Desa (BUMDes)',
        ],
    ];

    /** Kelompok besar pendapatan (untuk ringkasan publik). */
    public const GOLONGAN_PENDAPATAN = ['4.1' => 'Pendapatan Asli Desa', '4.2' => 'Pendapatan Transfer', '4.3' => 'Pendapatan Lain-lain'];

    /** Sumber dana kegiatan belanja. */
    public const SUMBER_DANA = [
        'DDS' => 'Dana Desa',
        'ADD' => 'Alokasi Dana Desa',
        'PBH' => 'Bagi Hasil Pajak & Retribusi',
        'PAD' => 'Pendapatan Asli Desa',
        'BKP' => 'Bantuan Keuangan Provinsi',
        'BKK' => 'Bantuan Keuangan Kabupaten/Kota',
        'SILPA' => 'SiLPA',
        'LAIN' => 'Lain-lain',
    ];

    public function apbdes(): BelongsTo
    {
        return $this->belongsTo(KeuanganApbdes::class, 'apbdes_id');
    }

    public function realisasi(): HasMany
    {
        return $this->hasMany(KeuanganRealisasi::class, 'anggaran_id');
    }

    /** Uang keluar dari kas desa: realisasinya tidak boleh melebihi anggaran. */
    public function isPengeluaran(): bool
    {
        return in_array($this->kelompok, ['belanja', 'pembiayaan_keluar'], true);
    }

    public function getNamaRekeningAttribute(): string
    {
        return self::REKENING[$this->kelompok][$this->rekening] ?? $this->rekening;
    }

    public function getRealisasiTotalAttribute(): int
    {
        return (int) ($this->realisasi_sum_jumlah ?? $this->realisasi()->sum('jumlah'));
    }

    public function getSisaAttribute(): int
    {
        return $this->anggaran - $this->realisasi_total;
    }

    public function getPersenAttribute(): float
    {
        return KeuanganApbdes::persen($this->realisasi_total, $this->anggaran);
    }

    /** "2.2.01 Pembangunan Jalan …" untuk pilihan & daftar transaksi. */
    public function getLabelAttribute(): string
    {
        return trim(($this->kode ?: $this->rekening).' '.$this->uraian);
    }
}
