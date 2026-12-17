<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wilayah extends Model
{
    protected $table = 'wilayah';

    protected $fillable = ['level', 'nama', 'parent_id', 'ketua_id', 'urutan', 'locked'];

    protected $casts = ['locked' => 'boolean'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function ketua(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'ketua_id');
    }

    /** Cari simpul RT dari nama dusun + rw + rt (untuk resolve alamat penduduk). */
    public static function cariRt(?string $dusun, ?string $rw, ?string $rt): ?self
    {
        if (! $dusun || ! $rw || ! $rt) {
            return null;
        }

        return static::where('level', 'rt')
            ->where('nama', $rt)
            ->whereHas('parent', fn ($q) => $q->where('nama', $rw)
                ->whereHas('parent', fn ($q) => $q->where('nama', $dusun)))
            ->first();
    }

    /**
     * Resolve simpul RT — dibuat bila belum ada (RW/RT adalah input teks bebas).
     * Nomor RW/RT dinormalisasi ke 3 digit ("1" → "001") agar tidak duplikat.
     */
    public static function resolveAtauBuatRt(?string $dusun, ?string $rw, ?string $rt): ?self
    {
        $rw = self::normalisasiNomor($rw);
        $rt = self::normalisasiNomor($rt);

        if (! $dusun || ! $rw || ! $rt) {
            return null;
        }

        if ($ada = static::cariRt($dusun, $rw, $rt)) {
            return $ada;
        }

        // Simpul baru ditaruh di AKHIR urutan saudaranya (bukan urutan 0 yg menyalip semua)
        $dusunNode = static::firstOrCreate(['level' => 'dusun', 'nama' => $dusun, 'parent_id' => null],
            ['urutan' => static::urutanBaru(null)]);
        $rwNode = static::firstOrCreate(['level' => 'rw', 'nama' => $rw, 'parent_id' => $dusunNode->id],
            ['urutan' => static::urutanBaru($dusunNode->id)]);

        return static::firstOrCreate(['level' => 'rt', 'nama' => $rt, 'parent_id' => $rwNode->id],
            ['urutan' => static::urutanBaru($rwNode->id)]);
    }

    public static function normalisasiNomor(?string $n): ?string
    {
        $n = trim((string) $n);

        return ctype_digit($n) ? str_pad($n, 3, '0', STR_PAD_LEFT) : ($n ?: null);
    }

    /* ------------------------------------------------ modul Wilayah Administratif */

    /** Level anak dari tiap level (rt = daun, anaknya penduduk). */
    public const ANAK = ['dusun' => 'rw', 'rw' => 'rt'];

    public const LABEL = ['dusun' => 'Dusun', 'rw' => 'RW', 'rt' => 'RT'];

    public function levelAnak(): ?string
    {
        return self::ANAK[$this->level] ?? null;
    }

    /** Nama tampil: "Dusun Melati" / "RW 001" / "RT 001". */
    public function getLabelAttribute(): string
    {
        return $this->level === 'dusun' ? $this->nama : self::LABEL[$this->level].' '.$this->nama;
    }

    /** Simpul dusun dari node mana pun (dusun→dirinya, rw→parent, rt→parent->parent). */
    public function dusunNode(): ?self
    {
        return match ($this->level) {
            'dusun' => $this,
            'rw' => $this->parent,
            'rt' => $this->parent?->parent,
        };
    }

    /**
     * Filter query string halaman wilayah (dusun / rw / rt) → ditaruh di link
     * angka agregat menuju Penduduk & KK (kunci = filter list modul tujuan).
     */
    public function filterAlamat(): array
    {
        return array_filter(match ($this->level) {
            'dusun' => ['dusun' => $this->nama],
            'rw' => ['dusun' => $this->parent?->nama, 'rw' => $this->nama],
            'rt' => ['dusun' => $this->parent?->parent?->nama, 'rw' => $this->parent?->nama, 'rt' => $this->nama],
        });
    }

    /** Anak langsung dari $induk (null = daftar dusun), urut sesuai kolom urutan. */
    public static function anakDari(?self $induk): Builder
    {
        return static::query()
            ->when($induk, fn ($q) => $q->where('parent_id', $induk->id),
                fn ($q) => $q->where('level', 'dusun')->whereNull('parent_id'))
            ->orderBy('urutan')->orderBy('id');
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q->when(trim((string) ($in['q'] ?? '')), fn ($q, $v) => $q->where(fn ($q) => $q
            ->where('nama', 'like', "%{$v}%")
            ->orWhereHas('ketua', fn ($k) => $k->where('nama', 'like', "%{$v}%")->orWhere('nik', 'like', "%{$v}%"))));
    }

    /**
     * Rekap agregat SEMUA simpul sekaligus: [id => [rw, rt, kk, jiwa, l, p]].
     * Tidak disimpan sebagai kolom (laporan turunan): jiwa = penduduk WARGA
     * berstatus dasar hidup pada RT di bawah simpul; kk = keluarga pada RT tsb.
     * Dihitung sekali (3 query) lalu digulung ke leluhur di PHP — tanpa N+1.
     */
    public static function rekap(): array
    {
        $simpul = static::query()->get(['id', 'level', 'parent_id']);
        $induk = $simpul->pluck('parent_id', 'id');
        $kosong = ['rw' => 0, 'rt' => 0, 'kk' => 0, 'jiwa' => 0, 'l' => 0, 'p' => 0];
        $rekap = $simpul->mapWithKeys(fn ($s) => [$s->id => $kosong])->all();

        // Tambah $n pada kolom $kolom milik $id dan seluruh leluhurnya
        $gulung = function (?int $id, string $kolom, int $n, bool $termasukDiri) use (&$rekap, $induk) {
            $cur = $termasukDiri ? $id : ($induk[$id] ?? null);
            while ($cur && isset($rekap[$cur])) {
                $rekap[$cur][$kolom] += $n;
                $cur = $induk[$cur] ?? null;
            }
        };

        foreach ($simpul as $s) {
            if (in_array($s->level, ['rw', 'rt'], true)) {
                $gulung($s->id, $s->level, 1, false);
            }
        }

        Penduduk::query()->where('status_dasar', 'hidup')->whereNotNull('wilayah_id')
            ->selectRaw('wilayah_id, jenis_kelamin, count(*) as n')
            ->groupBy('wilayah_id', 'jenis_kelamin')->get()
            ->each(function ($r) use ($gulung) {
                $gulung((int) $r->wilayah_id, 'jiwa', (int) $r->n, true);
                if (in_array($r->jenis_kelamin, ['L', 'P'], true)) {
                    $gulung((int) $r->wilayah_id, strtolower($r->jenis_kelamin), (int) $r->n, true);
                }
            });

        Keluarga::query()->whereNotNull('wilayah_id')
            ->selectRaw('wilayah_id, count(*) as n')->groupBy('wilayah_id')->get()
            ->each(fn ($r) => $gulung((int) $r->wilayah_id, 'kk', (int) $r->n, true));

        return $rekap;
    }

    /** Id RT di bawah simpul ini (termasuk dirinya bila RT). */
    public function idRtTurunan(): array
    {
        return match ($this->level) {
            'rt' => [$this->id],
            'rw' => $this->children()->pluck('id')->all(),
            'dusun' => static::where('level', 'rt')
                ->whereIn('parent_id', $this->children()->pluck('id'))->pluck('id')->all(),
        };
    }

    /** Ada penduduk (status apa pun, warga/non-warga) atau KK yang beralamat di bawah simpul ini? */
    public function punyaPendudukAtauKk(): bool
    {
        $rt = $this->idRtTurunan();

        return $rt && (Penduduk::semua()->whereIn('wilayah_id', $rt)->exists()
            || Keluarga::whereIn('wilayah_id', $rt)->exists());
    }

    /**
     * Pindah urutan satu langkah di antara saudara (naik|turun). Simpul terkunci
     * (LUAR DESA) tidak ikut bergeser dan tidak bisa dilompati. Urutan saudara
     * dinomori ulang 0..n agar nilai kembar dari data lama tidak membuat tukar gagal.
     */
    public function pindahUrutan(string $arah): bool
    {
        if ($this->locked) {
            return false;
        }

        $saudara = static::anakDari($this->parent_id ? $this->parent : null)->get();
        $posisi = $saudara->search(fn ($s) => $s->id === $this->id);
        $tujuan = $arah === 'naik' ? $posisi - 1 : $posisi + 1;
        $lawan = $saudara->get($tujuan);

        if ($posisi === false || ! $lawan || $lawan->locked) {
            return false;
        }

        $urut = $saudara->pluck('id')->all();
        [$urut[$posisi], $urut[$tujuan]] = [$urut[$tujuan], $urut[$posisi]];

        DB::transaction(function () use ($urut) {
            foreach ($urut as $i => $id) {
                static::whereKey($id)->update(['urutan' => $i]);
            }
        });

        return true;
    }

    /** Urutan berikutnya untuk anak baru di bawah $parentId. */
    public static function urutanBaru(?int $parentId): int
    {
        $maks = static::query()
            ->when($parentId, fn ($q) => $q->where('parent_id', $parentId), fn ($q) => $q->whereNull('parent_id'))
            ->max('urutan');

        return $maks === null ? 0 : $maks + 1;
    }

    /** Daftar nama dusun (untuk dropdown filter/form), tanpa baris terkunci LUAR DESA di form. */
    public static function daftarDusun(bool $tanpaLuarDesa = false): array
    {
        return static::where('level', 'dusun')
            ->when($tanpaLuarDesa, fn ($q) => $q->where('locked', false))
            ->orderBy('urutan')
            ->pluck('nama')
            ->all();
    }
}
