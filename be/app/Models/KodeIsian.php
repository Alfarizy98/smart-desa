<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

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

    public const INPUT_TEKS = 'teks';

    public const INPUT_PARAGRAF = 'paragraf';

    public const INPUT_ANGKA = 'angka';

    public const INPUT_TANGGAL = 'tanggal';

    public const INPUT_PILIHAN = 'pilihan';

    /** Bentuk isian manual (form warga & form cetak) */
    public const INPUT = [
        self::INPUT_TEKS => 'Teks singkat',
        self::INPUT_PARAGRAF => 'Teks panjang',
        self::INPUT_ANGKA => 'Angka',
        self::INPUT_TANGGAL => 'Tanggal',
        self::INPUT_PILIHAN => 'Pilihan',
    ];

    /** @return list<string> */
    public function daftarPilihan(): array
    {
        return array_values(array_unique(array_filter(array_map('trim', preg_split('/\R/', (string) $this->pilihan)), 'strlen')));
    }

    /** Aturan validasi nilai isian ini (selalu wajib). */
    public function aturan(): array
    {
        return match ($this->jenis_input) {
            self::INPUT_PARAGRAF => ['required', 'string', 'max:500'],
            self::INPUT_ANGKA => ['required', 'string', 'max:30', 'regex:/^[0-9][0-9.,]*$/'],
            self::INPUT_TANGGAL => ['required', 'date_format:Y-m-d'],
            self::INPUT_PILIHAN => ['required', 'string', Rule::in($this->daftarPilihan())],
            default => ['required', 'string', 'max:255'],
        };
    }

    /** Nilai yang ditulis di surat: tanggal disimpan Y-m-d, dicetak "23 Desember 2026". */
    public function nilaiCetak(mixed $nilai): mixed
    {
        if ($this->jenis_input === self::INPUT_TANGGAL && is_string($nilai) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
            return Carbon::parse($nilai)->locale('id')->translatedFormat('j F Y');
        }

        return $nilai;
    }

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
