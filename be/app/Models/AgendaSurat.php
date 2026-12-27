<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Buku Agenda (surat masuk & surat keluar dinas) dan sumber Buku Ekspedisi.
 * Surat layanan warga yang dibuat lewat Cetak Surat tetap di tabel `surat`
 * dan ikut tampil di Buku Agenda Surat Keluar.
 */
class AgendaSurat extends Model
{
    protected $table = 'agenda_surat';

    protected $guarded = ['id'];

    protected $casts = ['tanggal' => 'date', 'tanggal_surat' => 'date'];

    public const JENIS = ['Masuk', 'Keluar'];

    public const SORTABLE = ['nomor_agenda', 'tanggal', 'pihak'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function nomorBerikutnya(string $jenis, int $tahun): int
    {
        return (int) static::where('jenis', $jenis)->where('tahun', $tahun)->max('nomor_agenda') + 1;
    }

    public function getLabelPihakAttribute(): string
    {
        return $this->jenis === 'Masuk' ? 'Pengirim' : 'Ditujukan Kepada';
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when($in['q'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('perihal', 'like', "%{$v}%")->orWhere('pihak', 'like', "%{$v}%")->orWhere('nomor_surat', 'like', "%{$v}%")))
            ->when((int) ($in['tahun'] ?? 0), fn ($q, $v) => $q->where('tahun', $v))
            ->when((int) ($in['bulan'] ?? 0), fn ($q, $v) => $q->whereMonth('tanggal', $v));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        return in_array($sort, self::SORTABLE, true)
            ? $q->orderBy($sort, $dir === 'asc' ? 'asc' : 'desc')->orderByDesc('id')
            : $q->orderByDesc('tahun')->orderByDesc('nomor_agenda');
    }
}
