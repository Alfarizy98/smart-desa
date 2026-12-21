<?php

namespace App\Console\Commands;

use App\Support\Tema\PemasangTema;
use App\Support\Tema\Tema;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * KHUSUS PENJUAL TEMA: bungkus folder sumber tema menjadi <slug>-<versi>.zip siap dijual.
 * Isi paket diperiksa dengan aturan yang SAMA dengan saat dipasang di web desa
 * (Pengaturan → Tema Web → Pasang Tema), jadi paket yang lolos di sini pasti bisa dipasang.
 */
class TemaPaket extends Command
{
    protected $signature = 'tema:paket
        {folder : folder sumber tema berisi theme.json, mis. ../../tema-premium/senja}
        {--keluar= : folder hasil .zip (bawaan: <induk folder>/dist)}';

    protected $description = 'Buat paket .zip tema (untuk dijual/dibagikan) dan periksa isinya';

    public function handle(): int
    {
        $folder = realpath((string) $this->argument('folder'));
        if (! $folder || ! is_file($folder.DIRECTORY_SEPARATOR.'theme.json')) {
            $this->error('Folder tidak ditemukan atau tidak berisi theme.json.');

            return self::FAILURE;
        }
        $tema = Tema::dariFolder($folder, 'unggahan');
        if (! $tema) {
            $this->error('theme.json tidak valid: wajib ada "nama" dan "slug" (huruf kecil, angka, tanda hubung).');

            return self::FAILURE;
        }
        if (basename($folder) !== $tema->slug) {
            $this->error("Nama folder ({$this->nama($folder)}) harus sama dengan slug di theme.json ({$tema->slug}).");

            return self::FAILURE;
        }

        $keluar = (string) ($this->option('keluar') ?: dirname($folder).DIRECTORY_SEPARATOR.'dist');
        File::ensureDirectoryExists($keluar);
        $zipPath = rtrim($keluar, '/\\').DIRECTORY_SEPARATOR."{$tema->slug}-{$tema->versi}.zip";
        @unlink($zipPath);

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->error("Tidak bisa menulis {$zipPath}.");

            return self::FAILURE;
        }
        $jumlah = 0;
        foreach (File::allFiles($folder, true) as $berkas) {
            $relatif = str_replace('\\', '/', $berkas->getRelativePathname());
            // lewati berkas tersembunyi/kerja (.git, .DS_Store, catatan pribadi diawali titik)
            if (preg_match('#(^|/)\.#', $relatif)) {
                continue;
            }
            $zip->addFile($berkas->getPathname(), $tema->slug.'/'.$relatif);
            $jumlah++;
        }
        $zip->close();

        try {
            PemasangTema::periksa($zipPath);
        } catch (ValidationException $e) {
            @unlink($zipPath);
            $this->error('Paket ditolak: '.collect($e->errors())->flatten()->first());

            return self::FAILURE;
        }

        $this->info("Paket siap: {$zipPath}");
        $this->table(['Tema', 'Slug', 'Versi', 'Jenis', 'Harga', 'Berkas', 'Ukuran'], [[
            $tema->nama, $tema->slug, $tema->versi, $tema->premium ? 'Premium' : 'Gratis',
            $tema->harga ?? '-', $jumlah, number_format(filesize($zipPath) / 1024, 1).' KB',
        ]]);
        if ($tema->premium) {
            $this->line("Kirim .zip ke pembeli, lalu terbitkan lisensinya:\n  php artisan tema:lisensi {$tema->slug} <domain-pembeli> --pembeli=\"Nama Desa\"");
        }

        return self::SUCCESS;
    }

    private function nama(string $folder): string
    {
        return basename($folder);
    }
}
