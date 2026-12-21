<?php

namespace App\Support\Tema;

use App\Models\TemaWeb;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Tema yang dipakai web publik pada permintaan ini:
 *  - pratinjau (session, hanya admin ber-izin pengaturan) → boleh tema premium tanpa lisensi
 *  - tema aktif di tabel tema_web, bila premium wajib berlisensi sah untuk domain ini
 *  - selain itu → tema bawaan
 */
final class TemaAktif
{
    public const SESI_PRATINJAU = 'tema_pratinjau';


    /** @param array{warna:array<string,string>, font:array{isi:string,judul:string}, radius:int} $nilai */
    public function __construct(
        public readonly Tema $tema,
        public readonly array $nilai,
        public readonly bool $pratinjau,
        public readonly ?string $catatan = null,
    ) {}

    public static function sekarang(?Request $request = null): self
    {
        // Disimpan per-permintaan (bukan statis) → aman untuk test & Octane
        $request ??= request();
        if (! $request->attributes->has('tema_aktif')) {
            $request->attributes->set('tema_aktif', self::tentukan($request));
        }

        return $request->attributes->get('tema_aktif');
    }

    public static function lupakan(): void
    {
        request()->attributes->remove('tema_aktif');
        KatalogTema::lupakan();
    }

    private static function tentukan(Request $request): self
    {
        $bawaan = KatalogTema::bawaan();
        if (! Schema::hasTable('tema_web')) {
            return new self($bawaan, $bawaan->nilai(null), false);
        }

        // Pratinjau oleh admin
        $slugPratinjau = $request->hasSession() ? $request->session()->get(self::SESI_PRATINJAU) : null;
        if ($slugPratinjau && ($t = KatalogTema::cari($slugPratinjau)) && $request->user()?->can('pengaturan.lihat')) {
            return new self($t, $t->nilai(TemaWeb::where('slug', $t->slug)->first()?->opsi), true);
        }

        $baris = TemaWeb::where('aktif', true)->first();
        $t = KatalogTema::cari($baris?->slug);
        if (! $t || ! $baris) {
            return new self($bawaan, $bawaan->nilai(TemaWeb::where('slug', 'bawaan')->first()?->opsi), false);
        }
        if ($t->premium) {
            $cek = LisensiTema::periksa($baris->lisensi, $t->slug, $request->getHost());
            if (! $cek['ok']) {
                return new self($bawaan, $bawaan->nilai(null), false, "Tema {$t->nama} tidak dipakai: {$cek['pesan']}");
            }
        }

        return new self($t, $t->nilai($baris->opsi), false);
    }

    /** Deklarasi variabel CSS (nilai sudah tervalidasi: hex, font allowlist, angka). */
    public function variabelCss(): string
    {
        return self::variabel($this->nilai);
    }

    /** @param array{warna:array<string,string>, font:array{isi:string,judul:string}, radius:int} $n */
    public static function variabel(array $n): string
    {
        $w = $n['warna'];
        [$r, $g, $b] = sscanf($w['utama'], '#%02x%02x%02x');
        $v = [
            '--ws-green' => $w['utama'],
            '--ws-green-2' => $w['utama_2'],
            '--ws-green-3' => "color-mix(in srgb, {$w['utama']} 60%, {$w['utama_2']})",
            '--ws-green-dark' => "color-mix(in srgb, {$w['utama']} 72%, #000)",
            '--ws-green-soft' => "color-mix(in srgb, {$w['utama']} 10%, #fff)",
            '--ws-green-rgb' => "{$r}, {$g}, {$b}",
            '--ws-dark' => $w['gelap'],
            '--ws-darker' => "color-mix(in srgb, {$w['gelap']} 72%, #000)",
            '--ws-nav-1' => "color-mix(in srgb, {$w['gelap']} 62%, {$w['utama']})",
            '--ws-nav-2' => "color-mix(in srgb, {$w['gelap']} 85%, {$w['utama']})",
            '--ws-amber' => $w['aksen'],
            '--ws-bg' => $w['latar'],
            '--ws-radius' => $n['radius'].'px',
            '--ws-font' => '"'.$n['font']['isi'].'"',
            '--ws-font-judul' => '"'.$n['font']['judul'].'"',
        ];

        return collect($v)->map(fn ($nilai, $k) => "{$k}: {$nilai};")->implode(' ');
    }

    public function urlFont(): string
    {
        return self::urlFontUntuk($this->nilai['font']);
    }

    /** @param array{isi:string,judul:string} $font */
    public static function urlFontUntuk(array $font): string
    {
        $keluarga = collect([$font['isi'], $font['judul']])->unique()
            ->map(fn ($f) => 'family='.str_replace(' ', '+', $f).':wght@'.(Tema::BERAT_FONT[$f] ?? '400;700'))->implode('&');

        return "https://fonts.googleapis.com/css2?{$keluarga}&display=swap";
    }
}
