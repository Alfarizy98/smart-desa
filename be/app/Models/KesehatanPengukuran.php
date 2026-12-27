<?php

namespace App\Models;

use App\Models\Scopes\WargaScope;
use App\Support\Antropometri;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu kali penimbangan/pengukuran balita di posyandu (z-skor tersimpan, dihitung ulang tiap simpan). */
class KesehatanPengukuran extends Model
{
    protected $table = 'kesehatan_pengukuran';

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_ukur' => 'date',
        'berat_badan' => 'float', 'tinggi_badan' => 'float', 'lingkar_kepala' => 'float', 'lila' => 'float',
        'z_bbu' => 'float', 'z_tbu' => 'float', 'z_bbtb' => 'float',
        'vitamin_a' => 'boolean', 'asi_eksklusif' => 'boolean',
    ];

    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class)->withoutGlobalScope(WargaScope::class);
    }

    public function posyandu(): BelongsTo
    {
        return $this->belongsTo(Lembaga::class, 'posyandu_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getUmurBulanAttribute(): int
    {
        return Antropometri::bulan((int) $this->umur_hari);
    }

    public function getStuntingAttribute(): bool
    {
        return in_array($this->status_tbu, Antropometri::STUNTING, true);
    }

    /** Hitung ulang z-skor & status dari data penduduk + isian ukur. */
    public function hitungStatus(Penduduk $anak): void
    {
        $h = Antropometri::hitung($anak->jenis_kelamin ?? 'L', $anak->tanggal_lahir, $this->tanggal_ukur,
            $this->berat_badan, $this->tinggi_badan, $this->cara_ukur);

        $this->forceFill([
            'umur_hari' => $h['umur_hari'],
            'z_bbu' => $h['z_bbu'], 'z_tbu' => $h['z_tbu'], 'z_bbtb' => $h['z_bbtb'],
            'status_bbu' => $h['status_bbu'], 'status_tbu' => $h['status_tbu'], 'status_bbtb' => $h['status_bbtb'],
        ]);
    }
}
