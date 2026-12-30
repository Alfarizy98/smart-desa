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
            'file_pdf' => [$baru ? 'required_without:file_media' : 'nullable', 'file', 'mimes:pdf', 'max:'.PerpustakaanBuku::maksUnggahKb()],
            'file_media' => ['nullable', 'integer', Rule::exists('media', 'id'), function (string $a, mixed $v, Closure $fail) {
                if ($v && ! Media::find($v)?->isPdf()) {
                    $fail('Berkas dari Media & Library harus berupa PDF.');
                }
            }],
            'sampul' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'sampul_media' => ['nullable', 'integer', Rule::exists('media', 'id')->where(fn ($q) => $q->where('mime', 'like', 'image/%'))],
            'hapus_sampul' => ['boolean'],
        ];
    }

    public function dataBuku(): array
    {
        return collect($this->validated())->except(['file_pdf', 'file_media', 'sampul', 'sampul_media', 'hapus_sampul'])
            ->map(fn ($v) => $v === '' ? null : $v)->all();
    }

    public function attributes(): array
    {
        return ['judul' => 'judul buku', 'file_pdf' => 'berkas PDF', 'isbn' => 'ISBN', 'tahun' => 'tahun terbit'];
    }

    public function messages(): array
    {
        $mb = number_format(PerpustakaanBuku::maksUnggahKb() / 1024, 0, ',', '.');

        return [
            'file_pdf.required_without' => 'Unggah berkas PDF atau pilih dari Media & Library.',
            'file_pdf.max' => "Ukuran PDF maksimal {$mb} MB.",
            'file_pdf.uploaded' => "PDF gagal diunggah. Ukuran maksimal di server ini {$mb} MB.",
            'isbn.regex' => 'ISBN hanya boleh angka, tanda hubung, dan X.',
        ];
    }
}
