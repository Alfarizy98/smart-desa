<?php

namespace Database\Seeders;

use App\Models\Artikel;
use App\Models\ArtikelKategori;
use App\Models\HalamanStatis;
use App\Models\PengaturanWeb;
use App\Models\User;
use App\Models\WebMenu;
use App\Support\HtmlBersih;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Modul Aplikasi Web dari JSON FE: artikel-kategori → artikel → halaman-statis → web-menu,
 * plus baris standar pengaturan_web. Idempoten (kunci: slug / judul+induk).
 *
 * - artikel.kategori (nama) → kategori_id; `gambar` hanya dipakai bila filenya ada di disk public.
 * - web-menu.induk_id merujuk id JSON → dipetakan ke id DB pada lintasan kedua.
 */
class AplikasiWebSeeder extends Seeder
{
    private function json(string $nama): array
    {
        return json_decode(file_get_contents(database_path("seeders/data/{$nama}.json")), true);
    }

    public function run(): void
    {
        $kategoriId = [];
        foreach ($this->json('artikel-kategori') as $k) {
            $kategoriId[$k['nama']] = ArtikelKategori::updateOrCreate(['slug' => $k['slug']], [
                'nama' => $k['nama'],
                'warna' => strtolower($k['warna']),
                'deskripsi' => $k['deskripsi'] ?: null,
                'status' => $k['status'],
            ])->id;
        }

        $penggunaId = User::pluck('id', 'name');
        foreach ($this->json('artikel') as $a) {
            $gambar = $a['gambar'] ? 'artikel/'.$a['gambar'] : null;
            Artikel::updateOrCreate(['slug' => $a['slug']], [
                'kategori_id' => $kategoriId[$a['kategori']],
                'judul' => $a['judul'],
                'gambar' => $gambar && Storage::disk('public')->exists($gambar) ? $gambar : null,
                'ringkasan' => $a['ringkasan'] ?: null,
                'isi' => HtmlBersih::bersihkan($a['isi']),
                'status' => $a['status'],
                'utama' => (bool) $a['utama'],
                'penulis' => $a['penulis'] ?: null,
                'user_id' => $penggunaId[$a['penulis']] ?? null,
                'tanggal_terbit' => $a['tanggal_terbit'] ?: null,
                'dilihat' => (int) $a['dilihat'],
            ]);
        }

        foreach ($this->json('halaman-statis') as $h) {
            HalamanStatis::updateOrCreate(['slug' => $h['slug']], [
                'judul' => $h['judul'],
                'ringkasan' => $h['ringkasan'] ?: null,
                'isi' => HtmlBersih::bersihkan($h['isi']),
                'status' => $h['status'],
            ]);
        }

        $menu = $this->json('web-menu');
        $menuId = [];
        foreach ($menu as $m) {
            $menuId[$m['id']] = WebMenu::updateOrCreate(['judul' => $m['judul'], 'target' => $m['target']], [
                'tipe_tautan' => $m['tipe_tautan'],
                'urutan' => $m['urutan'],
                'buka_tab_baru' => (bool) $m['buka_tab_baru'],
                'status' => $m['status'],
            ])->id;
        }
        foreach ($menu as $m) {
            WebMenu::whereKey($menuId[$m['id']])->update(['induk_id' => $menuId[$m['induk_id']] ?? null]);
        }

        if (! PengaturanWeb::query()->exists()) {
            PengaturanWeb::create(PengaturanWeb::STANDAR + [
                'sekilas_info' => "Pelayanan administrasi kantor desa: Senin–Jumat, pukul 08.00–15.00.\nBawa KTP dan Kartu Keluarga asli saat mengurus surat di kantor desa.\nIkuti kabar terbaru desa melalui menu Berita di situs ini.",
            ]);
        }
    }
}
