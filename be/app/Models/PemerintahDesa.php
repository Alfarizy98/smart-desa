<?php

namespace App\Models;

use App\Models\Scopes\WargaScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Perangkat (aparatur) pemerintah desa.
 * Jabatan → master `jabatan` (atasan & bagan organisasi diatur di sana).
 * Identitas diri = snapshot dari penduduk (dicari via NIK) saat disimpan.
 * Aktif/Nonaktif mengikuti SK pemberhentian; perangkat aktif tidak boleh dihapus.
 */
class PemerintahDesa extends Model
{
    protected $table = 'pemerintah_desa';

    protected $fillable = [
        'urutan', 'jabatan_id', 'penduduk_id',
        'nik', 'nama', 'gelar_depan', 'gelar_belakang', 'nama_dengan_gelar', 'tag_id_card',
        'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'pendidikan', 'agama', 'foto',
        'nipd', 'nip', 'pangkat_golongan', 'no_sk_pengangkatan', 'tanggal_sk_pengangkatan',
        'no_sk_pemberhentian', 'tanggal_sk_pemberhentian', 'masa_jabatan', 'status_pegawai',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'tanggal_lahir' => 'date:Y-m-d',
        'tanggal_sk_pengangkatan' => 'date:Y-m-d',
        'tanggal_sk_pemberhentian' => 'date:Y-m-d',
    ];

    public const STATUS = ['Aktif', 'Nonaktif'];

    public const JK = ['L' => 'Laki-laki', 'P' => 'Perempuan'];

    public const SORTABLE = ['urutan', 'nama', 'nik', 'pendidikan', 'status_pegawai'];

    /** Kode jabatan penanda tangan surat (master jabatan). */
    public const KODE_KADES = 'KADES';

    public const KODE_SEKDES = 'SEKDES';

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class);
    }

    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class)->withoutGlobalScope(WargaScope::class);
    }

    public function isAktif(): bool
    {
        return $this->status_pegawai === 'Aktif';
    }

    /** "H. Sudirman, S.Sos" — dari kolom, atau disusun dari gelar bila kosong. */
    public function getNamaLengkapAttribute(): string
    {
        return $this->nama_dengan_gelar ?: static::susunNamaGelar($this->nama, $this->gelar_depan, $this->gelar_belakang);
    }

    public static function susunNamaGelar(?string $nama, ?string $depan, ?string $belakang): string
    {
        return trim(trim(($depan ? "{$depan} " : '').$nama).($belakang ? ", {$belakang}" : ''));
    }

    /** Inisial avatar = huruf awal kata pertama & terakhir sebelum koma (sama dgn FE: "H. Sudirman, S.Sos" → HS). */
    public function getInisialAttribute(): string
    {
        $kata = collect(preg_split('/\s+/', trim(explode(',', $this->nama_lengkap)[0])))->filter()->values();
        if ($kata->isEmpty()) {
            $kata = collect([$this->nama ?: '?']);
        }

        return mb_strtoupper(mb_substr($kata->first(), 0, 1).($kata->count() > 1 ? mb_substr($kata->last(), 0, 1) : ''));
    }

    /** URL foto unggahan, atau avatar SVG inisial (sama dengan FE). */
    public function getFotoUrlAttribute(): string
    {
        if ($this->foto && Storage::disk('public')->exists($this->foto)) {
            return Storage::disk('public')->url($this->foto);
        }

        return "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='80' height='80'><defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='%23198754'/><stop offset='1' stop-color='%2334b877'/></linearGradient></defs><rect width='80' height='80' rx='18' fill='url(%23g)'/><text x='50%' y='54%' font-family='Arial' font-size='30' fill='white' text-anchor='middle' dominant-baseline='middle'>"
            .e($this->inisial).'</text></svg>';
    }

    /** Filter = name pada form GET pemerintah-desa.html (+ q). */
    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when($in['jabatan'] ?? null, fn ($q, $v) => $q->whereHas('jabatan', fn ($j) => $j->where('nama', $v)))
            ->when(in_array($in['status'] ?? null, self::STATUS, true), fn ($q) => $q->where('status_pegawai', $in['status']))
            ->when(isset(self::JK[$in['jenis_kelamin'] ?? '']), fn ($q) => $q->where('jenis_kelamin', $in['jenis_kelamin']))
            ->when($in['pendidikan'] ?? null, fn ($q, $v) => $q->where('pendidikan', $v))
            ->when(trim((string) ($in['q'] ?? '')), fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('nama', 'like', "%{$v}%")
                ->orWhere('nama_dengan_gelar', 'like', "%{$v}%")
                ->orWhere('nik', 'like', "%{$v}%")
                ->orWhere('nip', 'like', "%{$v}%")
                ->orWhereHas('jabatan', fn ($j) => $j->where('nama', 'like', "%{$v}%"))));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        $dir = strtolower($dir ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return in_array($sort, self::SORTABLE, true)
            ? $q->orderBy($sort, $dir)->orderBy('id')
            : $q->orderBy('urutan')->orderBy('id');
    }

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('status_pegawai', 'Aktif');
    }

    /** @return array{total:int, aktif:int, l:int, p:int} */
    public static function stats(): array
    {
        $r = static::query()->selectRaw(
            "count(*) as total,
             sum(case when status_pegawai = 'Aktif' then 1 else 0 end) as aktif,
             sum(case when jenis_kelamin = 'L' then 1 else 0 end) as l,
             sum(case when jenis_kelamin = 'P' then 1 else 0 end) as p"
        )->first();

        return array_map('intval', ['total' => $r->total, 'aktif' => $r->aktif, 'l' => $r->l, 'p' => $r->p]);
    }

    /**
     * Perangkat aktif pemegang jabatan berkode $kode (KADES/SEKDES) — sumber
     * penanda tangan surat. Null bila jabatan kosong/tidak ada.
     */
    public static function pemegang(string $kode): ?self
    {
        return static::with('jabatan')->aktif()
            ->whereHas('jabatan', fn ($j) => $j->where('kode', $kode))
            ->urut(null, null)->first();
    }

    public static function urutanBaru(): int
    {
        return (int) static::max('urutan') + 1;
    }

    /** Tukar posisi dengan tetangga lalu nomori ulang 1..n (sama dgn Jabatan). */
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
}
