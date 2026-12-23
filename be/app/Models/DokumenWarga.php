<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Berkas yang diunggah warga di menu Dokumen (disimpan privat di disk "local").
 * Dokumen bertanda untuk_keluarga ikut tampil di akun anggota satu KK.
 * Petugas hanya melihatnya bila warga melampirkannya pada permohonan surat.
 */
class DokumenWarga extends Model
{
    protected $table = 'dokumen_warga';

    protected $guarded = ['id'];

    protected $casts = ['untuk_keluarga' => 'boolean'];

    public const DISK = 'local';

    public const MAKS_PER_AKUN = 30;

    /** Ukuran maksimal dalam KB (10 MB). */
    public const MAKS_KB = 10240;

    public const JENIS = [
        'KTP', 'Kartu Keluarga', 'Akta Kelahiran', 'Buku Nikah / Akta Perkawinan', 'Ijazah',
        'Pas Foto', 'Surat Pengantar RT/RW', 'Lainnya',
    ];

    protected static function booted(): void
    {
        static::deleted(fn (DokumenWarga $d) => Storage::disk(self::DISK)->delete($d->berkas));
    }

    public function akun(): BelongsTo
    {
        return $this->belongsTo(WargaAkun::class, 'warga_akun_id');
    }

    public function permohonan(): BelongsToMany
    {
        return $this->belongsToMany(PermohonanSurat::class, 'permohonan_lampiran')->withTimestamps();
    }

    /** Milik akun ini, atau dibagikan anggota satu KK (menurut No. KK penduduk saat ini). */
    public function scopeTerlihatOleh(Builder $q, WargaAkun $akun): Builder
    {
        $noKk = $akun->penduduk_id ? DB::table('penduduk')->where('id', $akun->penduduk_id)->value('no_kk') : null;

        return $q->where(fn ($w) => $w->where('warga_akun_id', $akun->id)
            ->when($noKk, fn ($w) => $w->orWhere(fn ($k) => $k->where('untuk_keluarga', true)
                ->whereIn('warga_akun_id', DB::table('warga_akun')->join('penduduk', 'penduduk.id', '=', 'warga_akun.penduduk_id')
                    ->where('penduduk.no_kk', $noKk)->select('warga_akun.id')))));
    }

    public function milik(WargaAkun $akun): bool
    {
        return $this->warga_akun_id === $akun->id;
    }

    public function gambar(): bool
    {
        return str_starts_with($this->mime, 'image/');
    }

    public function getUkuranTeksAttribute(): string
    {
        return $this->ukuran >= 1048576 ? number_format($this->ukuran / 1048576, 1, ',', '.').' MB' : max(1, (int) round($this->ukuran / 1024)).' KB';
    }

    /** Respons berkas inline (pratinjau) atau unduhan, dengan header aman. */
    public function respons(bool $unduh = false)
    {
        $ext = $this->mime === 'application/pdf' ? 'pdf' : ($this->mime === 'image/png' ? 'png' : 'jpg');
        $nama = \Illuminate\Support\Str::slug($this->nama) ?: 'dokumen';
        $header = ['Content-Type' => $this->mime, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'];
        if ($this->gambar()) {
            $header['Content-Security-Policy'] = "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox";
        }

        return Storage::disk(self::DISK)->response($this->berkas, "{$nama}.{$ext}", $header, $unduh ? 'attachment' : 'inline');
    }
}
