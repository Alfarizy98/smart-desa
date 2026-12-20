<?php

namespace App\Http\Requests;

use App\Models\Artikel;
use App\Support\HtmlBersih;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ArtikelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function artikel(): ?Artikel
    {
        $a = $this->route('artikel');

        return $a instanceof Artikel ? $a : null;
    }

    protected function prepareForValidation(): void
    {
        $rapi = ['utama' => $this->boolean('utama'), 'hapus_gambar' => $this->boolean('hapus_gambar')];
        if ($this->filled('judul')) {
            $rapi['judul'] = preg_replace('/\s+/', ' ', trim((string) $this->input('judul')));
        }
        // Slug kosong → dari judul; selalu dinormalkan (huruf kecil + tanda hubung)
        $rapi['slug'] = Str::slug((string) ($this->filled('slug') ? $this->input('slug') : $this->input('judul')));
        $this->merge($rapi);
    }

    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:220', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('artikel', 'slug')->ignore($this->artikel()?->id)],
            'kategori_id' => ['required', 'integer', Rule::exists('artikel_kategori', 'id')],
            'penulis' => ['nullable', 'string', 'max:100'],
            'tanggal_terbit' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['required', Rule::in(Artikel::STATUS)],
            'utama' => ['boolean'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_gambar' => ['boolean'],
            'gambar_media' => ['nullable', 'integer', 'exists:media,id'],
            'ringkasan' => ['nullable', 'string', 'max:300'],
            'isi' => ['required', 'string', 'max:500000', function (string $a, mixed $v, Closure $fail) {
                if (HtmlBersih::teks(HtmlBersih::bersihkan((string) $v)) === '' && ! str_contains((string) $v, '<img')) {
                    $fail('Isi artikel wajib diisi.');
                }
            }],
        ];
    }

    public function attributes(): array
    {
        return [
            'judul' => 'judul artikel',
            'slug' => 'slug (URL)',
            'kategori_id' => 'kategori',
            'tanggal_terbit' => 'tanggal terbit',
            'gambar' => 'gambar sampul',
            'isi' => 'isi artikel',
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex' => 'Slug hanya huruf kecil, angka, dan tanda hubung.',
            'slug.unique' => 'Slug ":input" sudah dipakai artikel lain. Ubah judul atau slug.',
            'gambar.max' => 'Ukuran gambar sampul maksimal 2 MB.',
        ];
    }
}
