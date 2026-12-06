<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Kode isian KUSTOM template surat. Kode SISTEM (bawaan) ada di
 * App\Support\KodeIsianRegistry; mesin penggabungnya App\Support\SuratMerge.
 *
 * sumber_field HANYA boleh dari whitelist SUMBER_* (bukan kolom bebas) — mencegah
 * template membaca kolom sensitif/teknis.
 */
class KodeIsian extends Model
{
    protected $table = 'kode_isian';

    protected $guarded = ['id'];

    public const PENDUDUK = 'penduduk';

    public const DESA = 'desa';

    public const MANUAL = 'manual';

    public const TIPE = [
        self::PENDUDUK => 'Data Pemohon',
        self::DESA => 'Identitas Desa',
        self::MANUAL => 'Isian Manual',
    ];

    /** kolom/atribut Penduduk => label */
    public const SUMBER_PENDUDUK = [
        'tempat_lahir' => 'Tempat lahir',
        'tanggal_lahir' => 'Tanggal lahir',
        'umur' => 'Umur (tahun)',
        'golongan_darah' => 'Golongan darah',
        'suku' => 'Suku',
        'pendidikan_kk' => 'Pendidikan (dalam KK)',
        'pendidikan_ditempuh' => 'Pendidikan sedang ditempuh',
        'shdk' => 'Hubungan dalam keluarga',
        'nama_ayah' => 'Nama ayah',
        'nama_ibu' => 'Nama ibu',
        'alamat' => 'Alamat (jalan)',
        'rt' => 'RT',
        'rw' => 'RW',
        'dusun' => 'Dusun',
        'alamat_sebelumnya' => 'Alamat sebelumnya',
        'status_penduduk' => 'Status penduduk (Tetap/Tidak Tetap)',
        'no_paspor' => 'No. paspor',
        'no_kitas' => 'No. KITAS/KITAP',
        'negara_asal' => 'Negara asal',
        'telepon' => 'Telepon',
        'email' => 'Email',
    ];

    /** kolom IdentitasDesa => label */
    public const SUMBER_DESA = [
        'kode_kecamatan' => 'Kode kecamatan',
        'kode_kabupaten' => 'Kode kabupaten',
        'kode_provinsi' => 'Kode provinsi',
        'telepon' => 'Telepon kantor desa',
        'email' => 'Email desa',
        'website' => 'Website desa',
        'nip_kepala_desa' => 'NIP kepala desa',
        'nama_sekretaris' => 'Nama sekretaris desa',
        'nip_sekretaris' => 'NIP sekretaris desa',
        'luas_wilayah' => 'Luas wilayah',
    ];

    public static function sumberUntuk(?string $tipe): array
    {
        return match ($tipe) {
            self::PENDUDUK => self::SUMBER_PENDUDUK,
            self::DESA => self::SUMBER_DESA,
            default => [],
        };
    }

    public function getTipeLabelAttribute(): string
    {
        return self::TIPE[$this->tipe] ?? $this->tipe;
    }

    public function getSumberLabelAttribute(): ?string
    {
        return self::sumberUntuk($this->tipe)[$this->sumber_field] ?? null;
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when($in['q'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('kode', 'like', "%{$v}%")
                ->orWhere('keterangan', 'like', "%{$v}%")))
            ->when($in['tipe'] ?? null, fn ($q, $v) => $q->where('tipe', $v));
    }
}
