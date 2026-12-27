<?php

namespace App\Models;

use App\Models\Scopes\WargaScope;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Warga & non-warga sama-sama di tabel ini, dibedakan `status_warga`.
 * Global scope WargaScope → query default hanya warga (lihat Scopes/WargaScope).
 */
#[ScopedBy([WargaScope::class])]
class Penduduk extends Model
{
    protected $table = 'penduduk';

    /** Kolom yang boleh diisi massal — selain FK internal yang di-set eksplisit. */
    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'tanggal_kawin' => 'date',
        'tanggal_cerai' => 'date',
        'tanggal_akhir_paspor' => 'date',
        'tanggal_akhir_kitas' => 'date',
        'berat_lahir' => 'decimal:1',
    ];

    public const WARGA = 'warga';

    public const NON_WARGA = 'non_warga';

    /** Label dusun untuk non-warga — sama dgn simpul wilayah terkunci "LUAR DESA". */
    public const LUAR_DESA = 'LUAR DESA';

    /**
     * Status KK otomatis (lihat Keluarga::arsipkanBilaKosong / aktifkanKembali):
     * - anggota terakhir yang hidup meninggal/pindah/keluar/dihapus → KK jadi Arsip;
     * - anggota KK Arsip kembali hidup (kematian dibatalkan, pindah masuk) → KK Aktif lagi.
     * Ikut transaction peristiwa pemicunya. Update massal (query builder) tidak memicu ini.
     */
    protected static function booted(): void
    {
        static::saved(function (Penduduk $p) {
            if ($p->wasRecentlyCreated) {
                return;
            }
            if ($p->wasChanged('status_dasar')) {
                $p->status_dasar === 'hidup'
                    ? Keluarga::aktifkanKembali($p->keluarga_id)
                    : Keluarga::arsipkanBilaKosong($p->keluarga_id);
            }
            if ($p->wasChanged('keluarga_id')) {
                Keluarga::arsipkanBilaKosong($p->getOriginal('keluarga_id'));
            }
        });

        static::deleted(fn (Penduduk $p) => Keluarga::arsipkanBilaKosong($p->keluarga_id));
    }

    /** Query tanpa WargaScope: warga + non-warga (list, ekspor, route binding, surat). */
    public static function semua(): Builder
    {
        return static::withoutGlobalScope(WargaScope::class);
    }

    /** Route {penduduk} harus bisa membuka non-warga juga (rincian/ubah/hapus). */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return parent::resolveRouteBindingQuery(
            $query->withoutGlobalScope(WargaScope::class), $value, $field
        );
    }

    /**
     * Rule validasi "NIK milik WARGA terdaftar". Rule exists mentah tidak terkena
     * WargaScope, jadi modul kependudukan (KK, kelahiran, kematian) memakai ini
     * agar NIK non-warga ditolak.
     */
    public static function ruleNikWarga(): \Illuminate\Validation\Rules\Exists
    {
        return \Illuminate\Validation\Rule::exists('penduduk', 'nik')->where('status_warga', self::WARGA);
    }

    public function isNonWarga(): bool
    {
        return $this->status_warga === self::NON_WARGA;
    }

    /** Whitelist kolom sortir dari header tabel FE (?sort=&dir=). */
    public const SORTABLE = ['nik', 'nama', 'umur'];

    /** Batas umur hak pilih (UU Pemilu): 17 tahun, atau sudah/pernah kawin. */
    public const UMUR_PEMILIH = 17;

    /* ---------------------------------------------------------------- relasi */

    public function wilayahRt(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'wilayah_id');
    }

    public function keluarga(): BelongsTo
    {
        return $this->belongsTo(Keluarga::class, 'keluarga_id');
    }

    public function ayah(): BelongsTo
    {
        return $this->belongsTo(self::class, 'ayah_id');
    }

    public function ibu(): BelongsTo
    {
        return $this->belongsTo(self::class, 'ibu_id');
    }

    /** Riwayat penimbangan/pengukuran balita (modul Kesehatan). */
    public function pengukuran(): HasMany
    {
        return $this->hasMany(KesehatanPengukuran::class)->orderByDesc('tanggal_ukur');
    }

    public function pengukuranTerakhir(): HasOne
    {
        return $this->hasOne(KesehatanPengukuran::class)->ofMany(['tanggal_ukur' => 'max', 'id' => 'max']);
    }

    public function kehamilan(): HasMany
    {
        return $this->hasMany(KesehatanKehamilan::class);
    }

    /** Balita: warga hidup berumur 0–60 bulan pada tanggal acuan. */
    public function scopeBalita(Builder $q, ?\DateTimeInterface $acuan = null): Builder
    {
        $acuan = $acuan ? Carbon::instance($acuan) : today();

        return $q->where('status_dasar', 'hidup')->whereNotNull('tanggal_lahir')
            ->whereDate('tanggal_lahir', '>=', $acuan->copy()->subDays(\App\Support\Antropometri::UMUR_MAKS_HARI)->toDateString())
            ->whereDate('tanggal_lahir', '<=', $acuan->toDateString());
    }

    /* ------------------------------------------------------------- accessor */

    public function getUmurAttribute(): ?int
    {
        return $this->tanggal_lahir?->age;
    }

    public function getDusunAttribute(): ?string
    {
        if ($this->isNonWarga()) {
            return self::LUAR_DESA;
        }

        return $this->wilayahRt?->parent?->parent?->nama;
    }

    /** "Laki-laki" / "Perempuan" / "-" (non-warga boleh tanpa jenis kelamin). */
    public function getJenisKelaminLabelAttribute(): string
    {
        return match ($this->jenis_kelamin) {
            'L' => 'Laki-laki',
            'P' => 'Perempuan',
            default => '-',
        };
    }

    public function getRwAttribute(): ?string
    {
        return $this->wilayahRt?->parent?->nama;
    }

    public function getRtAttribute(): ?string
    {
        return $this->wilayahRt?->nama;
    }

    /** Inisial 2 huruf untuk avatar SVG (meniru FE). */
    public function getInisialAttribute(): string
    {
        $kata = preg_split('/\s+/', trim($this->nama)) ?: [];

        return strtoupper(mb_substr($kata[0] ?? '', 0, 1).mb_substr($kata[1] ?? ($kata[0] ?? ''), count($kata) > 1 ? 0 : 1, 1));
    }

    /**
     * NIK tersamar untuk ekspor/berkas yang bisa tersebar: 4 digit awal + 4 akhir
     * ditampilkan, bagian tengah (tanggal lahir + nomor urut) disembunyikan.
     * Contoh: 3203010101230000 → 3203********0000.
     */
    public function getNikTersamarAttribute(): ?string
    {
        return static::samarkanNik($this->nik);
    }

    public static function samarkanNik(?string $nik): ?string
    {
        if (! $nik) {
            return $nik;
        }

        return strlen($nik) === 16
            ? substr($nik, 0, 4).str_repeat('*', 8).substr($nik, -4)
            : $nik;
    }

    /* ---------------------------------------------------------------- scope */

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when($in['q'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('nama', 'like', "%{$v}%")
                ->orWhere('nik', 'like', "%{$v}%")
                ->orWhere('no_kk', 'like', "%{$v}%")))
            ->when($in['status_warga'] ?? null, fn ($q, $v) => $q->where('status_warga', $v))
            // "Luar Desa" ⇔ non-warga (+ warga yg memang tercatat di wilayah Luar Desa)
            ->when($in['dusun'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q
                ->whereHas('wilayahRt.parent.parent', fn ($q) => $q->where('nama', $v))
                ->when(strtoupper($v) === self::LUAR_DESA, fn ($q) => $q->orWhere('status_warga', self::NON_WARGA))))
            ->when($in['rw'] ?? null, fn ($q, $v) => $q->whereHas(
                'wilayahRt.parent', fn ($q) => $q->where('nama', $v)))
            ->when($in['rt'] ?? null, fn ($q, $v) => $q->whereHas(
                'wilayahRt', fn ($q) => $q->where('nama', $v)))
            ->when($in['jenis_kelamin'] ?? null, fn ($q, $v) => $q->where('jenis_kelamin', $v))
            ->when($in['status_dasar'] ?? null, fn ($q, $v) => $q->where('status_dasar', $v))
            ->when($in['agama'] ?? null, fn ($q, $v) => $q->where('agama', $v))
            ->when($in['pendidikan'] ?? null, fn ($q, $v) => $q->where('pendidikan_kk', $v))
            ->when($in['pekerjaan'] ?? null, fn ($q, $v) => $q->where('pekerjaan', $v))
            ->when($in['status_kawin'] ?? null, fn ($q, $v) => $q->where('status_kawin', $v))
            ->when($in['status_penduduk'] ?? null, fn ($q, $v) => $q->where('status_penduduk', $v))
            ->when($in['golongan_darah'] ?? null, fn ($q, $v) => $q->where('golongan_darah', $v))
            ->when($in['kewarganegaraan'] ?? null, fn ($q, $v) => $q->where('kewarganegaraan', $v))
            ->when($in['kelompok_umur'] ?? null, function ($q, $v) {
                [$min, $max] = array_pad(explode('-', $v), 2, null);
                if (! is_numeric($min) || ! is_numeric($max)) {
                    return;
                }
                // umur N tahun ⇔ tanggal_lahir dalam rentang [now - (max+1) thn + 1 hari, now - min thn].
                // whereDate (bukan whereBetween string): kolom tersimpan 'Y-m-d 00:00:00', sehingga
                // perbandingan string dgn 'Y-m-d' melewatkan orang yang berulang tahun tepat hari ini.
                $q->whereDate('tanggal_lahir', '>=', Carbon::today()->subYears((int) $max + 1)->addDay()->toDateString())
                    ->whereDate('tanggal_lahir', '<=', Carbon::today()->subYears((int) $min)->toDateString());
            });
    }

    /**
     * Calon pemilih pada tanggal pemilihan (laporan turunan, tanpa tabel):
     * status_dasar hidup DAN (umur ≥ 17 pada tanggal itu ATAU sudah/pernah kawin).
     * Non-warga otomatis tersaring oleh WargaScope.
     */
    public function scopeCalonPemilih(Builder $q, Carbon $tanggal): Builder
    {
        $batasLahir = $tanggal->copy()->subYears(self::UMUR_PEMILIH)->toDateString();

        return $q->where('status_dasar', 'hidup')->where(fn ($w) => $w
            ->whereDate('tanggal_lahir', '<=', $batasLahir) // whereDate: aman utk nilai 'Y-m-d' maupun 'Y-m-d H:i:s'
            ->orWhere(fn ($k) => $k->whereNotNull('status_kawin')->where('status_kawin', '!=', 'Belum Kawin')));
    }

    /** Umur (tahun penuh) pada tanggal tertentu — mis. tanggal pemilihan. */
    public function umurPada(Carbon $tanggal): ?int
    {
        return $this->tanggal_lahir ? (int) $this->tanggal_lahir->diffInYears($tanggal) : null;
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        $dir = strtolower($dir ?? 'asc') === 'desc' ? 'desc' : 'asc';

        if (! in_array($sort, self::SORTABLE, true)) {
            return $q->latest('id');
        }

        // umur diturunkan dari tanggal_lahir (umur naik = tanggal lahir turun)
        if ($sort === 'umur') {
            return $q->orderBy('tanggal_lahir', $dir === 'asc' ? 'desc' : 'asc');
        }

        return $q->orderBy($sort, $dir);
    }

    /** Angka stat-chip halaman list. */
    public static function stats(): array
    {
        $dasar = static::query()
            ->selectRaw("count(*) total")
            ->selectRaw("sum(jenis_kelamin = 'L') laki")
            ->selectRaw("sum(jenis_kelamin = 'P') perempuan")
            ->selectRaw("sum(shdk = 'Kepala Keluarga') kepala_keluarga")
            ->first();

        return [
            'total' => (int) $dasar->total,
            'laki' => (int) $dasar->laki,
            'perempuan' => (int) $dasar->perempuan,
            'kepala_keluarga' => (int) $dasar->kepala_keluarga,
            // Demografi di atas = warga saja (scope); non-warga dihitung terpisah
            'non_warga' => static::semua()->where('status_warga', self::NON_WARGA)->count(),
        ];
    }
}
