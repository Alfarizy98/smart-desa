<?php

namespace App\Models;

use App\Models\Scopes\WargaScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Arsip surat terbit. Pemohon = penduduk (warga MAUPUN non-warga) + snapshot
 * nama/NIK. isi_html = hasil SuratMerge + suntingan akhir operator di editor.
 * file_pdf = PDF bertanda tangan yang diunggah ulang (menggantikan PDF generate).
 */
class Surat extends Model
{
    /** PDF surat memuat data pribadi: disk privat, hanya disajikan lewat controller berizin. */
    public const DISK = 'local';

    public static function pindahkanPdfKeDiskPrivat(): void
    {
        $publik = Storage::disk('public');
        foreach ($publik->files('surat-pdf') as $berkas) {
            if (! Storage::disk(self::DISK)->writeStream($berkas, $publik->readStream($berkas))) {
                throw new RuntimeException("Gagal memindahkan {$berkas} ke disk privat.");
            }
            $publik->delete($berkas);
        }
    }

    protected $table = 'surat';

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal' => 'date',
        'isian_manual' => 'array',
    ];

    public const STATUS = ['Menunggu', 'Diproses', 'Selesai', 'Ditolak'];

    public const BADGE_STATUS = [
        'Selesai' => 'is-active',
        'Diproses' => 'is-pending',
        'Menunggu' => 'is-pending',
        'Ditolak' => 'is-inactive',
    ];

    public const BULAN = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    /** Kunci ?sort= (nama dari FE) → kolom. */
    public const SORTABLE = [
        'no_urut' => 'nomor_urut',
        'nama_penduduk' => 'nama_pemohon',
        'tanggal' => 'tanggal',
        'no_surat' => 'no_surat',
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

    /** Catatan tanda tangan elektronik surat ini (yang sah: ->sah()). */
    public function tteDokumen(): HasMany
    {
        return $this->hasMany(TteDokumen::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Kode klasifikasi: dari jenis bila masih ada, selain itu segmen pertama nomor. */
    public function getKodeSuratAttribute(): ?string
    {
        return $this->jenisSurat?->kode_klasifikasi
            ?? ($this->no_surat ? strtok($this->no_surat, '/') : null);
    }

    public function isNonWarga(): bool
    {
        return (bool) $this->penduduk?->isNonWarga();
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when($in['q'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('nama_pemohon', 'like', "%{$v}%")
                ->orWhere('nik_pemohon', 'like', "%{$v}%")
                ->orWhere('no_surat', 'like', "%{$v}%")
                ->orWhere('nama_surat', 'like', "%{$v}%")))
            ->when((int) ($in['tahun'] ?? 0), fn ($q, $v) => $q->whereYear('tanggal', $v))
            ->when((int) ($in['bulan'] ?? 0), fn ($q, $v) => $q->whereMonth('tanggal', $v))
            ->when($in['jenis_surat'] ?? null, fn ($q, $v) => $q->where('nama_surat', $v))
            ->when($in['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            // Dusun pemohon (dari wilayah penduduk). "LUAR DESA" ⇔ pemohon non-warga.
            ->when($in['dusun'] ?? null, fn ($q, $v) => $q->whereHas('penduduk', fn ($q) => $q
                ->whereHas('wilayahRt.parent.parent', fn ($q) => $q->where('nama', $v))
                ->when(strtoupper($v) === Penduduk::LUAR_DESA,
                    fn ($q) => $q->orWhere('status_warga', Penduduk::NON_WARGA))));
    }

    /**
     * Arsip milik akun warga: surat Selesai yang bisa dijadikan PDF (isi tersimpan / PDF diunggah), atas nama
     * pemilik akun (termasuk yang dibuat langsung di kantor), atau yang diajukan akun ini untuk
     * anggota KK lewat Layanan Mandiri (pemohon surat = pemohon permohonan).
     */
    public function scopeArsipWarga(Builder $q, WargaAkun $akun): Builder
    {
        return $q->where('status', 'Selesai')->where(fn ($q) => $q->whereNotNull('file_pdf')->orWhereNotNull('isi_html'))
            ->whereNotNull('penduduk_id')
            ->where(fn ($q) => $q->where('penduduk_id', $akun->penduduk_id)
                ->orWhereIn('id', PermohonanSurat::query()->select('surat_id')
                    ->where('warga_akun_id', $akun->id)->whereNotNull('surat_id')
                    ->whereColumn('permohonan_surat.penduduk_id', 'surat.penduduk_id')));
    }

    /**
     * Kolom ringan untuk daftar (tanpa isi_html yang besar). ada_isi menandai isi surat tersimpan,
     * sehingga bisaJadiPdf() tetap tepat tanpa memuat isinya.
     */
    public static function kolomRingan($q): void
    {
        $q->select('id', 'no_surat', 'tanggal', 'file_pdf', 'penduduk_id')->selectRaw('isi_html is not null as ada_isi');
    }

    /** PDF bisa dikirim: PDF unggahan ada, atau dibuat dari isi surat yang tersimpan. */
    public function bisaJadiPdf(): bool
    {
        return (bool) $this->file_pdf
            || (array_key_exists('ada_isi', $this->attributes) ? (bool) $this->ada_isi : filled($this->isi_html));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        $dir = strtolower($dir ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return isset(self::SORTABLE[$sort])
            ? $q->orderBy(self::SORTABLE[$sort], $dir)->orderBy('id', $dir)
            : $q->latest('tanggal')->latest('id');
    }

    /** Chip ringkasan (seluruh arsip). */
    public static function stats(): array
    {
        $nonWarga = fn ($q) => $q->where('status_warga', Penduduk::NON_WARGA);

        return [
            'total' => static::count(),
            'bulan_ini' => static::whereYear('tanggal', now()->year)->whereMonth('tanggal', now()->month)->count(),
            'warga' => static::whereHas('penduduk', fn ($q) => $q->where('status_warga', Penduduk::WARGA))->count(),
            'non_warga' => static::whereHas('penduduk', $nonWarga)->count(),
        ];
    }

    /** Jumlah surat per jenis untuk modal Statistik (mengikuti filter aktif). */
    public static function perJenis(array $filter): Collection
    {
        return static::query()->filter($filter)
            ->selectRaw('nama_surat, COUNT(*) as jumlah')
            ->groupBy('nama_surat')
            ->orderByDesc('jumlah')->orderBy('nama_surat')
            ->pluck('jumlah', 'nama_surat');
    }

    /** Tahun yang punya arsip + tahun berjalan (opsi filter). */
    public static function daftarTahun(): array
    {
        // Pakai kolom tahun (bukan YEAR()) agar portabel MySQL ↔ SQLite (test)
        return static::query()->whereNotNull('tahun')->distinct()->pluck('tahun')
            ->push((int) now()->year)
            ->map(fn ($t) => (int) $t)->unique()->sortDesc()->values()->all();
    }
}
