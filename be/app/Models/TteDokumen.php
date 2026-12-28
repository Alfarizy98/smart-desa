<?php

namespace App\Models;

use App\Support\Tte\KunciTte;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Catatan satu penandatanganan elektronik surat. Kode dicetak di QR surat dan membuka
 * halaman verifikasi publik. TTE Web: integritas dijamin tanda tangan digital server
 * atas payload() — catatan yang diubah langsung di database akan terdeteksi.
 */
class TteDokumen extends Model
{
    protected $table = 'tte_dokumen';

    protected $guarded = ['id'];

    protected $casts = ['tanggal_surat' => 'date', 'ditandatangani_pada' => 'datetime', 'dicabut_pada' => 'datetime'];

    public const WEB = 'web';

    public const BSRE = 'bsre';

    public const JENIS = [self::WEB => 'TTE Web Desa', self::BSRE => 'TTE Tersertifikasi BSrE'];

    public const SAH = 'Sah';

    public const DICABUT = 'Dicabut';

    public function surat(): BelongsTo
    {
        return $this->belongsTo(Surat::class);
    }

    public function pejabat(): BelongsTo
    {
        return $this->belongsTo(PemerintahDesa::class, 'pemerintah_desa_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isSah(): bool
    {
        return $this->status === self::SAH;
    }

    public function scopeSah(Builder $q): Builder
    {
        return $q->where('status', self::SAH);
    }

    /** TTE-7KQ2-M9XA — huruf/angka yang tidak mudah tertukar (tanpa 0/O/1/I). */
    public static function kodeBaru(): string
    {
        $abjad = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $acak = collect(range(1, 8))->map(fn () => $abjad[random_int(0, strlen($abjad) - 1)])->implode('');
            $kode = 'TTE-'.substr($acak, 0, 4).'-'.substr($acak, 4);
        } while (static::where('kode', $kode)->exists());

        return $kode;
    }

    public static function normalKode(string $kode): string
    {
        return strtoupper(trim($kode));
    }

    public function getUrlVerifikasiAttribute(): string
    {
        return route('web.verifikasi.show', $this->kode);
    }

    /** Data yang ditandatangani server: perubahan satu kolom pun membuat tanda tangan tidak cocok. */
    public function payload(): string
    {
        return implode('|', [
            $this->kode, $this->jenis, $this->hash_dokumen, (string) $this->no_surat, $this->nama_surat,
            (string) $this->nama_pemohon, $this->tanggal_surat?->format('Y-m-d'), $this->penandatangan,
            (string) $this->jabatan, $this->ditandatangani_pada?->utc()->format('Y-m-d\TH:i:s\Z'),
        ]);
    }

    /** null = tidak berlaku (TTE BSrE: keabsahan dari sertifikat di dalam PDF). */
    public function integritasCatatan(): ?bool
    {
        return $this->jenis === self::WEB && $this->tanda_tangan
            ? app(KunciTte::class)->periksa($this->payload(), $this->tanda_tangan)
            : null;
    }

    /** "Andi Baso" → "A*** B***" untuk halaman publik. */
    public function getPemohonSamarAttribute(): string
    {
        return collect(preg_split('/\s+/', trim((string) $this->nama_pemohon)))->filter()
            ->map(fn ($k) => Str::upper(mb_substr($k, 0, 1)).str_repeat('*', max(2, min(4, mb_strlen($k) - 1))))
            ->implode(' ') ?: '-';
    }
}
