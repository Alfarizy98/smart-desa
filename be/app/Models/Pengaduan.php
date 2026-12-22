<?php

namespace App\Models;

use App\Models\Scopes\WargaScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/** Pengaduan warga (layanan mandiri) — ditanggapi & diubah statusnya oleh admin. */
class Pengaduan extends Model
{
    protected $table = 'pengaduan';

    protected $guarded = ['id'];

    protected $hidden = ['kode_lacak'];

    protected $casts = [
        'anonim' => 'boolean',
        'tanggal_lapor' => 'date',
    ];

    /** status => [kelas badge, ikon chip, tint chip]. */
    public const STATUS = [
        'Baru' => ['is-info', 'bi-inbox-fill', 'tint-cyan'],
        'Diproses' => ['is-pending', 'bi-hourglass-split', 'tint-amber'],
        'Selesai' => ['is-active', 'bi-check-circle-fill', 'tint-green'],
        'Ditolak' => ['is-dead', 'bi-x-circle-fill', 'tint-rose'],
    ];

    /** kategori => ikon (selaras FE). */
    public const KATEGORI = [
        'Infrastruktur' => 'bi-cone-striped',
        'Pelayanan Publik' => 'bi-briefcase-fill',
        'Lingkungan' => 'bi-tree-fill',
        'Sosial & Kemasyarakatan' => 'bi-people-fill',
        'Keamanan & Ketertiban' => 'bi-shield-exclamation',
        'Lainnya' => 'bi-three-dots',
    ];

    /** Kunci ?sort= (FE) → kolom. */
    public const SORTABLE = [
        'kode_tiket' => 'kode_tiket',
        'kategori' => 'kategori',
        'tanggal_lapor' => 'tanggal_lapor',
    ];

    public function tanggapan(): HasMany
    {
        return $this->hasMany(PengaduanTanggapan::class)->orderBy('tanggal')->orderBy('id');
    }

    public function dusun(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'wilayah_id');
    }

    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class)->withoutGlobalScope(WargaScope::class);
    }

    public function getBadgeAttribute(): string
    {
        return self::STATUS[$this->status][0] ?? 'is-inactive';
    }

    public function getIkonKategoriAttribute(): string
    {
        return self::KATEGORI[$this->kategori] ?? 'bi-three-dots';
    }

    public function getInisialAttribute(): string
    {
        $kata = preg_split('/\s+/', trim((string) $this->nama_pelapor)) ?: [];

        return strtoupper(mb_substr($kata[0] ?? '', 0, 1).mb_substr($kata[1] ?? ($kata[0] ?? ''), count($kata) > 1 ? 0 : 1, 1));
    }

    /** URL lampiran bila berkasnya benar-benar ada di disk public. */
    public function getLampiranUrlAttribute(): ?string
    {
        return $this->lampiran && Storage::disk('public')->exists($this->lampiran)
            ? Storage::disk('public')->url($this->lampiran) : null;
    }

    public function getLampiranNamaAttribute(): ?string
    {
        return $this->lampiran ? basename($this->lampiran) : null;
    }

    /** "PGD-2026-013" — nomor urut per tahun berikutnya. */
    public static function kodeBaru(?int $tahun = null): string
    {
        $tahun ??= (int) now()->year;
        $awalan = "PGD-{$tahun}-";
        // Dibandingkan sebagai angka: urutan teks salah begitu nomor melewati 999
        $maks = static::where('kode_tiket', 'like', $awalan.'%')->pluck('kode_tiket')
            ->map(fn ($k) => (int) substr($k, strlen($awalan)))->max() ?? 0;

        return sprintf('%s%03d', $awalan, $maks + 1);
    }

    /** Kode rahasia pelapor untuk cek status: 8 karakter tanpa huruf/angka yang mirip (0/O, 1/I/L). */
    public static function kodeLacakBaru(): string
    {
        $huruf = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

        return collect(range(1, 8))->map(fn () => $huruf[random_int(0, strlen($huruf) - 1)])->implode('');
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when($in['q'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('kode_tiket', 'like', "%{$v}%")
                ->orWhere('judul', 'like', "%{$v}%")
                // Nama pelapor anonim tidak boleh bisa ditebak lewat pencarian
                ->orWhere(fn ($q) => $q->where('anonim', false)->where('nama_pelapor', 'like', "%{$v}%"))))
            ->when($in['kategori'] ?? null, fn ($q, $v) => $q->where('kategori', $v))
            ->when($in['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($in['dusun'] ?? null, fn ($q, $v) => $q->whereHas('dusun', fn ($q) => $q->where('nama', $v)))
            ->when($in['tanggal_lapor'] ?? null, fn ($q, $v) => $q->whereDate('tanggal_lapor', $v));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        $dir = strtolower($dir ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return isset(self::SORTABLE[$sort])
            ? $q->orderBy(self::SORTABLE[$sort], $dir)->orderBy('id', $dir)
            : $q->orderBy('kode_tiket');
    }

    /** Jumlah per status (chip ringkasan, seluruh data). */
    public static function stats(): array
    {
        $n = static::selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');

        return collect(array_keys(self::STATUS))->mapWithKeys(fn ($s) => [$s => (int) ($n[$s] ?? 0)])->all();
    }
}
