<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Section beranda web publik. Jenis section tetap (lihat JENIS); admin mengatur
 * aktif/urutan, judul/alis/deskripsi, dan opsi khusus per jenis (json `opsi`).
 */
class WebSection extends Model
{
    protected $table = 'web_section';

    protected $guarded = ['id'];

    protected $casts = ['aktif' => 'boolean', 'urutan' => 'integer', 'opsi' => 'array'];

    /** kunci => [nama, ikon, tint, ringkasan, judul bawaan, alis bawaan, ikon alis] */
    public const JENIS = [
        'kabar' => ['Berita & Pengumuman', 'bi-newspaper', 'tint-green', 'Slider berita utama + daftar terbaru & pengumuman', 'Berita & Pengumuman', 'Kabar Desa', 'bi-newspaper'],
        'tentang' => ['Serba Serbi Desa', 'bi-stars', 'tint-amber', 'Sambutan, kategori berita, dan ringkasan statistik penduduk', null, 'Tentang Desa', 'bi-stars'],
        'aparatur' => ['Aparatur Desa', 'bi-people', 'tint-blue', 'Foto & jabatan perangkat desa yang aktif', 'Aparatur Desa', 'Pemerintahan', 'bi-people'],
        'artikel' => ['Berita Desa (Slide)', 'bi-journal-text', 'tint-cyan', '4 kartu berita bergeser otomatis dengan pilihan kategori', 'Berita Desa', 'Artikel', 'bi-journal-text'],
        'galeri' => ['Galeri Kegiatan', 'bi-images', 'tint-purple', 'Foto dari Media Library, bisa diperbesar', 'Galeri Kegiatan', 'Dokumentasi', 'bi-camera'],
        'peta' => ['Peta & Wilayah', 'bi-geo-alt', 'tint-green', 'Peta lokasi desa + rekap dusun, RW, RT, KK, dan jiwa', 'Peta & Wilayah Desa', 'Wilayah', 'bi-geo-alt'],
        'apbdes' => ['Transparansi APBDes', 'bi-cash-coin', 'tint-amber', 'Anggaran & realisasi pendapatan dan belanja desa', 'Transparansi APBDes', 'Keuangan Desa', 'bi-cash-coin'],
        'umkm' => ['Produk UMKM', 'bi-shop', 'tint-rose', 'Etalase produk warga dengan tombol pesan WhatsApp', 'Produk UMKM Desa', 'Ekonomi Warga', 'bi-shop'],
    ];

    /** Opsi bawaan per jenis (digabung dengan yang tersimpan). */
    public const OPSI = [
        'kabar' => ['jumlah' => 5],
        'artikel' => ['jumlah' => 8],
        'galeri' => ['folder' => '', 'jumlah' => 8],
        'peta' => ['zoom' => 'sedang', 'tampil_wilayah' => true],
        'apbdes' => ['tahun' => null, 'sumber' => null, 'pendapatan' => [], 'belanja' => []],
        'umkm' => ['item' => []],
    ];

    public const ZOOM = ['dekat' => 0.006, 'sedang' => 0.014, 'jauh' => 0.035];

    public function scopeUrut(Builder $q): Builder
    {
        return $q->orderBy('urutan')->orderBy('id');
    }

    /** @return Collection<int, self> section aktif berurutan (kosong bila tabel belum ada) */
    public static function tampil(): Collection
    {
        if (! Schema::hasTable('web_section')) {
            return new Collection;
        }

        return static::query()->where('aktif', true)->whereIn('kunci', array_keys(self::JENIS))->urut()->get();
    }

    public function info(int $i): ?string
    {
        return self::JENIS[$this->kunci][$i] ?? null;
    }

    public function getNamaAttribute(): string
    {
        return $this->info(0) ?? $this->kunci;
    }

    /** Judul tampil: isian admin → bawaan jenis (Serba Serbi memakai judul sambutan Pengaturan Web). */
    public function getJudulTampilAttribute(): string
    {
        if (filled($this->judul)) {
            return $this->judul;
        }
        if ($this->kunci === 'tentang') {
            return PengaturanWeb::ambil()->judul_sambutan ?: 'Serba Serbi Desa';
        }

        return (string) $this->info(4);
    }

    public function getAlisTampilAttribute(): string
    {
        return filled($this->alis) ? $this->alis : (string) $this->info(5);
    }

    /** Opsi tersimpan digabung dengan bawaan jenis. */
    public function o(string $k, mixed $bawaan = null): mixed
    {
        return ($this->opsi ?? [])[$k] ?? self::OPSI[$this->kunci][$k] ?? $bawaan;
    }

    /** Ringkasan isi untuk daftar admin. */
    public function ringkasanIsi(): string
    {
        return match ($this->kunci) {
            'kabar', 'artikel' => $this->o('jumlah').' berita',
            'galeri' => $this->o('jumlah').' foto · '.($this->o('folder') ?: 'semua folder'),
            'peta' => 'Zoom '.$this->o('zoom').($this->o('tampil_wilayah') ? ' · rekap wilayah' : ''),
            'apbdes' => ($this->o('tahun') ? 'Tahun '.$this->o('tahun').' · ' : '').count($this->o('pendapatan')).' pendapatan, '.count($this->o('belanja')).' belanja',
            'umkm' => count($this->o('item')).' produk',
            default => $this->info(3) ?? '',
        };
    }

    /** Section yang belum punya isi: tidak dirender di web walau aktif. */
    public function perluIsi(): ?string
    {
        return match ($this->kunci) {
            'apbdes' => ! $this->o('pendapatan') && ! $this->o('belanja') ? 'Belum ada data anggaran.' : null,
            'umkm' => ! $this->o('item') ? 'Belum ada produk.' : null,
            'peta' => ! IdentitasDesa::ambil()->latitude && ! $this->o('tampil_wilayah') ? 'Koordinat desa belum diisi di Identitas Desa.' : null,
            default => null,
        };
    }

    /** Ringkasan APBDes: total anggaran/realisasi per kelompok. */
    public function rekapApbdes(): array
    {
        $jumlah = fn (string $kel, string $kol) => (float) collect($this->o($kel))->sum(fn ($r) => (float) ($r[$kol] ?? 0));
        $hasil = [];
        foreach (['pendapatan', 'belanja'] as $kel) {
            $a = $jumlah($kel, 'anggaran');
            $r = $jumlah($kel, 'realisasi');
            $hasil[$kel] = ['anggaran' => $a, 'realisasi' => $r, 'persen' => $a > 0 ? round($r / $a * 100, 1) : 0];
        }
        $hasil['selisih'] = $hasil['pendapatan']['anggaran'] - $hasil['belanja']['anggaran'];

        return $hasil;
    }

    /** Rupiah ringkas: Rp 1,25 M / Rp 850 jt / Rp 12.500 */
    public static function rupiahRingkas(float $n): string
    {
        $abs = abs($n);
        $tanda = $n < 0 ? '−' : '';
        if ($abs >= 1e12) {
            return $tanda.'Rp '.rtrim(rtrim(number_format($abs / 1e12, 2, ',', '.'), '0'), ',').' T';
        }
        if ($abs >= 1e9) {
            return $tanda.'Rp '.rtrim(rtrim(number_format($abs / 1e9, 2, ',', '.'), '0'), ',').' M';
        }
        if ($abs >= 1e6) {
            return $tanda.'Rp '.rtrim(rtrim(number_format($abs / 1e6, 1, ',', '.'), '0'), ',').' jt';
        }

        return $tanda.'Rp '.number_format($abs, 0, ',', '.');
    }

    public static function rupiah(float $n): string
    {
        return ($n < 0 ? '−' : '').'Rp '.number_format(abs($n), 0, ',', '.');
    }

    /** @return list<array<string,mixed>> produk UMKM tersimpan (untuk cek pemakaian media) */
    public static function produkUmkm(): array
    {
        if (! Schema::hasTable('web_section')) {
            return [];
        }

        return array_values((array) (static::query()->where('kunci', 'umkm')->first()?->opsi['item'] ?? []));
    }

    /** Gambar media diganti (Media Library "ganti gambar") → ikut diperbarui di produk UMKM. */
    public static function alihkanGambarUmkm(string $lama, string $baru): void
    {
        $s = Schema::hasTable('web_section') ? static::query()->where('kunci', 'umkm')->first() : null;
        if (! $s || empty($s->opsi['item'])) {
            return;
        }
        $opsi = $s->opsi;
        foreach ($opsi['item'] as &$p) {
            if (($p['gambar'] ?? null) === $lama) {
                $p['gambar'] = $baru;
            }
        }
        unset($p);
        $s->update(['opsi' => $opsi]);
    }

    /** Nomor WA → format internasional 62… (null bila kosong). */
    public static function nomorWa(?string $no): ?string
    {
        $wa = preg_replace('/\D/', '', (string) $no);
        if ($wa === '') {
            return null;
        }

        return str_starts_with($wa, '0') ? '62'.substr($wa, 1) : $wa;
    }
}
