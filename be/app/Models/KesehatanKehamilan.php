<?php

namespace App\Models;

use App\Models\Scopes\WargaScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pendataan ibu hamil (sasaran posyandu/bidan desa). */
class KesehatanKehamilan extends Model
{
    protected $table = 'kesehatan_kehamilan';

    protected $guarded = ['id'];

    protected $casts = [
        'hpht' => 'date', 'hpl' => 'date', 'tanggal_selesai' => 'date',
        'faktor_risiko' => 'array', 'buku_kia' => 'boolean', 'lila' => 'float', 'tinggi_badan' => 'float',
    ];

    public const STATUS = ['Hamil', 'Melahirkan', 'Keguguran'];

    /** Faktor risiko tinggi kehamilan (yang bertanda * dideteksi otomatis). */
    public const FAKTOR_RISIKO = [
        'Usia ibu < 20 tahun*', 'Usia ibu > 35 tahun*', 'Kurang Energi Kronis (LiLA < 23,5 cm)*', 'Tinggi badan < 145 cm*',
        'Jarak kehamilan < 2 tahun', 'Hamil anak ke-4 atau lebih*', 'Anemia', 'Hipertensi', 'Riwayat keguguran', 'Riwayat persalinan sulit', 'Penyakit penyerta',
    ];

    public const BATAS_KEK = 23.5;

    public const SORTABLE = ['hpl', 'hpht'];

    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class)->withoutGlobalScope(WargaScope::class);
    }

    public function posyandu(): BelongsTo
    {
        return $this->belongsTo(Lembaga::class, 'posyandu_id');
    }

    /** Usia kehamilan (minggu + hari) pada tanggal acuan; hanya untuk yang masih hamil. */
    public function usiaKehamilan(?\DateTimeInterface $acuan = null): ?array
    {
        if (! $this->hpht) {
            return null;
        }
        $hari = (int) $this->hpht->copy()->startOfDay()->diffInDays(($acuan ? \Illuminate\Support\Carbon::instance($acuan) : today())->startOfDay(), false);

        return $hari < 0 ? null : ['minggu' => intdiv($hari, 7), 'hari' => $hari % 7];
    }

    public function getUsiaTeksAttribute(): string
    {
        $u = $this->status === 'Hamil' ? $this->usiaKehamilan() : null;

        return $u ? "{$u['minggu']} mgg {$u['hari']} hr" : '-';
    }

    /** Trimester 1–3 berdasar usia kehamilan saat ini. */
    public function getTrimesterAttribute(): ?int
    {
        $u = $this->status === 'Hamil' ? $this->usiaKehamilan() : null;

        return $u ? ($u['minggu'] < 14 ? 1 : ($u['minggu'] < 28 ? 2 : 3)) : null;
    }

    public function getRisikoTinggiAttribute(): bool
    {
        return ! empty($this->faktor_risiko);
    }

    public function getBadgeStatusAttribute(): string
    {
        return ['Hamil' => 'is-info', 'Melahirkan' => 'is-active', 'Keguguran' => 'is-inactive'][$this->status] ?? 'is-inactive';
    }

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('status', 'Hamil');
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when($in['q'] ?? null, fn ($q, $v) => $q->whereHas('penduduk', fn ($q) => $q->where('nama', 'like', "%{$v}%")->orWhere('nik', 'like', "%{$v}%")))
            ->when(in_array($in['status'] ?? null, self::STATUS, true), fn ($q) => $q->where('status', $in['status']))
            ->when(($in['risiko'] ?? null) === '1', fn ($q) => $q->whereNotNull('faktor_risiko')->where('faktor_risiko', '!=', '[]'))
            ->when((int) ($in['posyandu'] ?? 0), fn ($q, $v) => $q->where('posyandu_id', $v));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        return in_array($sort, self::SORTABLE, true)
            ? $q->orderBy($sort, $dir === 'desc' ? 'desc' : 'asc')->orderBy('id')
            : $q->orderByRaw("CASE WHEN status = 'Hamil' THEN 0 ELSE 1 END")->orderBy('hpl');
    }
}
