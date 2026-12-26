<?php

namespace App\Http\Requests;

use App\Models\Lembaga;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LembagaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode' => strtoupper(trim((string) $this->input('kode'))),
            'nama' => preg_replace('/\s+/', ' ', trim((string) $this->input('nama'))),
            'hapus_logo' => $this->boolean('hapus_logo'),
        ]);
    }

    public function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9.\-]+$/', Rule::unique('lembaga', 'kode')->ignore($this->route('lembaga'))],
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::in(Lembaga::KATEGORI)],
            'no_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date', 'before_or_equal:today'],
            'alamat' => ['nullable', 'string', 'max:200'],
            'telepon' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'deskripsi' => ['nullable', 'string', 'max:3000'],
            'status' => ['required', Rule::in(Lembaga::STATUS)],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'logo_media' => ['nullable', 'integer', Rule::exists('media', 'id')->where(fn ($q) => $q->where('mime', 'like', 'image/%'))],
            'hapus_logo' => ['boolean'],
        ];
    }

    public function dataLembaga(): array
    {
        return collect($this->validated())->except(['logo', 'logo_media', 'hapus_logo'])
            ->map(fn ($v) => $v === '' ? null : $v)->all();
    }

    public function attributes(): array
    {
        return [
            'kode' => 'kode lembaga', 'nama' => 'nama lembaga', 'no_sk' => 'nomor SK pembentukan',
            'tanggal_sk' => 'tanggal SK', 'logo' => 'logo', 'logo_media' => 'logo dari Media & Library',
        ];
    }

    public function messages(): array
    {
        return [
            'kode.regex' => 'Kode hanya boleh huruf, angka, titik, dan tanda hubung.',
            'kode.unique' => 'Kode lembaga sudah dipakai.',
            'telepon.regex' => 'Nomor telepon hanya boleh angka, spasi, +, -, dan tanda kurung.',
            'tanggal_sk.before_or_equal' => 'Tanggal SK tidak boleh di masa depan.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
        ];
    }
}
