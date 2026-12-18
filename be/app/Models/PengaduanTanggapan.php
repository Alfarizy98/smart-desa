<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengaduanTanggapan extends Model
{
    protected $table = 'pengaduan_tanggapan';

    protected $guarded = ['id'];

    protected $casts = ['tanggal' => 'date'];

    public function pengaduan(): BelongsTo
    {
        return $this->belongsTo(Pengaduan::class);
    }
}
