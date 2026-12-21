<?php

namespace App\Support\Tema;

use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * Pasang paket tema (.zip) ke storage/app/tema/<slug>.
 * Aman: hanya berkas statis (json/css/gambar/font), tanpa PHP/JS, tanpa path traversal,
 * batas jumlah & ukuran, tidak boleh menimpa tema bawaan.
 */
final class PemasangTema
{
    public const EKSTENSI = ['json', 'css', 'svg', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'woff', 'woff2', 'txt', 'md'];

    private const MAKS_BERKAS = 200;

    private const MAKS_TOTAL = 25 * 1024 * 1024;

    public static function pasang(string $zipPath): Tema
    {
        [$tema, $isi] = self::baca($zipPath);

        $tujuan = rtrim((string) config('tema.folder_unggahan'), '/\\').DIRECTORY_SEPARATOR.$tema->slug;
        $sementara = $tujuan.'.baru-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($sementara);
        foreach ($isi as $relatif => $data) {
            File::ensureDirectoryExists(dirname($sementara.'/'.$relatif));
            file_put_contents($sementara.'/'.$relatif, $data);
        }

        // Ganti versi lama (bila ada) secara atomik
        if (is_dir($tujuan)) {
            File::deleteDirectory($tujuan);
        }
        rename($sementara, $tujuan);
        KatalogTema::lupakan();

        return Tema::dariFolder($tujuan, 'unggahan') ?? self::tolak('Tema terpasang tetapi gagal dibaca.');
    }

    /** Periksa paket tanpa memasang (dipakai tema:paket sebelum dijual). */
    public static function periksa(string $zipPath): Tema
    {
        return self::baca($zipPath)[0];
    }

    /**
     * Baca & validasi seluruh isi paket SEBELUM menulis apa pun.
     *
     * @return array{0: Tema, 1: array<string, string>} tema + [jalur relatif => isi berkas]
     */
    private static function baca(string $zipPath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            self::tolak('Berkas bukan arsip .zip yang valid.');
        }

        try {
            if ($zip->numFiles > self::MAKS_BERKAS) {
                self::tolak('Paket tema berisi terlalu banyak berkas (maks. '.self::MAKS_BERKAS.').');
            }

            // Cari theme.json: di akar zip atau di dalam satu folder teratas
            $awalan = null;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $n = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                if (preg_match('#^([^/]+/)?theme\.json$#', $n, $m) && ! str_starts_with($n, '__MACOSX/')) {
                    $awalan = $m[1] ?? '';
                    break;
                }
            }
            if ($awalan === null) {
                self::tolak('theme.json tidak ditemukan di dalam paket.');
            }

            $manifest = json_decode((string) $zip->getFromName($awalan.'theme.json'), true);
            $tema = is_array($manifest) ? Tema::dariManifest($manifest, '', 'unggahan') : null;
            if (! $tema) {
                self::tolak('theme.json tidak valid: wajib ada "nama" dan "slug" (huruf kecil, angka, tanda hubung).');
            }
            $ada = KatalogTema::semua()->get($tema->slug);
            if ($ada && $ada->sumber === 'bawaan') {
                self::tolak("Slug \"{$tema->slug}\" dipakai tema bawaan dan tidak bisa ditimpa.");
            }

            $isi = [];
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $st = $zip->statIndex($i);
                $nama = str_replace('\\', '/', (string) $st['name']);
                if (str_ends_with($nama, '/') || ($awalan !== '' && ! str_starts_with($nama, $awalan))) {
                    continue;
                }
                $relatif = substr($nama, strlen($awalan));
                if (str_starts_with($nama, '__MACOSX/') || str_starts_with($relatif, '__MACOSX/') || basename($relatif) === '.DS_Store') {
                    continue;
                }
                if ($relatif === '' || str_contains($relatif, '..') || str_starts_with($relatif, '/') || preg_match('#[^A-Za-z0-9._/-]#', $relatif)) {
                    self::tolak("Nama berkas tidak diizinkan: {$relatif}");
                }
                $ext = strtolower(pathinfo($relatif, PATHINFO_EXTENSION));
                if (! in_array($ext, self::EKSTENSI, true)) {
                    self::tolak("Jenis berkas tidak diizinkan: {$relatif} (hanya ".implode(', ', self::EKSTENSI).').');
                }
                $total += (int) $st['size'];
                if ($total > self::MAKS_TOTAL) {
                    self::tolak('Isi paket tema terlalu besar (maks. 25 MB setelah diekstrak).');
                }
                $data = $zip->getFromIndex($i);
                if ($data === false) {
                    self::tolak("Gagal membaca {$relatif} dari paket.");
                }
                if ($ext === 'css' && preg_match('/@import\s+(?!url\(\s*["\']?https:\/\/fonts\.googleapis\.com\/|["\']https:\/\/fonts\.googleapis\.com\/)|expression\s*\(|javascript:|behavior\s*:/i', $data)) {
                    self::tolak("CSS {$relatif} memuat @import/expression/javascript yang tidak diizinkan.");
                }
                $isi[$relatif] = $data;
            }
        } finally {
            $zip->close();
        }

        return [$tema, $isi];
    }

    public static function hapus(Tema $tema): void
    {
        if ($tema->sumber !== 'unggahan') {
            self::tolak('Tema bawaan tidak bisa dihapus.');
        }
        File::deleteDirectory($tema->folder);
        KatalogTema::lupakan();
    }

    private static function tolak(string $pesan): never
    {
        throw ValidationException::withMessages(['paket' => $pesan]);
    }
}
