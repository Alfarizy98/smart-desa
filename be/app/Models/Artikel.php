<?php

namespace App\Models;

use App\Support\HtmlBersih;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Artikel web publik. Tampil di web bila status Terbit, tanggal terbit sudah
 * lewat/hari ini, dan kategorinya Aktif (scopeTayang).
 */
class Artikel extends Model
{
    protected $table = 'artikel';

    protected $guarded = ['id'];

    protected $casts = [
        'utama' => 'boolean',
        'tanggal_terbit' => 'date',
        'dilihat' => 'integer',
        'tag' => 'array',
    ];

    /** Sampul sementara (data URI) untuk pratinjau sebelum disimpan. */
    public ?string $sampulPratinjau = null;

    public const STATUS = ['Draf', 'Terbit'];

    /** Kunci ?sort= → kolom. */
    public const SORTABLE = ['judul' => 'judul', 'tanggal_terbit' => 'tanggal_terbit', 'dilihat' => 'dilihat'];

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(ArtikelKategori::class, 'kategori_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isTerbit(): bool
    {
        return $this->status === 'Terbit';
    }

    /** Boleh dilihat publik sekarang. */
    public function isTayang(): bool
    {
        return $this->isTerbit()
            && $this->tanggal_terbit && $this->tanggal_terbit->lte(today())
            && $this->kategori?->isAktif();
    }

    public function scopeTayang(Builder $q): Builder
    {
        return $q->where('status', 'Terbit')
            ->whereNotNull('tanggal_terbit')
            ->whereDate('tanggal_terbit', '<=', today())
            ->whereHas('kategori', fn ($k) => $k->where('status', 'Aktif'));
    }

    /** Urutan publik: terbaru dulu. */
    public function scopeTerbaru(Builder $q): Builder
    {
        return $q->orderByDesc('tanggal_terbit')->orderByDesc('id');
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when($in['q'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('judul', 'like', "%{$v}%")
                ->orWhere('ringkasan', 'like', "%{$v}%")))
            ->when($in['kategori'] ?? null, fn ($q, $v) => $q->whereHas('kategori', fn ($k) => $k->where('nama', $v)->orWhere('slug', $v)))
            ->when(in_array($in['status'] ?? null, self::STATUS, true), fn ($q) => $q->where('status', $in['status']))
            ->when($in['penulis'] ?? null, fn ($q, $v) => $q->where('penulis', $v));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        $kolom = self::SORTABLE[$sort] ?? null;
        $dir = strtolower($dir ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return $kolom
            ? $q->orderBy($kolom, $dir)->orderByDesc('id')
            : $q->orderByDesc('tanggal_terbit')->orderByDesc('id'); // draf (tanpa tanggal) di akhir
    }

    /** @return array{total:int, terbit:int, draf:int, dilihat:int} */
    public static function stats(): array
    {
        return [
            'total' => static::count(),
            'terbit' => static::where('status', 'Terbit')->count(),
            'draf' => static::where('status', 'Draf')->count(),
            'dilihat' => (int) static::sum('dilihat'),
        ];
    }

    public static function slugUnik(string $dasar, ?int $kecuali = null): string
    {
        $slug = Str::limit(Str::slug($dasar), 200, '') ?: 'artikel';
        $calon = $slug;
        for ($i = 2; static::where('slug', $calon)->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali))->exists(); $i++) {
            $calon = "{$slug}-{$i}";
        }

        return $calon;
    }

    public function getUrlAttribute(): string
    {
        return route('web.artikel', $this->slug);
    }

    /** Ringkasan untuk kartu: isian ringkasan, atau 160 karakter awal isi. */
    public function getCuplikanAttribute(): string
    {
        return $this->ringkasan ?: Str::limit(HtmlBersih::teks($this->isi), 160);
    }

    /** Judul untuk <title> & berbagi: judul SEO bila diisi. */
    public function getJudulSeoAttribute(): string
    {
        return $this->meta_judul ?: (string) $this->judul;
    }

    /** Deskripsi meta: isian SEO → ringkasan → awal isi (maks. 160). */
    public function getDeskripsiSeoAttribute(): string
    {
        return Str::limit($this->meta_deskripsi ?: $this->cuplikan, 160);
    }

    /** Status tampilan untuk editor: Draf / Terjadwal / Tayang / Tersembunyi (kategori nonaktif). @return array{0:string,1:string} [label, kelas badge-soft] */
    public function statusTampil(): array
    {
        if (! $this->exists || ! $this->isTerbit()) {
            return ['Draf', 'is-inactive'];
        }
        if ($this->tanggal_terbit && $this->tanggal_terbit->isFuture()) {
            return ['Terjadwal', 'is-pending'];
        }

        return $this->kategori?->isAktif() ? ['Tayang', 'is-active'] : ['Tersembunyi', 'is-dead'];
    }

    /** Semua tag yang pernah dipakai (saran isian). @return list<string> */
    public static function semuaTag(): array
    {
        return static::whereNotNull('tag')->pluck('tag')->flatten()->filter()->unique(fn ($t) => mb_strtolower($t))->sort()->values()->all();
    }

    /** Menit baca (±200 kata/menit). */
    public function getMenitBacaAttribute(): int
    {
        return max(1, (int) ceil(str_word_count(HtmlBersih::teks($this->isi)) / 200));
    }

    /**
     * URL gambar sampul; tanpa gambar → SVG gradasi warna kategori + inisial judul,
     * agar kartu tetap rapi.
     */
    public function getSampulUrlAttribute(): string
    {
        if ($this->sampulPratinjau) {
            return $this->sampulPratinjau;
        }
        if ($this->gambar) {
            return asset('storage/'.$this->gambar);
        }

        $warna = preg_match('/^#[0-9a-f]{6}$/i', (string) $this->kategori?->warna) ? $this->kategori->warna : '#198754';
        $inisial = collect(preg_split('/\s+/', Str::ascii($this->judul ?? '')))
            ->filter(fn ($k) => preg_match('/^[a-z0-9]/i', $k))->take(2)
            ->map(fn ($k) => strtoupper($k[0]))->implode('') ?: 'SD';
        $w = rawurlencode($warna);
        $svg = "<svg xmlns='http://www.w3.org/2000/svg' width='800' height='500' viewBox='0 0 800 500'>"
            ."<defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='{$w}'/><stop offset='1' stop-color='{$w}' stop-opacity='.55'/></linearGradient></defs>"
            ."<rect width='800' height='500' fill='url(%23g)'/>"
            ."<circle cx='690' cy='90' r='150' fill='white' fill-opacity='.08'/><circle cx='120' cy='460' r='120' fill='white' fill-opacity='.08'/>"
            ."<text x='50%' y='54%' font-family='Arial' font-weight='700' font-size='150' fill='white' fill-opacity='.9' text-anchor='middle' dominant-baseline='middle'>{$inisial}</text></svg>";

        return 'data:image/svg+xml;utf8,'.str_replace(['"', '#'], ["'", '%23'], $svg);
    }
}
