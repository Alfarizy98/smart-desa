<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Isi satu kotak (slot) pada bagan SOTK Pemerintah Desa. Tiga jenis kotak:
 *   - otomatis (OTOMATIS): jabatan, nama, NIPD & foto dibaca langsung dari modul Perangkat Desa;
 *   - kepala dusun: juga otomatis, jumlahnya mengikuti jabatan kepala dusun yang ada (slotKadus);
 *   - staf Kasi: otomatis bila ada perangkat berjabatan "Staf Kasi …" (boleh lebih dari satu);
 *     selain itu manual;
 *   - manual (BPD, cleaning service): diisi di form SOTK, boleh ditautkan ke perangkat.
 * Kotak staf pendukung yang lowong tidak ditampilkan di bagan.
 * Untuk kotak otomatis tabel `sotk` hanya menyimpan tambahan: No. HP & foto khusus bagan, milik
 * perangkat pada pemerintah_desa_id (diabaikan begitu jabatannya dipegang orang lain).
 * Bagan publik: web/sotk → partial sotk/_bagan (garis digambar sotk-bagan.js).
 */
class Sotk extends Model
{
    protected $table = 'sotk';

    protected $fillable = ['slot', 'jabatan', 'kategori', 'nama', 'nipd', 'hp', 'foto', 'kosong', 'pemerintah_desa_id'];

    protected $casts = ['kosong' => 'boolean'];

    public const KATEGORI = [
        'pimpinan' => 'Pimpinan Pemerintah Desa',
        'bpd' => 'Badan Permusyawaratan Desa',
        'sekretariat' => 'Sekretariat Desa',
        'teknis' => 'Pelaksana Teknis',
        'staf' => 'Staf Pendukung',
        'kewilayahan' => 'Pelaksana Kewilayahan',
    ];

    /** Kelompok bagian pada form admin: kunci => [judul, ikon, slot…]. Slot kepala dusun menyusul dari slotKadus(). */
    public const KELOMPOK = [
        'pimpinan' => ['Pimpinan', 'bi-person-badge', ['kades', 'bpd', 'sekdes']],
        'teknis' => ['Kasi & Staf', 'bi-diagram-3', ['kasi_left_1', 'staff_left_1', 'kasi_left_2', 'staff_left_2', 'kasi_left_3', 'staff_left_3']],
        'sekretariat' => ['Kaur & Pendukung', 'bi-briefcase', ['kaur_right_1', 'kaur_right_2', 'kaur_right_3', 'cleaning']],
        'kewilayahan' => ['Kepala Dusun', 'bi-geo-alt', []],
    ];

    /** slot => [kode jabatan, pola nama jabatan bila kodenya berbeda/kosong]. */
    public const OTOMATIS = [
        'kades' => ['KADES', '/^((pj|plt|penjabat)\.?\s+)?(kepala desa|kades)\b/i'],
        'sekdes' => ['SEKDES', '/^((pj|plt|penjabat)\.?\s+)?(sekretaris desa|sekdes)\b/i'],
        'kaur_right_1' => ['KAUR-UMUM', '/^(kaur|kepala urusan)\s+(umum|tata usaha|tu)\b/i'],
        'kaur_right_2' => ['KAUR-KEU', '/^(kaur|kepala urusan)\s+keuangan\b/i'],
        'kaur_right_3' => ['KAUR-REN', '/^(kaur|kepala urusan)\s+perencanaan\b/i'],
        'kasi_left_1' => ['KASI-PEM', '/^(kasi|kepala seksi)\s+pemerintahan\b/i'],
        'kasi_left_2' => ['KASI-KESRA', '/^(kasi|kepala seksi)\s+(kesejahteraan|kesra)\b/i'],
        'kasi_left_3' => ['KASI-YAN', '/^(kasi|kepala seksi)\s+pelayanan\b/i'],
    ];

    /** slot staf (Kasi & cleaning service) => [kode jabatan, pola nama]. Pemegang ke-2 dst. memakai slot "<slot>_p<id perangkat>". */
    public const STAF = [
        'staff_left_1' => ['STF-PEM', '/^staff?\s+((kasi|seksi|kepala seksi)\s+)?pemerintahan\b/i'],
        'staff_left_2' => ['STF-KESRA', '/^staff?\s+((kasi|seksi|kepala seksi)\s+)?(kesejahteraan|kesra)\b/i'],
        'staff_left_3' => ['STF-YAN', '/^staff?\s+((kasi|seksi|kepala seksi)\s+)?pelayanan\b/i'],
        'cleaning' => ['CLEANING', '/^(cleaning service|petugas kebersihan)\b/i'],
    ];

    /** Kotak staf yang sedang diisi dari Perangkat Desa (bukan kolom database). */
    public bool $dariJabatan = false;

    /** Awalan slot kepala dusun: kadus_p{id perangkat}, atau kadus_j{id jabatan} bila lowong. */
    public const KADUS = 'kadus_';

    private const POLA_KADUS = '/^(kepala\s+(dusun|kewilayahan|lingkungan)|kadus)\b/i';

    /** slot => [jabatan bawaan, kunci KATEGORI]. Urutan = urutan tampil mode daftar. */
    public const SLOT = [
        'kades' => ['KEPALA DESA', 'pimpinan'],
        'bpd' => ['KETUA BPD', 'bpd'],
        'sekdes' => ['SEKRETARIS DESA', 'sekretariat'],
        'kaur_right_1' => ['KAUR TATA USAHA & UMUM', 'sekretariat'],
        'kaur_right_2' => ['KAUR KEUANGAN', 'sekretariat'],
        'kaur_right_3' => ['KAUR PERENCANAAN', 'sekretariat'],
        'kasi_left_1' => ['KASI PEMERINTAHAN', 'teknis'],
        'kasi_left_2' => ['KASI KESEJAHTERAAN', 'teknis'],
        'kasi_left_3' => ['KASI PELAYANAN', 'teknis'],
        'staff_left_1' => ['STAF KASI PEMERINTAHAN', 'staf'],
        'staff_left_2' => ['STAF KASI KESEJAHTERAAN', 'staf'],
        'staff_left_3' => ['STAF KASI PELAYANAN', 'staf'],
        'cleaning' => ['CLEANING SERVICE', 'staf'],
    ];

    /**
     * Staf Kasi yang baru diketik di form SOTK dan belum terdaftar sebagai perangkat desa
     * (ditampilkan di Info Desa → Pemerintah Desa agar bisa dilengkapi).
     *
     * @return \Illuminate\Support\Collection<int, array{nama: string, jabatan: string, jabatan_id: ?int}>
     */
    public static function stafBelumTerdaftar(): \Illuminate\Support\Collection
    {
        $terdaftar = PemerintahDesa::pluck('nama')->map(fn ($n) => mb_strtolower(trim($n)))->flip();
        $jabatan = Jabatan::whereIn('kode', array_column(self::STAF, 0))->get()->keyBy('kode');

        return static::whereIn('slot', array_keys(self::STAF))->whereNull('pemerintah_desa_id')->where('kosong', false)
            ->orderBy('slot')->get()
            ->filter(fn (self $s) => trim((string) $s->nama) !== '' && ! $terdaftar->has(mb_strtolower(trim($s->nama))))
            ->map(fn (self $s) => [
                'nama' => trim($s->nama),
                'jabatan' => $jabatan->get(self::STAF[$s->slot][0])?->nama ?? $s->jabatan,
                'jabatan_id' => $jabatan->get(self::STAF[$s->slot][0])?->id,
            ])->values();
    }

    public function perangkat(): BelongsTo
    {
        return $this->belongsTo(PemerintahDesa::class, 'pemerintah_desa_id');
    }

    /**
     * Semua kotak bagan (keyed by slot): slot tetap urut SLOT, lalu kepala dusun. Hanya membaca;
     * slot yang belum ada barisnya = model baru yang belum disimpan.
     *
     * @return Collection<string, self>
     */
    public static function semua(): Collection
    {
        $baris = static::with('perangkat')->get();
        $ada = $baris->keyBy('slot');
        $aktif = PemerintahDesa::aktif()->urut(null, null)->get()->groupBy('jabatan_id');
        // Jabatan nonaktif tetap ikut selama masih ada perangkat aktif yang memegangnya
        $jabatan = Jabatan::query()->urut(null, null)->get()
            ->filter(fn (Jabatan $j) => $j->isAktif() || $aktif->has($j->id))->values();
        $hasil = new Collection;
        $milikPerangkat = $baris->filter(fn (self $s) => $s->pemerintah_desa_id)->keyBy('slot');
        $cocokkan = fn (string $kode, string $pola) => $jabatan->filter(fn (Jabatan $j) => strcasecmp((string) $j->kode, $kode) === 0)
            ->concat($jabatan->filter(fn (Jabatan $j) => preg_match($pola, trim($j->nama))))->unique('id')->values();

        foreach (self::SLOT as $slot => [$bawaan, $kat]) {
            $s = $ada->get($slot) ?? new static(['slot' => $slot, 'jabatan' => $bawaan, 'kategori' => self::KATEGORI[$kat], 'kosong' => true]);
            if (isset(self::OTOMATIS[$slot])) {
                [$kode, $pola] = self::OTOMATIS[$slot];
                $cocok = $cocokkan($kode, $pola);
                $j = $cocok->first(fn (Jabatan $j) => $aktif->has($j->id)) ?? $cocok->first();
                $s->isiDariPerangkat($j ? $aktif->get($j->id)?->first() : null, $j?->nama ?? $bawaan);
            } elseif (isset(self::STAF[$slot]) && ($staf = $cocokkan(...self::STAF[$slot])
                ->flatMap(fn (Jabatan $j) => ($aktif->get($j->id) ?? collect())->map(fn ($p) => [$p, $j->nama])))->isNotEmpty()) {
                foreach ($staf as $i => [$p, $namaJabatan]) {
                    $kotak = $s;
                    if ($i > 0) {
                        $kunci = $slot.'_p'.$p->id;
                        $kotak = $milikPerangkat->get($kunci) ?? new static;
                        $kotak->fill(['slot' => $kunci, 'kategori' => self::KATEGORI[$kat]]);
                    }
                    $kotak->dariJabatan = true;
                    $hasil[$kotak->slot] = $kotak->isiDariPerangkat($p, $namaJabatan);
                }

                continue;
            } elseif ($s->pemerintah_desa_id) {
                $s->perangkat?->isAktif()
                    ? $s->fill(['nama' => $s->perangkat->nama_lengkap, 'nipd' => $s->perangkat->nipd])
                    : $s->fill(['kosong' => true]);
            }
            $hasil[$slot] = $s;
        }

        // Satu kotak per kepala dusun aktif; jabatan kepala dusun tanpa pemegang tampil lowong
        $tambahan = $baris->filter(fn (self $s) => $s->isKadus() && $s->pemerintah_desa_id)->keyBy('pemerintah_desa_id');
        $kadus = $jabatan->filter(fn (Jabatan $j) => stripos((string) $j->kode, 'KADUS') === 0 || preg_match(self::POLA_KADUS, trim($j->nama)));
        foreach ($kadus as $j) {
            foreach ($aktif->get($j->id) ?? [null] as $p) {
                $slot = self::KADUS.($p ? 'p'.$p->id : 'j'.$j->id);
                $s = ($p ? $tambahan->get($p->id) : null) ?? new static;
                $s->fill(['slot' => $slot, 'kategori' => self::KATEGORI['kewilayahan']]);
                $hasil[$slot] = $s->isiDariPerangkat($p, $j->nama);
            }
        }

        return $hasil;
    }

    /** Isi kotak otomatis dari pemegang jabatannya (null = lowong). Belum disimpan. */
    private function isiDariPerangkat(?PemerintahDesa $p, string $jabatan): static
    {
        // No. HP & foto khusus bagan milik pemegang lama tidak ikut ke pemegang baru
        if (! $p || (int) $this->pemerintah_desa_id !== $p->id) {
            $this->fill(['hp' => null, 'foto' => null]);
        }

        return $this->fill([
            'jabatan' => mb_strtoupper($jabatan), 'nama' => $p?->nama_lengkap, 'nipd' => $p?->nipd,
            'kosong' => ! $p, 'pemerintah_desa_id' => $p?->id,
        ])->setRelation('perangkat', $p);
    }

    public function isKadus(): bool
    {
        return str_starts_with((string) $this->slot, self::KADUS);
    }

    /** Isinya dari Perangkat Desa (tidak diketik di form SOTK)? */
    public function isOtomatis(): bool
    {
        return isset(self::OTOMATIS[$this->slot]) || $this->isKadus() || $this->dariJabatan;
    }

    /** Kotak staf pendukung (staf Kasi & cleaning service). */
    public function isStaf(): bool
    {
        return str_starts_with((string) $this->slot, 'staff_') || str_starts_with((string) $this->slot, 'cleaning');
    }

    /** Staf yang lowong tidak digambar di bagan; kotak struktural lowong tetap tampil. */
    public function isTersembunyi(): bool
    {
        return $this->isStaf() && $this->isLowong();
    }

    /**
     * Susunan kartu kepala dusun: baris berisi maks. 6 (3 kiri + 3 kanan). Kiri & kanan selalu sama
     * banyak; sisa ganjil di baris terakhir diletakkan di tengah, tepat di garis poros.
     *
     * @return list<array{kiri: list<self>, tengah: ?self, kanan: list<self>}>
     */
    public static function barisKadus(iterable $slot): array
    {
        return collect($slot)->filter(fn (self $s) => $s->isKadus())->values()->chunk(6)->map(function ($b) {
            $b = $b->values();
            $sisi = intdiv($b->count(), 2);

            return [
                'kiri' => $b->take($sisi)->all(),
                'tengah' => $b->count() % 2 ? $b[$sisi] : null,
                'kanan' => $b->take(-$sisi ?: 0)->values()->all(),
            ];
        })->values()->all();
    }

    /** Lowong = ditandai kosong ATAU belum ada nama. */
    public function isLowong(): bool
    {
        return $this->kosong || trim((string) $this->nama) === '';
    }

    public function getNamaTampilAttribute(): string
    {
        return $this->isLowong() ? '(LOWONG)' : mb_strtoupper(trim($this->nama));
    }

    /** "IRVANDY L. BONGGALOTONG, S.T." → "IB" (kata pertama & terakhir sebelum koma). */
    public function getInisialAttribute(): string
    {
        if ($this->isLowong()) {
            return '?';
        }
        $kata = collect(preg_split('/\s+/', trim(explode(',', $this->nama)[0])))
            ->map(fn ($k) => preg_replace('/[^\pL]/u', '', $k))->filter()->values();
        if ($kata->isEmpty()) {
            return '?';
        }

        return mb_strtoupper(mb_substr($kata->first(), 0, 1).($kata->count() > 1 ? mb_substr($kata->last(), 0, 1) : ''));
    }

    /** Foto slot → foto perangkat tertaut → avatar inisial (navy + emas). */
    public function getFotoUrlAttribute(): string
    {
        foreach ([$this->foto, $this->perangkat?->foto] as $path) {
            if ($path && Storage::disk('public')->exists($path)) {
                return Storage::disk('public')->url($path);
            }
        }

        return "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='160' height='200'><rect width='160' height='200' fill='%231e3a5f'/><text x='50%' y='52%' font-family='Inter,Arial,sans-serif' font-size='54' font-weight='700' fill='%23fbbf24' text-anchor='middle' dominant-baseline='middle'>"
            .e($this->inisial).'</text></svg>';
    }

    public function getPunyaFotoAttribute(): bool
    {
        return (bool) ($this->foto && Storage::disk('public')->exists($this->foto));
    }

    /** Nomor WhatsApp internasional: "0852-2105-0953" → "6285221050953". */
    public function getNomorWaAttribute(): ?string
    {
        $d = preg_replace('/\D/', '', (string) $this->hp);
        if ($d === '') {
            return null;
        }
        if (str_starts_with($d, '0')) {
            $d = '62'.substr($d, 1);
        } elseif (str_starts_with($d, '8')) {
            $d = '62'.$d;
        }

        return $d;
    }

    /** Data ringkas untuk modal detail (JSON di atribut data-*). */
    public function dataDetail(): array
    {
        return [
            'slot' => $this->slot,
            'jabatan' => mb_strtoupper($this->jabatan),
            'nama' => $this->nama_tampil,
            'nipd' => $this->isLowong() ? null : $this->nipd,
            'hp' => $this->isLowong() ? null : $this->hp,
            'wa' => $this->isLowong() ? null : $this->nomor_wa,
            'foto' => $this->foto_url,
            'kategori' => $this->kategori,
        ];
    }
}
