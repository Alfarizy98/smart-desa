<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Transaksi realisasi (penerimaan/pengeluaran kas) atas satu rincian APBDes. */
class KeuanganRealisasi extends Model
{
    protected $table = 'keuangan_realisasi';

    protected $guarded = ['id'];

    protected $casts = ['tanggal' => 'date', 'jumlah' => 'integer'];

    public function anggaran(): BelongsTo
    {
        return $this->belongsTo(KeuanganAnggaran::class, 'anggaran_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Transaksi milik satu APBDes. */
    public function scopeMilik(Builder $q, KeuanganApbdes $apbdes): Builder
    {
        return $q->whereHas('anggaran', fn ($a) => $a->where('apbdes_id', $apbdes->id));
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        $bulan = (int) ($in['bulan'] ?? 0);

        return $q
            ->when($bulan >= 1 && $bulan <= 12, fn ($q) => $q->whereMonth('tanggal', $bulan))
            ->when(array_key_exists($in['kelompok'] ?? '', KeuanganAnggaran::KELOMPOK), fn ($q) => $q->whereHas('anggaran', fn ($a) => $a->where('kelompok', $in['kelompok'])))
            ->when(trim((string) ($in['q'] ?? '')), fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('uraian', 'like', "%{$v}%")->orWhere('nomor_bukti', 'like', "%{$v}%")));
    }
}
