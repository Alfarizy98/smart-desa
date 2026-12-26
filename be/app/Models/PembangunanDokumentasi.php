<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** Catatan progres berkala satu kegiatan pembangunan (tanggal, persentase, foto). */
class PembangunanDokumentasi extends Model
{
    protected $table = 'pembangunan_dokumentasi';

    protected $guarded = ['id'];

    protected $casts = ['tanggal' => 'date', 'persentase' => 'integer'];

    public function pembangunan(): BelongsTo
    {
        return $this->belongsTo(Pembangunan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto ? Storage::disk('public')->url($this->foto) : null;
    }
}
