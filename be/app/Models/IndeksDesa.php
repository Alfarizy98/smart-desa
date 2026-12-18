<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Indeks Desa (ID) per tahun — Permendesa PDTT No. 9 Tahun 2024.
 * Skor total & dimensi berskala 0–100. Status diisi sesuai penetapan Kemendesa.
 */
class IndeksDesa extends Model
{
    protected $table = 'indeks_desa';

    protected $guarded = ['id'];

    protected $casts = [
        'tahun' => 'integer',
        'skor' => 'float',
        'skor_layanan_dasar' => 'float',
        'skor_sosial' => 'float',
        'skor_ekonomi' => 'float',
        'skor_lingkungan' => 'float',
        'skor_aksesibilitas' => 'float',
        'skor_tata_kelola' => 'float',
    ];

    /** Indeks Desa diberlakukan mulai pengukuran 2024. */
    public const TAHUN_AWAL = 2024;

    /** Status kemajuan & kemandirian desa (urut naik) => kelas badge. */
    public const STATUS = [
        'Sangat Tertinggal' => 'is-dead',
        'Tertinggal' => 'is-pending',
        'Berkembang' => 'is-info',
        'Maju' => 'is-moved',
        'Mandiri' => 'is-active',
    ];

    public const SUMBER = ['Manual', 'API Kemendesa'];

    /** kolom => [label, ikon, tint, warna meter, sub dimensi]. */
    public const DIMENSI = [
        'skor_layanan_dasar' => ['Layanan Dasar', 'bi-hospital', 'tint-green', 'var(--sd-primary)', 'Pendidikan, kesehatan, utilitas dasar'],
        'skor_sosial' => ['Sosial', 'bi-people-fill', 'tint-blue', 'var(--sd-accent-blue)', 'Aktivitas & fasilitas masyarakat'],
        'skor_ekonomi' => ['Ekonomi', 'bi-graph-up-arrow', 'tint-amber', 'var(--sd-accent-amber)', 'Produksi desa & fasilitas pendukung ekonomi'],
        'skor_lingkungan' => ['Lingkungan', 'bi-tree-fill', 'tint-cyan', 'var(--sd-accent-cyan)', 'Pengelolaan lingkungan & penanggulangan bencana'],
        'skor_aksesibilitas' => ['Aksesibilitas', 'bi-signpost-split-fill', 'tint-purple', 'var(--sd-accent-purple)', 'Kondisi akses jalan & kemudahan akses'],
        'skor_tata_kelola' => ['Tata Kelola Pemerintahan Desa', 'bi-bank2', 'tint-rose', 'var(--sd-accent-rose)', 'Kelembagaan & pelayanan, tata kelola keuangan desa'],
    ];

    public function getBadgeAttribute(): string
    {
        return self::STATUS[$this->status] ?? 'is-inactive';
    }

    /** Dimensi yang terisi: [kolom => skor]. */
    public function dimensiTerisi(): array
    {
        return collect(array_keys(self::DIMENSI))
            ->mapWithKeys(fn ($k) => [$k => $this->{$k}])
            ->filter(fn ($v) => $v !== null)
            ->all();
    }

    /** Tahun pengukuran sebelumnya yang tercatat (untuk selisih skor). */
    public function sebelumnya(): ?self
    {
        return static::where('tahun', '<', $this->tahun)->orderByDesc('tahun')->first();
    }

    public static function format(?float $n): string
    {
        return $n === null ? '–' : number_format($n, 2, ',', '.');
    }
}
