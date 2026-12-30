<?php

namespace App\Http\Requests;

use App\Models\Media;
use App\Models\PerpustakaanBuku;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PerpustakaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'judul' => preg_replace('/\s+/', ' ', trim((string) $this->input('judul'))),
            'hapus_sampul' => $this->boolean('hapus_sampul'),
        ]);
    }

    public function rules(): array
    {
        $baru = ! $this->route('perpustakaan');

        return [
            'judul' => ['required', 'string', 'max:200'],
            'penulis' => ['nullable', 'string', 'max:150'],
            'penerbit' => ['nullable', 'string', 'max:150'],
            'tahun' => ['nullable', 'integer', 'between:1800,'.(now()->year + 1)],
            'isbn' => ['nullable', 'string', 'max:20', 'regex:/^[0-9\-\sXx]+$/'],
            'kategori' => ['required', Rule::in(PerpustakaanBuku::KATEGORI)],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(PerpustakaanBuku::STATUS)],
            'file_media' => [$baru ? 'required' : 'nullable', 'integer', Rule::exists('media', 'id'), function (string $a, mixed $v, Closure $fail) {
                if ($v && ! Media::find($v)?->isPdf()) {
                    $fail('Berkas dari Media & Library harus berupa PDF.');
                }
            }],
            'sampul_media' => ['nullable', 'integer', Rule::exists('media', 'id')->where(fn ($q) => $q->where('mime', 'like', 'image/%'))],
            'hapus_sampul' => ['boolean'],
        ];
    }

    public function dataBuku(): array
    {
        return collect($this->validated())->except(['file_media', 'sampul_media', 'hapus_sampul'])
            ->map(fn ($v) => $v === '' ? null : $v)->all();
    }

    public function attributes(): array
    {
        return ['judul' => 'judul buku', 'file_media' => 'berkas PDF', 'isbn' => 'ISBN', 'tahun' => 'tahun terbit'];
    }

    public function messages(): array
    {
        return [
            'file_media.required' => 'Pilih berkas PDF dari Media & Library.',
            'isbn.regex' => 'ISBN hanya boleh angka, tanda hubung, dan X.',
        ];
    }
}
