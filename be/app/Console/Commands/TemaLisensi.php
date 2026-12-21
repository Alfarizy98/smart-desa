<?php

namespace App\Console\Commands;

use App\Support\Tema\KatalogTema;
use App\Support\Tema\LisensiTema;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/** KHUSUS PENJUAL TEMA: terbitkan kode lisensi untuk pembeli. */
class TemaLisensi extends Command
{
    protected $signature = 'tema:lisensi
        {tema : slug tema, mis. senja}
        {domain : domain web desa pembeli, mis. sukamaju.desa.id, *.desa-x.id, atau *}
        {--pembeli= : nama desa/pembeli}
        {--sampai= : berlaku sampai (Y-m-d), kosong = selamanya}';

    protected $description = 'Terbitkan kode lisensi tema premium untuk pembeli (butuh SD_TEMA_KUNCI_PRIVAT)';

    public function handle(): int
    {
        $slug = (string) $this->argument('tema');
        $tema = KatalogTema::cari($slug);
        if (! $tema) {
            $this->warn("Tema \"{$slug}\" tidak terpasang di aplikasi ini — lisensi tetap dibuat.");
        } elseif (! $tema->premium) {
            $this->warn("Tema {$tema->nama} gratis; lisensi tidak diperlukan.");
        }
        $sampai = $this->option('sampai') ? CarbonImmutable::parse($this->option('sampai'))->toDateString() : null;

        $kode = LisensiTema::buat($slug, (string) $this->argument('domain'), (string) ($this->option('pembeli') ?: '-'), $sampai);
        $this->info('Kode lisensi:');
        $this->line($kode);

        return self::SUCCESS;
    }
}
