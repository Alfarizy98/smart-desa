<?php

namespace App\Models;

use App\Models\Scopes\WargaScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Permohonan surat dari warga/non-warga — dicatat operator
 * atau diajukan sendiri lewat Layanan Mandiri (kolom `sumber`). Lihat migration untuk alur status.
 */
class PermohonanSurat extends Model
{
    protected $table = 'permohonan_surat';

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_kirim' => 'datetime',
        'isian' => 'array',
    ];

    public const OPERATOR = 'Operator';

    public const ONLINE = 'Online';

    public const BELUM_LENGKAP = 'Belum Lengkap';

    public const DIPERIKSA = 'Sedang Diperiksa';

    public const MENUNGGU_TTD = 'Menunggu Tandatangan';

    public const SIAP_DIAMBIL = 'Siap Diambil';

    public const SUDAH_DIAMBIL = 'Sudah Diambil';

    public const DIBATALKAN = 'Dibatalkan';

    public const STATUS = [
        self::BELUM_LENGKAP, self::DIPERIKSA, self::MENUNGGU_TTD,
        self::SIAP_DIAMBIL, self::SUDAH_DIAMBIL, self::DIBATALKAN,
    ];

    /** status => [class pil, ikon, label chip stat, tint chip] (selaras FE). */
    public const TAMPILAN = [
        self::BELUM_LENGKAP => ['is-dead', 'bi-exclamation-circle', 'Belum Lengkap', 'tint-rose'],
        self::DIPERIKSA => ['is-pending', 'bi-search', 'Sedang Diperiksa', 'tint-amber'],
        self::MENUNGGU_TTD => ['is-purple', 'bi-vector-pen', 'Menunggu TTD', 'tint-purple'],
        self::SIAP_DIAMBIL => ['is-info', 'bi-bell', 'Siap Diambil', 'tint-cyan'],
        self::SUDAH_DIAMBIL => ['is-active', 'bi-check-circle-fill', 'Sudah Diambil', 'tint-green'],
        self::DIBATALKAN => ['is-inactive', 'bi-x-circle', 'Dibatalkan', 'tint-gray'],
    ];

    /**
     * Transisi yang boleh dilakukan operator lewat tombol aksi (status asal => tujuan).
     * Sedang Diperiksa → Menunggu Tandatangan TIDAK ada di sini: hanya lewat
     * penerbitan surat (SuratService::terbitkan), agar selalu ada surat_id.
     */
    public const TRANSISI = [
        self::BELUM_LENGKAP => [self::DIPERIKSA, self::DIBATALKAN],
        self::DIPERIKSA => [self::BELUM_LENGKAP, self::DIBATALKAN],
        self::MENUNGGU_TTD => [self::SIAP_DIAMBIL, self::DIBATALKAN],
        self::SIAP_DIAMBIL => [self::SUDAH_DIAMBIL, self::DIBATALKAN],
        self::SUDAH_DIAMBIL => [],
        self::DIBATALKAN => [],
    ];

    /** Kunci ?sort= (nama dari FE) → kolom. */
    public const SORTABLE = [
        'no_antrean' => 'no_antrean',
        'nik' => 'nik_pemohon',
        'nama_penduduk' => 'nama_pemohon',
        'jenis_surat' => 'nama_surat',
        'tanggal_kirim' => 'tanggal_kirim',
    ];

    public function jenisSurat(): BelongsTo
    {
        return $this->belongsTo(JenisSurat::class);
    }

    /** Pemohon bisa non-warga → relasi tanpa WargaScope. */
    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class)->withoutGlobalScope(WargaScope::class);
    }

    /** Dokumen warga yang dilampirkan pemohon (mis. diminta petugas). */
    public function lampiran(): BelongsToMany
    {
        return $this->belongsToMany(DokumenWarga::class, 'permohonan_lampiran')->withTimestamps()->orderByPivot('created_at');
    }

    /** Warga masih boleh menambah lampiran selama permohonan belum diproses jadi surat. */
    public function bisaDilampiri(): bool
    {
        return in_array($this->status, [self::DIPERIKSA, self::BELUM_LENGKAP], true);
    }

    public function surat(): BelongsTo
    {
        return $this->belongsTo(Surat::class);
    }

    public function bisaKe(string $status): bool
    {
        return in_array($status, self::TRANSISI[$this->status] ?? [], true);
    }

    /** Masih bisa diubah datanya (belum ada surat terbit). */
    public function bisaDiubah(): bool
    {
        return in_array($this->status, [self::BELUM_LENGKAP, self::DIPERIKSA], true);
    }

    /** Warga boleh membatalkan pengajuannya sendiri selama suratnya belum diproses petugas. */
    public function bisaDibatalkanWarga(): bool
    {
        return $this->sumber === self::ONLINE && $this->bisaDiubah();
    }

    /** Status yang dilihat warga: pengajuan online yang belum disentuh petugas = "Diajukan". */
    public function getStatusWargaAttribute(): string
    {
        return match (true) {
            $this->sumber === self::ONLINE && $this->status === self::DIPERIKSA => 'Diajukan',
            $this->bisaDiunduh() => $this->status === self::SIAP_DIAMBIL ? 'Siap Diunduh' : 'Selesai',
            default => $this->status,
        };
    }

    /**
     * Warga hanya boleh mengunduh PDF yang sudah ditandatangani dan diunggah petugas, bukan hasil
     * cetak mentah. Pemohon surat harus sama dengan pemohon permohonan (petugas bisa menggantinya
     * di form cetak).
     */
    public function bisaDiunduh(): bool
    {
        return in_array($this->status, [self::SIAP_DIAMBIL, self::SUDAH_DIAMBIL], true)
            && $this->penduduk_id !== null
            && $this->surat?->bisaJadiPdf()
            && $this->surat->penduduk_id === $this->penduduk_id;
    }

    /** Permohonan yang tampil di dashboard akun ini: kiriman akunnya + surat atas namanya sendiri. */
    public function scopeMilikWarga(Builder $q, WargaAkun $akun): Builder
    {
        return $q->where(fn ($q) => $q->where('warga_akun_id', $akun->id)->orWhere('penduduk_id', $akun->penduduk_id));
    }

    /** No. antrean berikutnya: A-001, A-002, … (urut global). */
    public static function antreanBerikutnya(): string
    {
        $maks = static::where('no_antrean', 'like', 'A-%')->pluck('no_antrean')
            ->map(fn ($n) => (int) substr($n, 2))->max() ?? 0;

        return sprintf('A-%03d', $maks + 1);
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when($in['q'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('nama_pemohon', 'like', "%{$v}%")
                ->orWhere('nik_pemohon', 'like', "%{$v}%")
                ->orWhere('nama_surat', 'like', "%{$v}%")
                ->orWhere('no_antrean', 'like', "%{$v}%")))
            ->when($in['status'] ?? null, fn ($q, $v) => $q->where('status', $v));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        $dir = strtolower($dir ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return isset(self::SORTABLE[$sort])
            ? $q->orderBy(self::SORTABLE[$sort], $dir)->orderBy('id', $dir)
            : $q->latest('tanggal_kirim')->latest('id');
    }

    /** Jumlah per status (chip stats). */
    public static function stats(): array
    {
        $hitung = static::query()->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');

        return collect(self::STATUS)->mapWithKeys(fn ($s) => [$s => (int) ($hitung[$s] ?? 0)])->all();
    }
}
