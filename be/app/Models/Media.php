<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Berkas gambar di Media Library. Satu berkas bisa dipakai banyak tempat
 * (sampul artikel, gambar di isi artikel/halaman, gambar hero) — karena itu
 * file milik media TIDAK ikut terhapus saat artikel dihapus, dan media yang
 * masih dipakai tidak bisa dihapus.
 */
class Media extends Model
{
    protected $table = 'media';

    protected $guarded = ['id'];

    protected $casts = ['ukuran' => 'integer', 'lebar' => 'integer', 'tinggi' => 'integer'];

    public const FOLDER = ['Gambar', 'PDF'];

    /** Pilihan folder saat mengunggah: gambar → Gambar, PDF → PDF (lihat simpanUnggahan). */
    public const FOLDER_OTOMATIS = 'Otomatis';

    public const MIME = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    public const MIME_PDF = ['pdf'];

    public const MIME_SEMUA = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'];

    public const MAKS_KB = 4096;

    /** Batas unggah PDF: Media Library, JDIH, dan surat bertanda tangan. */
    public const MAKS_PDF_KB = 2048;

    public function isPdf(): bool
    {
        return $this->mime === 'application/pdf' || str_ends_with(strtolower((string) $this->path), '.pdf');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Simpan berkas unggahan ke disk public (media/TAHUN/BULAN) + catat di pustaka. */
    public static function simpanUnggahan(UploadedFile $file, string $folder = 'Gambar', ?int $userId = null, ?string $judul = null): self
    {
        $path = $file->store('media/'.now()->format('Y/m'), 'public');
        $mime = (string) $file->getMimeType();
        $isPdf = $mime === 'application/pdf' || strtolower($file->getClientOriginalExtension()) === 'pdf';
        $dimensi = $isPdf ? [null, null] : (@getimagesize($file->getRealPath()) ?: [null, null]);
        $asli = $file->getClientOriginalName();
        $folderBawaan = $isPdf ? 'PDF' : 'Gambar';

        return static::create([
            'judul' => Str::limit($judul ?: Str::headline(pathinfo($asli, PATHINFO_FILENAME)), 150, ''),
            'folder' => in_array($folder, self::FOLDER, true) ? $folder : $folderBawaan,
            'path' => $path,
            'nama_file' => Str::limit($asli, 200, ''),
            'mime' => $isPdf ? 'application/pdf' : $mime,
            'ukuran' => (int) $file->getSize(),
            'lebar' => $dimensi[0] ?: null,
            'tinggi' => $dimensi[1] ?: null,
            'user_id' => $userId,
        ]);
    }

    /** Ganti isi berkas (hasil editor); semua tautan ke path lama dialihkan ke path baru. */
    public function timpaBerkas(UploadedFile $file, string $judul): void
    {
        $lama = $this->path;
        $baru = $file->store('media/'.now()->format('Y/m'), 'public');
        $dimensi = @getimagesize($file->getRealPath()) ?: [null, null];

        DB::transaction(function () use ($lama, $baru, $file, $judul, $dimensi) {
            $this->update([
                'judul' => $judul, 'path' => $baru, 'mime' => (string) $file->getMimeType(),
                'ukuran' => (int) $file->getSize(), 'lebar' => $dimensi[0] ?: null, 'tinggi' => $dimensi[1] ?: null,
            ]);
            static::alihkanTautan($lama, $baru);
        });
        Storage::disk('public')->delete($lama);
    }

    /** Ganti path lama → baru di sampul & isi artikel, isi halaman statis, gambar hero, foto pembangunan & peta. */
    public static function alihkanTautan(string $lama, string $baru): void
    {
        Artikel::where('gambar', $lama)->update(['gambar' => $baru]);
        Lembaga::where('logo', $lama)->update(['logo' => $baru]);
        foreach ([Pembangunan::class, PembangunanDokumentasi::class, PetaObjek::class] as $kelas) {
            $kelas::where('foto', $lama)->update(['foto' => $baru]);
        }
        foreach ([Artikel::class, HalamanStatis::class] as $kelas) {
            $kelas::where('isi', 'like', '%'.$lama.'%')->get(['id', 'isi'])->each(
                fn ($m) => $kelas::whereKey($m->id)->update(['isi' => str_replace($lama, $baru, $m->isi)])
            );
        }
        PerpustakaanBuku::where('file_pdf', $lama)->update(['file_pdf' => $baru]);
        PerpustakaanBuku::where('sampul', $lama)->update(['sampul' => $baru]);
        $web = PengaturanWeb::query()->where('gambar_hero', $lama)->first();
        $web?->update(['gambar_hero' => $baru]);
        WebSection::alihkanGambarUmkm($lama, $baru);
    }

    /** true bila path milik Media Library (file tidak boleh dihapus oleh pemakainya). */
    public static function milikPustaka(?string $path): bool
    {
        return $path !== null && $path !== '' && static::where('path', $path)->exists();
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when(trim((string) ($in['q'] ?? '')) !== '', function ($x) use ($in) {
                $s = '%'.trim($in['q']).'%';
                $x->where(fn ($w) => $w->where('judul', 'like', $s)->orWhere('nama_file', 'like', $s)->orWhere('alt', 'like', $s));
            })
            ->when(in_array($in['folder'] ?? null, self::FOLDER, true), fn ($x) => $x->where('folder', $in['folder']))
            ->when(($in['jenis'] ?? null) === 'gambar', fn ($x) => $x->where('mime', 'like', 'image/%'))
            ->when(($in['jenis'] ?? null) === 'pdf', fn ($x) => $x->where('mime', 'application/pdf'));
    }

    /** URL absolut (pratinjau admin). */
    public function getUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->path);
    }

    /** URL relatif ke domain ("/storage/…") untuk disisipkan di isi konten — tahan ganti domain. */
    public function getUrlRelatifAttribute(): string
    {
        return parse_url(asset('storage/'.$this->path), PHP_URL_PATH) ?: '/storage/'.$this->path;
    }

    public function getUkuranLabelAttribute(): string
    {
        $b = $this->ukuran;

        return $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.').' MB' : max(1, (int) round($b / 1024)).' KB';
    }

    public function getDimensiAttribute(): ?string
    {
        return $this->lebar && $this->tinggi ? "{$this->lebar}×{$this->tinggi}" : null;
    }

    /**
     * Tempat media ini dipakai: sampul artikel, isi artikel, isi halaman statis, gambar hero.
     *
     * @return list<string>
     */
    public function pemakaian(): array
    {
        $hasil = [];
        foreach (Artikel::where('gambar', $this->path)->pluck('judul') as $j) {
            $hasil[] = "Sampul artikel \"{$j}\"";
        }
        foreach (Artikel::where('isi', 'like', '%'.$this->path.'%')->pluck('judul') as $j) {
            $hasil[] = "Isi artikel \"{$j}\"";
        }
        foreach (HalamanStatis::where('isi', 'like', '%'.$this->path.'%')->pluck('judul') as $j) {
            $hasil[] = "Halaman \"{$j}\"";
        }
        if (Schema::hasTable('pengaturan_web') && PengaturanWeb::query()->where('gambar_hero', $this->path)->exists()) {
            $hasil[] = 'Gambar hero beranda';
        }
        foreach (WebSection::produkUmkm() as $p) {
            if (($p['gambar'] ?? null) === $this->path) {
                $hasil[] = "Produk UMKM \"{$p['nama']}\"";
            }
        }
        if (Schema::hasTable('perpustakaan_buku')) {
            foreach (PerpustakaanBuku::where('file_pdf', $this->path)->orWhere('sampul', $this->path)->pluck('judul') as $j) {
                $hasil[] = "Buku perpustakaan \"{$j}\"";
            }
        }
        if (Schema::hasTable('jdih_dokumen')) {
            foreach (JdihDokumen::where('file_pdf', $this->path)->pluck('judul') as $j) {
                $hasil[] = "Dokumen JDIH \"{$j}\"";
            }
        }

        return $hasil;
    }

    /** Data ringkas untuk pemilih media (JSON). */
    public function untukPemilih(): array
    {
        return [
            'id' => $this->id, 'judul' => $this->judul, 'alt' => $this->alt ?: $this->judul,
            'folder' => $this->folder, 'path' => $this->path, 'url' => $this->url, 'url_relatif' => $this->url_relatif,
            'ukuran' => $this->ukuran_label, 'dimensi' => $this->dimensi,
            'is_pdf' => $this->isPdf(), 'mime' => $this->mime,
            'nama_file' => $this->nama_file, 'tanggal' => $this->created_at?->translatedFormat('d M Y'),
        ];
    }

    /** @return array{total:int, ukuran:string, per_folder: array<string,int>} */
    public static function stats(): array
    {
        $b = (int) static::sum('ukuran');

        return [
            'total' => static::count(),
            'ukuran' => $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.').' MB' : (int) round($b / 1024).' KB',
            'per_folder' => static::selectRaw('folder, count(*) as n')->groupBy('folder')->pluck('n', 'folder')
                ->map(fn ($n) => (int) $n)->all(),
        ];
    }
}
