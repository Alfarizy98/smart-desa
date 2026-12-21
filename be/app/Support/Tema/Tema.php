<?php

namespace App\Support\Tema;

/**
 * Satu paket tema (dibaca dari theme.json). Struktur folder:
 *   theme.json   manifest (wajib)
 *   tema.css     gaya tambahan (opsional) — ditimpa SETELAH web.css
 *   aset/…       gambar/font yang dipakai tema.css (opsional)
 *
 * Contoh theme.json:
 * {
 *   "nama": "Senja Nusantara", "slug": "senja", "versi": "1.0.0", "penulis": "Smart Desa",
 *   "deskripsi": "…", "premium": true, "harga": "Rp 750.000", "tautan_beli": "https://…",
 *   "fitur": ["Navbar terang", "Judul serif"],
 *   "warna": {"utama": "#c2410c", "utama_2": "#f59e0b", "gelap": "#3b1408", "aksen": "#eab308", "latar": "#fffaf3"},
 *   "font": {"isi": "Plus Jakarta Sans", "judul": "Playfair Display"},
 *   "radius": 20,
 *   "pratinjau": {"navbar": "terang", "bingkai": true}   ← petunjuk miniatur di admin (opsional)
 * }
 */
final class Tema
{
    /** Font Google yang boleh dipakai (allowlist → aman disisipkan ke CSS & URL). */
    public const FONT = [
        'Inter', 'Plus Jakarta Sans', 'Poppins', 'Nunito', 'Outfit', 'DM Sans',
        'Lora', 'Merriweather', 'Playfair Display', 'Cormorant Garamond', 'DM Serif Display',
    ];

    /** Ketebalan yang tersedia di Google Fonts (permintaan ketebalan yang tidak ada → seluruh CSS font gagal). */
    public const BERAT_FONT = [
        'Inter' => '400;500;600;700;800', 'Plus Jakarta Sans' => '400;500;600;700;800', 'Poppins' => '400;500;600;700;800',
        'Nunito' => '400;500;600;700;800', 'Outfit' => '400;500;600;700;800', 'DM Sans' => '400;500;600;700;800',
        'Lora' => '400;500;600;700', 'Merriweather' => '400;700;900', 'Playfair Display' => '400;500;600;700;800',
        'Cormorant Garamond' => '400;500;600;700', 'DM Serif Display' => '400',
    ];

    public const WARNA = ['utama', 'utama_2', 'gelap', 'aksen', 'latar'];

    public const STANDAR = [
        'warna' => ['utama' => '#198754', 'utama_2' => '#34b877', 'gelap' => '#0f3b2b', 'aksen' => '#f5a524', 'latar' => '#f5f7f8'],
        'font' => ['isi' => 'Inter', 'judul' => 'Inter'],
        'radius' => 16,
    ];

    /**
     * @param  array<string,string>  $warna
     * @param  array{isi:string,judul:string}  $font
     * @param  list<string>  $fitur
     */
    public function __construct(
        public readonly string $slug,
        public readonly string $nama,
        public readonly string $versi,
        public readonly string $penulis,
        public readonly string $deskripsi,
        public readonly bool $premium,
        public readonly ?string $harga,
        public readonly ?string $tautanBeli,
        public readonly array $fitur,
        public readonly array $warna,
        public readonly array $font,
        public readonly int $radius,
        public readonly string $folder,
        public readonly string $sumber, // bawaan | unggahan
        /** @var array{navbar?:string, bingkai?:bool} petunjuk miniatur admin */
        public readonly array $pratinjau = [],
    ) {}

    /** Baca & validasi manifest; null bila tidak valid. */
    public static function dariFolder(string $folder, string $sumber): ?self
    {
        $berkas = $folder.DIRECTORY_SEPARATOR.'theme.json';
        if (! is_file($berkas)) {
            return null;
        }
        $m = json_decode((string) file_get_contents($berkas), true);
        if (! is_array($m)) {
            return null;
        }

        return self::dariManifest($m, $folder, $sumber);
    }

    /** @param array<string,mixed> $m */
    public static function dariManifest(array $m, string $folder, string $sumber): ?self
    {
        $slug = (string) ($m['slug'] ?? '');
        if (! self::slugSah($slug) || trim((string) ($m['nama'] ?? '')) === '') {
            return null;
        }

        $warna = self::STANDAR['warna'];
        foreach (self::WARNA as $k) {
            if (self::hexSah($m['warna'][$k] ?? null)) {
                $warna[$k] = strtolower($m['warna'][$k]);
            }
        }
        $font = self::STANDAR['font'];
        foreach (['isi', 'judul'] as $k) {
            if (in_array($m['font'][$k] ?? null, self::FONT, true)) {
                $font[$k] = $m['font'][$k];
            }
        }
        $tautan = (string) ($m['tautan_beli'] ?? '');

        return new self(
            slug: $slug,
            nama: mb_substr(trim((string) $m['nama']), 0, 60),
            versi: preg_match('/^\d+(\.\d+){0,2}$/', (string) ($m['versi'] ?? '')) ? (string) $m['versi'] : '1.0.0',
            penulis: mb_substr(trim((string) ($m['penulis'] ?? 'Tidak diketahui')), 0, 60),
            deskripsi: mb_substr(trim((string) ($m['deskripsi'] ?? '')), 0, 300),
            premium: (bool) ($m['premium'] ?? false),
            harga: isset($m['harga']) ? mb_substr((string) $m['harga'], 0, 40) : null,
            tautanBeli: preg_match('#^https?://#i', $tautan) ? $tautan : null,
            fitur: array_values(array_slice(array_map(fn ($f) => mb_substr((string) $f, 0, 50), array_filter((array) ($m['fitur'] ?? []), 'is_string')), 0, 8)),
            warna: $warna,
            font: $font,
            radius: self::radiusSah($m['radius'] ?? null) ? (int) $m['radius'] : self::STANDAR['radius'],
            folder: $folder,
            sumber: $sumber,
            pratinjau: array_filter([
                'navbar' => in_array($m['pratinjau']['navbar'] ?? null, ['gelap', 'terang'], true) ? $m['pratinjau']['navbar'] : null,
                'bingkai' => (bool) ($m['pratinjau']['bingkai'] ?? false),
            ]),
        );
    }

    /** Kelas CSS miniatur admin dari petunjuk "pratinjau" di theme.json. */
    public function kelasMiniatur(): string
    {
        return implode(' ', array_filter([
            ($this->pratinjau['navbar'] ?? null) === 'terang' ? 'tm-mock--nav-terang' : null,
            ! empty($this->pratinjau['bingkai']) ? 'tm-mock--bingkai' : null,
        ]));
    }

    public function berkasCss(): ?string
    {
        $f = $this->folder.DIRECTORY_SEPARATOR.'tema.css';

        return is_file($f) ? $f : null;
    }

    /**
     * Gabungkan bawaan tema dengan penyesuaian pengguna (yang sudah divalidasi).
     *
     * @param  array<string,mixed>|null  $opsi
     * @return array{warna:array<string,string>, font:array{isi:string,judul:string}, radius:int}
     */
    public function nilai(?array $opsi): array
    {
        $n = ['warna' => $this->warna, 'font' => $this->font, 'radius' => $this->radius];
        foreach (self::WARNA as $k) {
            if (self::hexSah($opsi['warna'][$k] ?? null)) {
                $n['warna'][$k] = strtolower($opsi['warna'][$k]);
            }
        }
        foreach (['isi', 'judul'] as $k) {
            if (in_array($opsi['font'][$k] ?? null, self::FONT, true)) {
                $n['font'][$k] = $opsi['font'][$k];
            }
        }
        if (self::radiusSah($opsi['radius'] ?? null)) {
            $n['radius'] = (int) $opsi['radius'];
        }

        return $n;
    }

    public static function slugSah(?string $s): bool
    {
        return (bool) preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', (string) $s) && strlen((string) $s) <= 40;
    }

    public static function hexSah(mixed $v): bool
    {
        return is_string($v) && (bool) preg_match('/^#[0-9a-fA-F]{6}$/', $v);
    }

    public static function radiusSah(mixed $v): bool
    {
        return is_numeric($v) && (int) $v >= 0 && (int) $v <= 32;
    }
}
