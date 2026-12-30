<?php

namespace App\Http\Requests;

use App\Models\ArtikelKategori;
use App\Models\HalamanStatis;
use App\Models\WebMenu;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Field target mengikuti tipe tautan (FE: cond-group):
 *   Beranda → "/" · Halaman Statis → halaman_id · Kategori Artikel → kategori_id · Tautan Luar → url_luar
 *   · Tanpa Tautan → "#" (menu utama pembungkus dropdown).
 * Nilai `target` (path/URL) diturunkan di sini lewat targetTersusun().
 */
class WebMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function menu(): ?WebMenu
    {
        $m = $this->route('menu');

        return $m instanceof WebMenu ? $m : null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'judul' => preg_replace('/\s+/', ' ', trim((string) $this->input('judul'))),
            'buka_tab_baru' => $this->boolean('buka_tab_baru'),
            'url_luar' => trim((string) $this->input('url_luar')) ?: null,
        ]);
    }

    public function rules(): array
    {
        $tipe = $this->input('tipe_tautan');
        $menu = $this->menu();

        return [
            'judul' => ['required', 'string', 'max:60'],
            'tipe_tautan' => ['required', Rule::in(WebMenu::TIPE),
                function (string $a, mixed $v, Closure $fail) {
                    if ($v === WebMenu::TANPA && $this->filled('induk_id')) {
                        $fail('Submenu harus punya tujuan; "Tanpa Tautan" hanya untuk menu utama.');
                    }
                }],
            'halaman_id' => [Rule::requiredIf($tipe === WebMenu::HALAMAN), 'nullable', 'integer', Rule::exists('halaman_statis', 'id')],
            'kategori_id' => [Rule::requiredIf($tipe === WebMenu::KATEGORI), 'nullable', 'integer', Rule::exists('artikel_kategori', 'id')],
            'url_luar' => [Rule::requiredIf($tipe === WebMenu::LUAR), 'nullable', 'string', 'max:255', 'regex:#^https?://[^\s]+$#i'],
            'induk_id' => ['nullable', 'integer', Rule::exists('web_menu', 'id')->whereNull('induk_id'),
                function (string $a, mixed $v, Closure $fail) use ($menu) {
                    if (! $menu || ! $v) {
                        return;
                    }
                    if ((int) $v === $menu->id) {
                        $fail('Menu tidak bisa menjadi induk dirinya sendiri.');
                    } elseif ($menu->anak()->exists()) {
                        $fail("Menu \"{$menu->judul}\" masih punya submenu, jadi tidak bisa dijadikan submenu.");
                    }
                }],
            'buka_tab_baru' => ['boolean'],
            'status' => ['required', Rule::in(WebMenu::STATUS)],
        ];
    }

    /** Data siap simpan: target diturunkan dari tipe. */
    public function dataMenu(): array
    {
        $d = $this->validated();
        $target = match ($d['tipe_tautan']) {
            WebMenu::BERANDA => '/',
            WebMenu::HALAMAN => HalamanStatis::findOrFail($d['halaman_id'])->path,
            WebMenu::KATEGORI => '/kategori/'.ArtikelKategori::findOrFail($d['kategori_id'])->slug,
            WebMenu::JDIH => '/jdih',
            WebMenu::PERPUSTAKAAN => '/perpustakaan',
            WebMenu::SOTK => '/sotk',
            WebMenu::UMKM => '/umkm',
            WebMenu::PEMBANGUNAN => '/pembangunan',
            WebMenu::PETA => '/peta',
            WebMenu::KEUANGAN => '/keuangan',
            WebMenu::LEMBAGA => '/lembaga',
            WebMenu::KESEHATAN => '/kesehatan',
            WebMenu::PENGADUAN => '/pengaduan',
            WebMenu::MANDIRI => '/layanan-mandiri',
            WebMenu::LUAR => $d['url_luar'],
            WebMenu::TANPA => '#',
        };

        return [
            'judul' => $d['judul'],
            'tipe_tautan' => $d['tipe_tautan'],
            'target' => $target,
            'induk_id' => $d['induk_id'] ?? null,
            'buka_tab_baru' => $d['tipe_tautan'] === WebMenu::LUAR && $d['buka_tab_baru'],
            'status' => $d['status'],
        ];
    }

    public function attributes(): array
    {
        return [
            'judul' => 'judul menu', 'tipe_tautan' => 'tipe tautan', 'halaman_id' => 'halaman statis',
            'kategori_id' => 'kategori artikel', 'url_luar' => 'URL tautan luar', 'induk_id' => 'menu induk',
        ];
    }

    public function messages(): array
    {
        return [
            'url_luar.regex' => 'URL tautan luar harus diawali http:// atau https://.',
            'induk_id.exists' => 'Menu induk harus menu utama (bukan submenu).',
        ];
    }
}
