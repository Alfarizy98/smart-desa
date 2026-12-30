<?php

namespace App\Services;

use App\Models\IdentitasDesa;
use App\Models\PengaturanBmkg;
use App\Models\PeringatanWarga;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pengambil data terbuka BMKG (https://www.bmkg.go.id/data). Hanya endpoint resmi yang didokumentasikan;
 * batas 60 permintaan/menit per IP dijaga dengan cache. Bila BMKG tidak bisa dihubungi, data terakhir
 * yang berhasil tetap dipakai. Wajib mencantumkan BMKG sebagai sumber di setiap tampilan.
 *
 * Semua peringatan dinormalkan menjadi "kejadian":
 * [kunci, jenis, tingkat, judul, isi, mulai, berakhir, terdampak, poligon[], titik, tautan, gambar, rincian[]]
 */
class BmkgService
{
    private const DASAR = 'https://www.bmkg.go.id';

    private const GELOMBANG = ['Tinggi' => 'waspada', 'Sangat Tinggi' => 'siaga', 'Ekstrem' => 'awas', 'Sangat Ekstrem' => 'awas'];

    /** Sumber yang gagal dimuat pada permintaan ini (untuk diberitahukan ke petugas). */
    private array $gagal = [];

    private ?array $lokasi = null;

    /* ------------------------------------------------------------- lokasi */

    /** 3203072008 → 32.03.07.2008; format lain yang sudah bertitik dibiarkan. */
    public static function formatKode(?string $kode): ?string
    {
        $angka = preg_replace('/\D/', '', (string) $kode);

        return strlen($angka) === 10
            ? substr($angka, 0, 2).'.'.substr($angka, 2, 2).'.'.substr($angka, 4, 2).'.'.substr($angka, 6)
            : null;
    }

    public static function jarakKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;

        return 12742 * asin(min(1, sqrt($a)));
    }

    /**
     * Titik & nama wilayah yang dipantau, plus catatan bila Identitas Desa tidak cocok dengan BMKG.
     *
     * @return array{kode:?string,desa:?string,kecamatan:?string,provinsi:?string,lat:?float,lng:?float,catatan:string[]}
     */
    public function lokasi(): array
    {
        if ($this->lokasi) {
            return $this->lokasi;
        }
        $atur = PengaturanBmkg::ambil();
        $desa = IdentitasDesa::ambil();
        $kode = $atur->kode_wilayah ?: self::formatKode($desa->kode_desa);
        $bmkg = $this->prakiraan($kode)['lokasi'] ?? [];
        $catatan = [];

        $lat = $atur->latitude;
        $lng = $atur->longitude;
        if ($lat === null && $desa->latitude !== null) {
            [$lat, $lng] = [(float) $desa->latitude, (float) $desa->longitude];
            if ($bmkg && self::jarakKm($lat, $lng, $bmkg['lat'], $bmkg['lon']) > 60) {
                $catatan[] = 'Koordinat di Identitas Desa berjarak '.number_format(self::jarakKm($lat, $lng, $bmkg['lat'], $bmkg['lon']), 0, ',', '.').' km dari wilayah kode BMKG. Titik BMKG yang dipakai.';
                [$lat, $lng] = [null, null];
            }
        }
        $lat ??= $bmkg['lat'] ?? null;
        $lng ??= $bmkg['lon'] ?? null;

        if ($bmkg && $desa->nama_desa && self::rapat($bmkg['desa']) !== self::rapat($desa->nama_desa)) {
            $catatan[] = "Kode wilayah {$kode} di BMKG adalah Desa {$bmkg['desa']}, Kec. {$bmkg['kecamatan']}, bukan {$desa->nama_desa}. Periksa kode wilayah di Pengaturan.";
        }
        if (! $kode) {
            $catatan[] = 'Kode wilayah desa (10 digit) belum diisi. Isi di Pengaturan agar prakiraan cuaca tampil.';
        }

        return $this->lokasi = [
            'kode' => $kode,
            'desa' => $bmkg['desa'] ?? $desa->nama_desa,
            'kecamatan' => $bmkg['kecamatan'] ?? $desa->nama_kecamatan,
            'provinsi' => $bmkg['provinsi'] ?? $desa->nama_provinsi,
            'lat' => $lat !== null ? (float) $lat : null,
            'lng' => $lng !== null ? (float) $lng : null,
            'catatan' => $catatan,
        ];
    }

    /* ---------------------------------------------------------- prakiraan */

    /** Prakiraan 3 hari tiap 3 jam, dikelompokkan per tanggal setempat. */
    public function prakiraan(?string $kode = null): array
    {
        $kode ??= $this->lokasi()['kode'];
        if (! $kode || ! preg_match('/^\d{2}\.\d{2}\.\d{2}\.\d{4}$/', $kode)) {
            return [];
        }

        return $this->ambil("cuaca:{$kode}", "/publik/cuaca/{$kode}", 3600, function ($r) {
            $j = $r->json();
            $jam = collect($j['data'][0]['cuaca'] ?? [])->flatten(1)->map(fn ($c) => [
                'waktu' => $c['local_datetime'] ?? null,
                'utc' => $c['datetime'] ?? null,
                'kode' => (int) ($c['weather'] ?? 0),
                'cuaca' => $c['weather_desc'] ?? '-',
                'suhu' => $c['t'] ?? null,
                'lembap' => $c['hu'] ?? null,
                'angin' => $c['ws'] ?? null,
                'arah' => $c['wd'] ?? null,
            ])->filter(fn ($c) => $c['waktu']);
            if ($jam->isEmpty()) {
                return null;
            }

            return [
                'lokasi' => collect($j['lokasi'] ?? [])->only(['desa', 'kecamatan', 'kotkab', 'provinsi', 'lat', 'lon'])->all(),
                'hari' => $jam->groupBy(fn ($c) => substr($c['waktu'], 0, 10))->map->values()->map->all()->all(),
            ];
        }) ?? [];
    }

    /* -------------------------------------------- peringatan cuaca (CAP) */

    /** Daftar peringatan nowcast seluruh Indonesia (judul per provinsi). */
    public function daftarNowcast(): array
    {
        return $this->ambil('nowcast', '/alerts/nowcast/id', 300, function ($r) {
            $xml = $this->xml($r->body());
            if (! $xml || ! isset($xml->channel)) {
                return null;
            }
            $hasil = [];
            foreach ($xml->channel->item as $i) {
                $hasil[] = ['judul' => trim((string) $i->title), 'tautan' => trim((string) $i->link), 'isi' => trim((string) $i->description)];
            }

            return $hasil;
        }) ?? [];
    }

    /** Peringatan cuaca untuk provinsi desa, lengkap dengan poligon wilayah terdampak. */
    public function cuaca(): array
    {
        $lok = $this->lokasi();
        if (! $lok['provinsi']) {
            return [];
        }
        $pola = '/\bdi\s+'.preg_quote($lok['provinsi'], '/').'\s*$/iu';

        return collect($this->daftarNowcast())->filter(fn ($i) => preg_match($pola, $i['judul']))->take(5)
            ->map(fn ($i) => $this->cap($i['tautan']))->filter()
            ->filter(fn ($k) => ! $k['berakhir'] || Carbon::parse($k['berakhir'])->isFuture())
            ->map(function ($k) use ($lok) {
                $disebut = $lok['kecamatan'] && collect(preg_split('/[,.\n]| khususnya di /iu', $k['isi']))
                    ->contains(fn ($s) => self::rapat($s) === self::rapat($lok['kecamatan']));
                $diDalam = $lok['lat'] !== null && collect($k['poligon'])->contains(fn ($p) => self::dalamPoligon($lok['lng'], $lok['lat'], $p));

                return ['terdampak' => $disebut || $diDalam] + $k;
            })->sortByDesc('terdampak')->values()->all();
    }

    private function cap(string $url): ?array
    {
        // hanya detail CAP resmi (tautan datang dari isi feed)
        if (! preg_match('#^https://www\.bmkg\.go\.id(/alerts/nowcast/id/([A-Za-z0-9._-]+)_alert\.xml)$#', $url, $m)) {
            return null;
        }

        return $this->ambil("cap:{$m[2]}", $m[1], 600, function ($r) use ($m, $url) {
            $xml = $this->xml($r->body());
            $info = $xml?->children('urn:oasis:names:tc:emergency:cap:1.2')->info;
            if (! $info || ! (string) $info->headline) {
                return null;
            }
            $poligon = [];
            foreach ($info->area as $area) {
                foreach ($area->polygon as $p) {
                    $titik = [];
                    foreach (preg_split('/\s+/', trim((string) $p)) as $pasang) {
                        [$lat, $lng] = array_pad(explode(',', $pasang), 2, null);
                        if (is_numeric($lat) && is_numeric($lng)) {
                            $titik[] = [round((float) $lng, 3), round((float) $lat, 3)];
                        }
                    }
                    if (count($titik) > 3) {
                        $poligon[] = $titik;
                    }
                }
            }
            $gambar = (string) $info->web;

            return [
                'kunci' => "nowcast:{$m[2]}",
                'jenis' => 'cuaca',
                'tingkat' => match ((string) $info->severity) { 'Extreme' => 'awas', 'Severe' => 'siaga', default => 'waspada' },
                'judul' => (string) $info->headline,
                'isi' => trim((string) $info->description),
                'mulai' => (string) $info->effective ?: null,
                'berakhir' => (string) $info->expires ?: null,
                'terdampak' => false,
                'poligon' => $poligon,
                'titik' => null,
                'tautan' => $url,
                'gambar' => self::tautanResmi($gambar),
                'rincian' => ['Kejadian' => (string) $info->event],
            ];
        });
    }

    /* ------------------------------------------------------ gempa & tsunami */

    /** Gempa terbaru, dirasakan, dan M5+ (digabung tanpa kembar, terbaru dulu) beserta jarak dari desa. */
    public function gempa(): array
    {
        $semua = collect();
        foreach (['' => 'gempa', '/dirasakan' => 'dirasakan', '/m5' => 'm5'] as $jalur => $nama) {
            $data = $this->ambil("gempa:{$nama}", "/publik/gempa{$jalur}", 120, function ($r) {
                $g = $r->json('Infogempa.gempa');

                return $g ? (isset($g['DateTime']) ? [$g] : $g) : null;
            }) ?? [];
            $semua = $semua->concat($data);
        }
        $lok = $this->lokasi();

        return $semua->groupBy('DateTime')->map(fn ($g) => array_merge(...$g->reverse()->values()->all()))
            ->map(function ($g) use ($lok) {
                [$lat, $lng] = array_map('floatval', array_pad(explode(',', $g['Coordinates'] ?? '0,0'), 2, 0));
                $m = (float) ($g['Magnitude'] ?? 0);
                $jarak = $lok['lat'] !== null ? (int) round(self::jarakKm($lok['lat'], $lok['lng'], $lat, $lng)) : null;
                $potensi = $g['Potensi'] ?? '';
                // potensi tsunami hanya dianggap peringatan berjalan selama 24 jam
                $tsunami = preg_match('/tsunami/i', $potensi) && ! preg_match('/tidak\s+berpotensi/i', $potensi)
                    && Carbon::parse($g['DateTime'] ?? 'now')->gt(now()->subDay());
                $dekat = $jarak !== null && $jarak <= PengaturanBmkg::ambil()->radius_gempa;
                $shake = $g['Shakemap'] ?? '';

                return [
                    'kunci' => ($tsunami ? 'tsunami:' : 'gempa:').($g['DateTime'] ?? ''),
                    'jenis' => $tsunami ? 'tsunami' : 'gempa',
                    'tingkat' => $tsunami ? 'awas' : ($dekat && $m >= 5 ? 'siaga' : ($dekat ? 'waspada' : 'info')),
                    'judul' => ($tsunami ? 'Peringatan Tsunami: ' : '').'Gempa M '.($g['Magnitude'] ?? '?').' — '.($g['Wilayah'] ?? ''),
                    'isi' => trim("Gempa magnitudo {$g['Magnitude']} pada {$g['Tanggal']} pukul {$g['Jam']}, kedalaman {$g['Kedalaman']}. "
                        .($g['Wilayah'] ?? '').'. '.($potensi ? $potensi.'.' : '')),
                    'mulai' => $g['DateTime'] ?? null,
                    'berakhir' => null,
                    'terdampak' => $dekat,
                    'poligon' => [],
                    'titik' => [$lng, $lat],
                    'tautan' => 'https://www.bmkg.go.id/gempabumi',
                    'gambar' => preg_match('/^[\w.-]+\.(jpg|png)$/i', $shake) ? "https://cdn.bmkg.go.id/{$shake}" : null,
                    'rincian' => array_filter([
                        'Magnitudo' => $g['Magnitude'] ?? null, 'Kedalaman' => $g['Kedalaman'] ?? null,
                        'Jarak dari desa' => $jarak !== null ? number_format($jarak, 0, ',', '.').' km' : null,
                        'Dirasakan (MMI)' => $g['Dirasakan'] ?? null,
                    ]),
                ];
            })->sortByDesc('mulai')->values()->all();
    }

    /* --------------------------------------------------- gelombang tinggi */

    /** Semua wilayah perairan [kode, nama, provinsi] untuk pengaturan. */
    public function daftarPerairan(): array
    {
        return $this->ambil('maritim', '/publik/maritim', 86400, fn ($r) => $r->json() ?: null) ?? [];
    }

    /** Satu peringatan per perairan yang dipantau bila prakiraannya mencapai kategori Tinggi ke atas. */
    public function gelombang(): array
    {
        $kode = array_filter((array) PengaturanBmkg::ambil()->perairan, fn ($k) => preg_match('/^[A-Z](\.[A-Z0-9]+)+$/', $k));
        if (! $kode) {
            return [];
        }
        $peta = $this->petaPerairan($kode);
        $hasil = [];
        foreach ($kode as $k) {
            $d = $this->ambil("maritim:{$k}", "/publik/maritim/{$k}", 3600, fn ($r) => $r->json('forecast') ? $r->json() : null);
            if (! $d) {
                continue;
            }
            $tinggi = collect($d['forecast'])->filter(fn ($f) => isset(self::GELOMBANG[$f['wave_cat'] ?? ''])
                && Carbon::parse($f['utc_datetime'], 'UTC')->addHours(6)->isFuture())->values();
            if ($tinggi->isEmpty()) {
                continue;
            }
            $puncak = $tinggi->sortByDesc('wave_height')->first();
            $mulai = Carbon::parse($tinggi->first()['utc_datetime'], 'UTC');
            $akhir = Carbon::parse($tinggi->last()['utc_datetime'], 'UTC')->addHours(6);
            $hasil[] = [
                'kunci' => "gelombang:{$k}:".$mulai->format('Ymd'),
                'jenis' => 'gelombang',
                'tingkat' => self::GELOMBANG[$puncak['wave_cat']],
                'judul' => "Gelombang {$puncak['wave_cat']} di {$d['name']}",
                'isi' => "Gelombang kategori {$puncak['wave_cat']} (sekitar {$puncak['wave_height']} m) diprakirakan di {$d['name']} mulai "
                    .$mulai->timezone(config('app.timezone'))->translatedFormat('d F Y H.i').' WIB.',
                'mulai' => $mulai->toIso8601String(),
                'berakhir' => $akhir->toIso8601String(),
                'terdampak' => true,
                'poligon' => $peta[$k] ?? [],
                'titik' => null,
                'tautan' => 'https://www.bmkg.go.id/peringatan-dini/gelombang-tinggi',
                'gambar' => null,
                'rincian' => ['Tinggi gelombang' => $puncak['wave_height'].' m', 'Angin' => ($puncak['wind_speed'] ?? '-').' knot'],
            ];
        }

        return $hasil;
    }

    /** Poligon perairan terpilih saja (berkas aslinya besar). */
    private function petaPerairan(array $kode): array
    {
        $semua = $this->ambil('maritim-peta', '/publik/maritim/perairan.geojson', 7 * 86400, function ($r) {
            $hasil = [];
            foreach ($r->json('features') ?? [] as $f) {
                $g = $f['geometry'] ?? [];
                $bagian = ($g['type'] ?? '') === 'MultiPolygon' ? $g['coordinates'] : [$g['coordinates'] ?? []];
                $hasil[$f['properties']['code'] ?? ''] = array_values(array_filter(array_map(
                    fn ($p) => array_map(fn ($t) => [round($t[0], 3), round($t[1], 3)], $p[0] ?? []), $bagian)));
            }

            return $hasil ?: null;
        }) ?? [];

        return array_intersect_key($semua, array_flip($kode));
    }

    /* ----------------------------------------------------------- gabungan */

    /** Semua peringatan yang punya sumber data otomatis. */
    public function kejadian(): array
    {
        $gempa = collect($this->gempa());

        return collect($this->cuaca())
            ->concat($gempa->where('jenis', 'tsunami'))
            ->concat($this->gelombang())
            ->concat($gempa->where('jenis', 'gempa'))
            ->values()->all();
    }

    public function cari(string $kunci): ?array
    {
        return collect($this->kejadian())->firstWhere('kunci', $kunci);
    }

    public function gagal(): array
    {
        return array_values(array_unique($this->gagal));
    }

    /** Paksa ambil ulang pada permintaan berikutnya (data lama tetap jadi cadangan). */
    public function segarkan(): void
    {
        Cache::increment('bmkg:versi');
    }

    /* -------------------------------------------------------------- dasar */

    private function ambil(string $kunci, string $jalur, int $detik, callable $olah): mixed
    {
        $versi = (int) Cache::get('bmkg:versi', 0);
        $lama = Cache::get("bmkg:{$kunci}");
        if ($lama && $lama['versi'] === $versi && $lama['pada'] > now()->subSeconds($detik)->getTimestamp()) {
            return $lama['data'];
        }
        // Setelah gagal, jangan ulangi selama 2 menit supaya halaman tidak ikut lambat
        if (! Cache::has("bmkg:gagal:{$versi}:{$kunci}")) {
            try {
                $r = Http::timeout(8)->connectTimeout(4)->withOptions(self::opsiSertifikat())->get(self::DASAR.$jalur);
                $data = $r->successful() ? $olah($r) : null;
                if ($data !== null) {
                    Cache::put("bmkg:{$kunci}", ['data' => $data, 'pada' => now()->getTimestamp(), 'versi' => $versi], now()->addDays(8));

                    return $data;
                }
                Log::warning("BMKG {$jalur}: respons {$r->status()} tidak bisa dipakai.");
            } catch (\Throwable $e) {
                Log::warning("BMKG {$jalur}: {$e->getMessage()}");
            }
            Cache::put("bmkg:gagal:{$versi}:{$kunci}", true, 120);
        }
        $this->gagal[] = $jalur;

        return $lama['data'] ?? null;
    }

    /**
     * PHP di Windows sering tanpa daftar sertifikat (curl.cainfo kosong) → pakai penyimpanan
     * sertifikat Windows. Verifikasi SSL tetap berjalan.
     */
    private static function opsiSertifikat(): array
    {
        return PHP_OS_FAMILY === 'Windows' && ! ini_get('curl.cainfo') && defined('CURLSSLOPT_NATIVE_CA')
            ? ['curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA]] : [];
    }

    private function xml(string $isi): ?\SimpleXMLElement
    {
        $sebelum = libxml_use_internal_errors(true);
        $xml = simplexml_load_string(ltrim($isi), \SimpleXMLElement::class, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($sebelum);

        return $xml ?: null;
    }

    private static function tautanResmi(string $url): ?string
    {
        $host = (string) parse_url($url, PHP_URL_HOST);

        return str_starts_with($url, 'https://') && ($host === 'bmkg.go.id' || str_ends_with($host, '.bmkg.go.id')) ? $url : null;
    }

    private static function rapat(?string $s): string
    {
        return preg_replace('/[^\pL\pN]/u', '', mb_strtolower((string) $s));
    }

    /** Ray casting; poligon = [[lng, lat], …]. */
    private static function dalamPoligon(float $x, float $y, array $p): bool
    {
        $dalam = false;
        for ($i = 0, $j = count($p) - 1; $i < count($p); $j = $i++) {
            if (($p[$i][1] > $y) !== ($p[$j][1] > $y)
                && $x < ($p[$j][0] - $p[$i][0]) * ($y - $p[$i][1]) / ($p[$j][1] - $p[$i][1]) + $p[$i][0]) {
                $dalam = ! $dalam;
            }
        }

        return $dalam;
    }

    /** Ikon Bootstrap dari kode cuaca BMKG. */
    public static function ikonCuaca(int $kode): string
    {
        return match (true) {
            $kode <= 1 => 'bi-sun',
            $kode === 2 => 'bi-cloud-sun',
            $kode === 3 => 'bi-cloud',
            $kode === 4 => 'bi-clouds',
            in_array($kode, [10, 45], true) => 'bi-cloud-haze2',
            $kode === 17 => 'bi-lightning',
            in_array($kode, [60, 61], true) => 'bi-cloud-drizzle',
            $kode === 63 => 'bi-cloud-rain',
            $kode === 65 => 'bi-cloud-rain-heavy',
            $kode >= 95 => 'bi-cloud-lightning-rain',
            default => 'bi-cloud',
        };
    }

    public static function jenis(string $jenis): array
    {
        return PeringatanWarga::JENIS[$jenis] ?? PeringatanWarga::JENIS['lainnya'];
    }
}
