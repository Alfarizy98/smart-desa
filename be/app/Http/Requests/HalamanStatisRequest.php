<?php

namespace App\Http\Requests;

use App\Models\ArtikelKategori;
use App\Models\HalamanStatis;
use App\Support\HtmlBersih;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class HalamanStatisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function halaman(): ?HalamanStatis
    {
        $h = $this->route('halaman');

        return $h instanceof HalamanStatis ? $h : null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'judul' => preg_replace('/\s+/', ' ', trim((string) $this->input('judul'))),
            'slug' => Str::slug((string) ($this->filled('slug') ? $this->input('slug') : $this->input('judul'))),
            'tipe_tautan' => (string) ($this->input('tipe_tautan') ?: HalamanStatis::KONTEN),
            'url_luar' => trim((string) $this->input('url_luar')) ?: null,
            'buka_tab_baru' => $this->boolean('buka_tab_baru'),
        ]);
    }

    public function rules(): array
    {
        $tipe = (string) $this->input('tipe_tautan');

        return [
            'judul' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:170', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('halaman_statis', 'slug')->ignore($this->halaman()?->id)],
            'tipe_tautan' => ['required', Rule::in(HalamanStatis::TIPE)],
            'kategori_id' => [Rule::requiredIf($tipe === HalamanStatis::KATEGORI), 'nullable', 'integer', Rule::exists('artikel_kategori', 'id')],
            'url_luar' => [Rule::requiredIf($tipe === HalamanStatis::LUAR), 'nullable', 'string', 'max:255', 'regex:#^https?://[^\s]+$#i'],
            'buka_tab_baru' => ['boolean'],
            'status' => ['required', Rule::in(HalamanStatis::STATUS)],
            'ringkasan' => ['nullable', 'string', 'max:300'],
            'isi' => [
                Rule::requiredIf($tipe === HalamanStatis::KONTEN),
                'nullable',
                'string',
                'max:500000',
                function (string $a, mixed $v, Closure $fail) use ($tipe) {
                    if ($tipe !== HalamanStatis::KONTEN) {
                        return;
                    }
                    if (HtmlBersih::teks(HtmlBersih::bersihkan((string) $v)) === '' && ! str_contains((string) $v, '<img')) {
                        $fail('Isi halaman wajib diisi.');
                    }
                },
            ],
        ];
    }

    /** Data siap simpan: target diturunkan dari tipe_tautan. */
    public function dataHalaman(): array
    {
        $d = $this->validated();
        $tipe = $d['tipe_tautan'];

        $target = match ($tipe) {
            HalamanStatis::BERANDA => '/',
            HalamanStatis::KATEGORI => '/kategori/'.ArtikelKategori::findOrFail($d['kategori_id'])->slug,
            HalamanStatis::JDIH => '/jdih',
            HalamanStatis::SOTK => '/sotk',
            HalamanStatis::LUAR => $d['url_luar'],
            default => null,
        };

        $isi = $tipe === HalamanStatis::KONTEN
            ? HtmlBersih::bersihkan((string) ($d['isi'] ?? ''))
            : (($d['isi'] ?? null) ? HtmlBersih::bersihkan((string) $d['isi']) : null);

        return [
            'judul' => $d['judul'],
            'slug' => $d['slug'],
            'tipe_tautan' => $tipe,
            'target' => $target,
            'buka_tab_baru' => $tipe === HalamanStatis::LUAR && (bool) ($d['buka_tab_baru'] ?? false),
            'status' => $d['status'],
            'ringkasan' => ($d['ringkasan'] ?? null) ?: null,
            'isi' => $isi,
        ];
    }

    public function attributes(): array
    {
        return [
            'judul' => 'judul halaman',
            'slug' => 'slug (URL)',
            'tipe_tautan' => 'tipe halaman / tautan',
            'kategori_id' => 'kategori artikel',
            'url_luar' => 'URL tautan luar',
            'isi' => 'isi halaman',
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex' => 'Slug hanya huruf kecil, angka, dan tanda hubung.',
            'slug.unique' => 'Slug ":input" sudah dipakai halaman lain.',
            'url_luar.regex' => 'URL tautan luar harus diawali http:// atau https://.',
        ];
    }
}
