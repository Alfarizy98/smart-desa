<?php

namespace App\Support;

use App\Models\IdentitasDesa;
use App\Models\Pembangunan;
use App\Models\PetaKategori;
use App\Models\PetaObjek;
use Illuminate\Support\Collection;

/**
 * Data peta desa (GeoJSON) untuk peta publik /peta dan ringkasan peta di admin:
 * kantor desa + objek peta + titik pembangunan, beserta daftar lapisan (legenda).
 * Teks dikirim mentah; peta-desa.js memasangnya sebagai textContent (tanpa HTML).
 */
class PetaDesa
{
    /** Lapisan khusus di luar kategori peta. */
    public const KANTOR = 'kantor';

    public const PEMBANGUNAN = 'pembangunan';

    /**
     * @param  bool  $publik  true = hanya objek Aktif & pembangunan Terbit
     * @return array{tengah: array{lat: float, lng: float}, lapisan: list<array>, fitur: array}
     */
    public static function data(bool $publik = true): array
    {
        $desa = IdentitasDesa::ambil();
        $fitur = [];
        $lapisan = [];

        $adaKantor = $desa->latitude && $desa->longitude;
        if ($adaKantor) {
            $lapisan[] = ['id' => self::KANTOR, 'nama' => 'Kantor '.($desa->sebutan_desa ?: 'Desa'), 'jenis' => 'titik', 'warna' => '#198754', 'ikon' => 'bank2', 'jumlah' => 1];
            $fitur[] = self::fitur(self::KANTOR, ['type' => 'Point', 'coordinates' => [(float) $desa->longitude, (float) $desa->latitude]], [
                'judul' => 'Kantor '.($desa->sebutan_desa ?: 'Desa').' '.$desa->nama_desa,
                'sub' => $desa->alamat_kantor,
            ]);
        }

        $objek = PetaObjek::with('kategori')
            ->when($publik, fn ($q) => $q->where('status', 'Aktif'))
            ->orderBy('nama')->get();
        $perKategori = $objek->countBy('peta_kategori_id');
        foreach (PetaKategori::urut()->get() as $k) {
            if (($perKategori[$k->id] ?? 0) === 0) {
                continue;
            }
            $lapisan[] = ['id' => 'k'.$k->id, 'nama' => $k->nama, 'jenis' => $k->jenis, 'warna' => $k->warna, 'ikon' => $k->ikon, 'jumlah' => $perKategori[$k->id]];
        }
        foreach ($objek as $o) {
            $fitur[] = self::fitur('k'.$o->peta_kategori_id, $o->geometri, [
                'judul' => $o->nama,
                'sub' => collect([$o->kategori->nama, $o->ukuran_teks])->filter()->implode(' · '),
                'teks' => $o->alamat ?: $o->keterangan,
                'foto' => $o->foto_url,
                'warna' => $o->kategori->warna,
                'ikon' => $o->kategori->ikon,
                // admin: id untuk mengecualikan objek yang sedang diubah dari acuan + tautan ubah
                'oid' => $publik ? null : $o->id,
                'tautan' => $publik ? null : route('peta.edit', $o),
            ]);
        }

        $bangun = Pembangunan::query()
            ->whereNotNull('latitude')->whereNotNull('longitude')
            ->when($publik, fn ($q) => $q->terbit())
            ->orderByDesc('tahun_anggaran')->get();
        if ($bangun->isNotEmpty()) {
            $lapisan[] = ['id' => self::PEMBANGUNAN, 'nama' => 'Pembangunan', 'jenis' => 'titik', 'warna' => '#f59e0b', 'ikon' => 'cone-striped', 'jumlah' => $bangun->count()];
            foreach ($bangun as $b) {
                $fitur[] = self::fitur(self::PEMBANGUNAN, ['type' => 'Point', 'coordinates' => [(float) $b->longitude, (float) $b->latitude]], [
                    'judul' => $b->judul,
                    'sub' => $b->tahun_anggaran.' · '.$b->status.' '.$b->progres.'%',
                    'teks' => $b->anggaran_teks,
                    'foto' => $b->foto_url,
                    'tautan' => $publik ? route('web.pembangunan.detail', $b->slug) : route('pembangunan.show', $b),
                ]);
            }
        }

        $semuaTitik = self::semuaTitik($fitur);
        $tengah = $adaKantor
            ? ['lat' => (float) $desa->latitude, 'lng' => (float) $desa->longitude]
            : ($semuaTitik->isNotEmpty()
                ? ['lat' => $semuaTitik->avg(1), 'lng' => $semuaTitik->avg(0)]
                : ['lat' => -6.9175, 'lng' => 107.6191]);

        return [
            'tengah' => $tengah,
            'lapisan' => $lapisan,
            'fitur' => ['type' => 'FeatureCollection', 'features' => $fitur],
        ];
    }

    private static function fitur(string $lapisan, array $geometri, array $info): array
    {
        return ['type' => 'Feature', 'geometry' => $geometri, 'properties' => ['lapisan' => $lapisan] + array_filter($info, fn ($v) => $v !== null && $v !== '')];
    }

    /** @return Collection<int, array{0: float, 1: float}> semua simpul [lng, lat] */
    private static function semuaTitik(array $fitur): Collection
    {
        return collect($fitur)->flatMap(function ($f) {
            $g = $f['geometry'];

            return match ($g['type']) {
                'Point' => [$g['coordinates']],
                'LineString' => $g['coordinates'],
                'Polygon' => $g['coordinates'][0],
                default => [],
            };
        });
    }
}
