<?php

namespace App\Services;

use App\Models\Media;
use App\Models\Pembangunan;
use App\Models\PembangunanDokumentasi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Kegiatan pembangunan + dokumentasi progres. Progres kegiatan selalu = persentase
 * dokumentasi terbaru (tanggal, lalu id), dihitung ulang setiap dokumentasi berubah.
 */
class PembangunanService
{
    public function buat(array $data, ?UploadedFile $foto, ?int $fotoMedia, ?int $userId): Pembangunan
    {
        return DB::transaction(function () use ($data, $foto, $fotoMedia, $userId) {
            $data['slug'] = Pembangunan::buatSlugUnik($data['judul']);
            $data['user_id'] = $userId;
            $data['foto'] = $this->foto(null, $foto, $fotoMedia, false, $data['judul'], $userId);

            return Pembangunan::create($data);
        });
    }

    public function ubah(Pembangunan $p, array $data, ?UploadedFile $foto, ?int $fotoMedia, bool $hapusFoto, ?int $userId): Pembangunan
    {
        return DB::transaction(function () use ($p, $data, $foto, $fotoMedia, $hapusFoto, $userId) {
            if ($p->judul !== $data['judul']) {
                $data['slug'] = Pembangunan::buatSlugUnik($data['judul'], $p->id);
            }
            $data['foto'] = $this->foto($p->foto, $foto, $fotoMedia, $hapusFoto, $data['judul'], $userId);
            $p->update($data);

            return $p;
        });
    }

    public function hapus(Pembangunan $p): void
    {
        $berkas = $p->dokumentasi()->pluck('foto')->push($p->foto)->filter()->all();
        DB::transaction(fn () => $p->delete());
        $this->buangBerkas($berkas);
    }

    public function tambahDokumentasi(Pembangunan $p, array $data, ?UploadedFile $foto, ?int $fotoMedia, ?int $userId): PembangunanDokumentasi
    {
        return DB::transaction(function () use ($p, $data, $foto, $fotoMedia, $userId) {
            $dok = $p->dokumentasi()->create($data + [
                'foto' => $this->foto(null, $foto, $fotoMedia, false, $p->judul.' '.$data['persentase'].'%', $userId),
                'user_id' => $userId,
            ]);
            $this->sinkronProgres($p);

            return $dok;
        });
    }

    public function hapusDokumentasi(Pembangunan $p, PembangunanDokumentasi $dok): void
    {
        $foto = $dok->foto;
        DB::transaction(function () use ($p, $dok) {
            $dok->delete();
            $this->sinkronProgres($p);
        });
        $this->buangBerkas([$foto]);
    }

    public function sinkronProgres(Pembangunan $p): void
    {
        $terbaru = PembangunanDokumentasi::where('pembangunan_id', $p->id)
            ->orderByDesc('tanggal')->orderByDesc('id')->value('persentase');
        $p->forceFill(['progres' => (int) ($terbaru ?? 0)])->save();
    }

    /**
     * Foto baru diunggah → masuk Media Library; atau pilih dari Media Library; atau hapus.
     * Berkas milik Media Library tidak pernah dihapus dari sini.
     */
    private function foto(?string $lama, ?UploadedFile $unggah, ?int $mediaId, bool $hapus, string $judul, ?int $userId): ?string
    {
        $baru = match (true) {
            $unggah !== null => Media::simpanUnggahan($unggah, 'Gambar', $userId, $judul)->path,
            $mediaId !== null => Media::findOrFail($mediaId)->path,
            $hapus => null,
            default => $lama,
        };
        if ($lama && $lama !== $baru) {
            $this->buangBerkas([$lama]);
        }

        return $baru;
    }

    private function buangBerkas(array $paths): void
    {
        foreach (array_filter($paths) as $path) {
            if (! Media::milikPustaka($path)) {
                Storage::disk('public')->delete($path);
            }
        }
    }
}
