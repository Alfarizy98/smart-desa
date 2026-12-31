<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Lampiran pengaduan dan pasfoto penduduk dulu disimpan di folder publik (bisa dibuka
 * tanpa login lewat alamatnya). Berkas yang tercatat di database dipindah ke disk privat;
 * path di database tetap sama.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['pengaduan' => ['lampiran', 'pengaduan/'], 'penduduk' => ['foto', 'foto-penduduk/']] as $tabel => [$kolom, $folder]) {
            DB::table($tabel)->where($kolom, 'like', $folder.'%')->select('id', $kolom)->orderBy('id')
                ->each(fn ($r) => $this->pindahkan($r->{$kolom}));
        }
    }

    /** Tidak dikembalikan ke folder publik: isinya data pribadi warga. */
    public function down(): void {}

    private function pindahkan(string $path): void
    {
        $publik = Storage::disk('public');
        $privat = Storage::disk('local');
        if (! $publik->exists($path)) {
            return;
        }
        if (! $privat->exists($path)) {
            $isi = $publik->readStream($path);
            $berhasil = $isi && $privat->writeStream($path, $isi);
            if (is_resource($isi)) {
                fclose($isi);
            }
            if (! $berhasil || $privat->size($path) !== $publik->size($path)) {
                throw new RuntimeException("Gagal memindahkan {$path} ke penyimpanan privat. Periksa ruang disk dan izin folder storage/app/private.");
            }
        }
        $publik->delete($path);
    }
};
