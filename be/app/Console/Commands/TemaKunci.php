<?php

namespace App\Console\Commands;

use App\Support\Tema\LisensiTema;
use Illuminate\Console\Command;

/** KHUSUS PENJUAL TEMA: buat pasangan kunci lisensi (sekali saja). */
class TemaKunci extends Command
{
    protected $signature = 'tema:kunci';

    protected $description = 'Buat pasangan kunci lisensi tema premium (khusus penjual tema)';

    public function handle(): int
    {
        $k = LisensiTema::buatPasanganKunci();
        $this->warn('SIMPAN KUNCI PRIVAT DENGAN AMAN. Jangan pernah dibagikan / di-commit / dipasang di server desa.');
        $this->newLine();
        $this->line('# .env MESIN PENJUAL (untuk membuat lisensi):');
        $this->line('SD_TEMA_KUNCI_PRIVAT='.base64_encode($k['privat']));
        $this->newLine();
        $this->line('# .env SEMUA SERVER DESA (atau ganti nilai bawaan di config/tema.php):');
        $this->line('SD_TEMA_KUNCI_PUBLIK='.base64_encode($k['publik']));

        return self::SUCCESS;
    }
}
