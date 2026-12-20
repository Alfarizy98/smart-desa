<?php

namespace App\Http\Requests;

use App\Models\ArtikelKategori;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ArtikelKategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function kategori(): ?ArtikelKategori
    {
        $k = $this->route('kategori');

        return $k instanceof ArtikelKategori ? $k : null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama' => preg_replace('/\s+/', ' ', trim((string) $this->input('nama'))),
            'slug' => Str::slug((string) ($this->filled('slug') ? $this->input('slug') : $this->input('nama'))),
            'warna' => strtolower(trim((string) $this->input('warna', '#198754'))),
        ]);
    }

    public function rules(): array
    {
        $id = $this->kategori()?->id;

        return [
            'nama' => ['required', 'string', 'max:80', Rule::unique('artikel_kategori', 'nama')->ignore($id)],
            'slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('artikel_kategori', 'slug')->ignore($id)],
            'warna' => ['required', 'regex:/^#[0-9a-f]{6}$/'],
            'status' => ['required', Rule::in(ArtikelKategori::STATUS)],
            'deskripsi' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['nama' => 'nama kategori', 'slug' => 'slug (URL)', 'warna' => 'warna label'];
    }

    public function messages(): array
    {
        return [
            'slug.regex' => 'Slug hanya huruf kecil, angka, dan tanda hubung.',
            'warna.regex' => 'Warna label harus kode heksadesimal, mis. #198754.',
        ];
    }
}
