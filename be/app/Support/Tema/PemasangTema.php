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
                if (preg_match('#^([^/]+/)?theme\.json$#', $n, $m)) {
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
            $bawaan = KatalogTema::semua()->get($tema->slug);
            if ($bawaan && $bawaan->sumber === 'bawaan') {
                self::tolak("Slug \"{$tema->slug}\" dipakai tema bawaan dan tidak bisa ditimpa.");
            }

            // Kumpulkan & periksa semua entri sebelum menulis apa pun
            $entri = [];
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $st = $zip->statIndex($i);
                $nama = str_replace('\\', '/', (string) $st['name']);
                if (str_ends_with($nama, '/') || ($awalan !== '' && ! str_starts_with($nama, $awalan))) {
                    continue;
                }
                $relatif = substr($nama, strlen($awalan));
                if (str_starts_with($relatif, '__MACOSX/') || basename($relatif) === '.DS_Store') {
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
                $entri[$i] = $relatif;
            }

            $tujuan = rtrim((string) config('tema.folder_unggahan'), '/\\').DIRECTORY_SEPARATOR.$tema->slug;
            $sementara = $tujuan.'.baru-'.bin2hex(random_bytes(4));
            File::ensureDirectoryExists($sementara);
            foreach ($entri as $i => $relatif) {
                $isi = $zip->getFromIndex($i);
                if ($isi === false) {
                    File::deleteDirectory($sementara);
                    self::tolak("Gagal membaca {$relatif} dari paket.");
                }
                if (strtolower(pathinfo($relatif, PATHINFO_EXTENSION)) === 'css' && preg_match('/@import\s+(?!url\(\s*["\']?https:\/\/fonts\.googleapis\.com\/|["\']https:\/\/fonts\.googleapis\.com\/)|expression\s*\(|javascript:|behavior\s*:/i', $isi)) {
                    File::deleteDirectory($sementara);
                    self::tolak("CSS {$relatif} memuat @import/expression/javascript yang tidak diizinkan.");
                }
                File::ensureDirectoryExists(dirname($sementara.'/'.$relatif));
                file_put_contents($sementara.'/'.$relatif, $isi);
            }
        } finally {
            $zip->close();
        }

        // Ganti versi lama (bila ada) secara atomik
        if (is_dir($tujuan)) {
            File::deleteDirectory($tujuan);
        }
        rename($sementara, $tujuan);
        KatalogTema::lupakan();

        return Tema::dariFolder($tujuan, 'unggahan') ?? self::tolak('Tema terpasang tetapi gagal dibaca.');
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
