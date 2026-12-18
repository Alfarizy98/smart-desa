<?php

namespace App\Services;

use App\Models\Pengaduan;
use App\Models\PengaduanTanggapan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tanggapan & perubahan status pengaduan. Setiap perubahan status ikut dicatat
 * sebagai entri riwayat (kolom `status` terisi) agar jejaknya terlihat di linimasa.
 */
class PengaduanService
{
    private function oleh(): string
    {
        return auth()->user()?->name ?? 'Admin Desa';
    }

    /** Tanggapan pertama pada pengaduan "Baru" otomatis memindahkannya ke "Diproses". */
    public function tanggapi(Pengaduan $p, string $isi): PengaduanTanggapan
    {
        return DB::transaction(function () use ($p, $isi) {
            $p = Pengaduan::whereKey($p->id)->lockForUpdate()->firstOrFail();
            $statusBaru = $p->status === 'Baru' ? 'Diproses' : null;

            $t = $p->tanggapan()->create([
                'tanggal' => now()->toDateString(), 'oleh' => $this->oleh(), 'isi' => $isi,
                'status' => $statusBaru, 'user_id' => auth()->id(),
            ]);
            if ($statusBaru) {
                $p->update(['status' => $statusBaru]);
            }

            return $t;
        });
    }

    public function ubahStatus(Pengaduan $p, string $status, ?string $catatan): PengaduanTanggapan
    {
        return DB::transaction(function () use ($p, $status, $catatan) {
            $p = Pengaduan::whereKey($p->id)->lockForUpdate()->firstOrFail();
            if ($p->status === $status) {
                throw ValidationException::withMessages(['status' => "Status pengaduan sudah {$status}."]);
            }

            $lama = $p->status;
            $p->update(['status' => $status]);

            return $p->tanggapan()->create([
                'tanggal' => now()->toDateString(), 'oleh' => $this->oleh(),
                'isi' => trim("Status diubah dari {$lama} menjadi {$status}.".($catatan ? " {$catatan}" : '')),
                'status' => $status, 'user_id' => auth()->id(),
            ]);
        });
    }
}
