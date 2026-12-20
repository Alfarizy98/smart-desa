<?php

namespace App\Http\Requests;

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
        ]);
    }

    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:170', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('halaman_statis', 'slug')->ignore($this->halaman()?->id)],
            'status' => ['required', Rule::in(HalamanStatis::STATUS)],
            'ringkasan' => ['nullable', 'string', 'max:300'],
            'isi' => ['required', 'string', 'max:500000', function (string $a, mixed $v, Closure $fail) {
                if (HtmlBersih::teks(HtmlBersih::bersihkan((string) $v)) === '' && ! str_contains((string) $v, '<img')) {
                    $fail('Isi halaman wajib diisi.');
                }
            }],
        ];
    }

    public function attributes(): array
    {
        return ['judul' => 'judul halaman', 'slug' => 'slug (URL)', 'isi' => 'isi halaman'];
    }

    public function messages(): array
    {
        return [
            'slug.regex' => 'Slug hanya huruf kecil, angka, dan tanda hubung.',
            'slug.unique' => 'Slug ":input" sudah dipakai halaman lain.',
        ];
    }
}
