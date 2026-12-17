<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Master jabatan perangkat desa + konfigurasi bagan organisasi.
 * Hierarki: jabatan_atasan_id (self-ref). Puncak = atasan null.
 */
class Jabatan extends Model
{
    protected $table = 'jabatan';

    protected $fillable = [
        'urutan', 'nama', 'kode', 'jabatan_atasan_id', 'tupoksi',
        'bagan_tingkat', 'bagan_offset', 'bagan_layout', 'bagan_warna', 'status',
    ];

    protected $casts = ['urutan' => 'integer', 'bagan_tingkat' => 'integer'];

    public const STATUS = ['Aktif', 'Nonaktif'];

    public const LAYOUT = ['Tidak Ada Layout', 'Hanging Kiri', 'Hanging Kanan', 'Hanging Kedua Sisi'];

    public const WARNA_DEFAULT = '#FFFFFF';

    /** Kolom yang boleh diurutkan lewat ?sort= (whitelist). */
    public const SORTABLE = ['urutan', 'nama', 'kode', 'bagan_tingkat', 'status'];

    public function atasan(): BelongsTo
    {
        return $this->belongsTo(self::class, 'jabatan_atasan_id');
    }

    public function bawahan(): HasMany
    {
        return $this->hasMany(self::class, 'jabatan_atasan_id');
    }

    public function isAktif(): bool
    {
        return $this->status === 'Aktif';
    }

    /**
     * Id seluruh turunan (bawahan, bawahan dari bawahan, …). Dipakai menolak
     * atasan yang membentuk siklus (A atasan B, B atasan A).
     */
    public function idTurunan(): array
    {
        $anak = static::query()->pluck('jabatan_atasan_id', 'id');
        $hasil = [];
        $antrian = [$this->id];
        while ($antrian) {
            $induk = array_shift($antrian);
            foreach ($anak as $id => $atasan) {
                if ($atasan !== null && (int) $atasan === (int) $induk && ! in_array((int) $id, $hasil, true)) {
                    $hasil[] = (int) $id;
                    $antrian[] = (int) $id;
                }
            }
        }

        return $hasil;
    }

    /* ---------------------------------------------------------------- scope */

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when(trim((string) ($in['q'] ?? '')), fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('nama', 'like', "%{$v}%")
                ->orWhere('kode', 'like', "%{$v}%")))
            ->when(in_array($in['status'] ?? null, self::STATUS, true), fn ($q) => $q->where('status', $in['status']));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        $dir = strtolower($dir ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return in_array($sort, self::SORTABLE, true)
            ? $q->orderBy($sort, $dir)->orderBy('id')
            : $q->orderBy('urutan')->orderBy('id');
    }

    /* ---------------------------------------------------------- pegawai */

    /**
     * Jumlah perangkat desa (aktif) per jabatan: [jabatan_id => n].
     * Tabel pemerintah_desa dibangun di modul berikutnya — sebelum ada, semua 0.
     */
    public static function jumlahPegawai(): array
    {
        if (! Schema::hasTable('pemerintah_desa')) {
            return [];
        }

        return DB::table('pemerintah_desa')
            ->whereNotNull('jabatan_id')
            ->when(Schema::hasColumn('pemerintah_desa', 'status'), fn ($q) => $q->where('status', 'Aktif'))
            ->selectRaw('jabatan_id, count(*) as n')->groupBy('jabatan_id')
            ->pluck('n', 'jabatan_id')->map(fn ($n) => (int) $n)->all();
    }

    /** Angka stat-chip: total, aktif, terisi (jabatan aktif berpegawai), lowong. */
    public static function stats(): array
    {
        $pegawai = static::jumlahPegawai();
        $aktif = static::where('status', 'Aktif')->pluck('id');
        $terisi = $aktif->filter(fn ($id) => ($pegawai[$id] ?? 0) > 0)->count();

        return [
            'total' => static::count(),
            'aktif' => $aktif->count(),
            'terisi' => $terisi,
            'lowong' => $aktif->count() - $terisi,
        ];
    }

    /* ---------------------------------------------------------- urutan */

    public static function urutanBaru(): int
    {
        return (int) static::max('urutan') + 1;
    }

    /** Geser satu langkah (naik|turun); urutan dinomori ulang 1..n. */
    public function pindahUrutan(string $arah): bool
    {
        $semua = static::query()->urut(null, null)->pluck('id')->values()->all();
        $posisi = array_search($this->id, $semua, true);
        $tujuan = $arah === 'naik' ? $posisi - 1 : $posisi + 1;

        if ($posisi === false || ! isset($semua[$tujuan])) {
            return false;
        }

        [$semua[$posisi], $semua[$tujuan]] = [$semua[$tujuan], $semua[$posisi]];

        DB::transaction(function () use ($semua) {
            foreach ($semua as $i => $id) {
                static::whereKey($id)->update(['urutan' => $i + 1]);
            }
        });

        return true;
    }

    /* ---------------------------------------------------------- bagan */

    /**
     * Data bagan organisasi (Highcharts "organization") dari jabatan AKTIF:
     * {nodes, links, idNama}. $kecuali = jabatan yang sedang diubah (ditampilkan
     * sebagai node pratinjau oleh jabatan-org.js, bukan node lama).
     */
    public static function dataBagan(?int $kecuali = null): array
    {
        $jabatan = static::where('status', 'Aktif')
            ->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali))
            ->urut(null, null)->get();
        // Jabatan yg diubah tetap jadi ujung link bawahannya — node-nya digambar JS sbg pratinjau
        $ada = $jabatan->pluck('id')->push($kecuali)->filter()->flip();
        $punyaBawahan = $jabatan->pluck('jabatan_atasan_id')->filter()->flip();

        $nodes = $jabatan->map(fn (self $j) => array_filter([
            'id' => 'j'.$j->id,
            'name' => $j->nama,
            'title' => $j->kode,
            'color' => $j->warnaBagan(),
            'layout' => isset($punyaBawahan[$j->id]) || $j->bagan_layout !== 'Tidak Ada Layout' ? 'hanging' : null,
        ]))->values()->all();

        $links = $jabatan
            ->filter(fn (self $j) => $j->jabatan_atasan_id && isset($ada[$j->jabatan_atasan_id]))
            ->map(fn (self $j) => ['j'.$j->jabatan_atasan_id, 'j'.$j->id])->values()->all();

        $idNama = static::query()->pluck('id')->mapWithKeys(fn ($id) => [$id => 'j'.$id])->all();

        return ['nodes' => $nodes, 'links' => $links, 'idNode' => $idNama, 'self' => $kecuali ? 'j'.$kecuali : null];
    }

    /**
     * Warna kotak bagan. Putih (default) tak terbaca dgn teks putih → pakai warna
     * tema menurut tingkat (sama dgn prototipe FE): tingkat ≤2 hijau tua, sisanya hijau muda.
     */
    public function warnaBagan(): string
    {
        $w = strtoupper((string) $this->bagan_warna);
        if ($w && $w !== self::WARNA_DEFAULT) {
            return $w;
        }

        return ($this->bagan_tingkat ?? 2) <= 2 ? '#198754' : '#37b877';
    }
}
