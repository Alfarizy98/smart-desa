<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyaratSuratRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['kode' => strtoupper(trim((string) $this->input('kode')))]);
    }

    public function rules(): array
    {
        $id = $this->route('syaratSurat')?->id;

        return [
            'nama' => ['required', 'string', 'max:150'],
            'kode' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9.\-]+$/', Rule::unique('syarat_surat', 'kode')->ignore($id)],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'wajib' => ['required', 'boolean'],
            'status' => ['required', Rule::in(['Aktif', 'Nonaktif'])],
            'jenis_surat' => ['nullable', 'array'],
            'jenis_surat.*' => ['integer', Rule::exists('jenis_surat', 'id')],
        ];
    }

    public function attributes(): array
    {
        return ['nama' => 'nama persyaratan', 'jenis_surat' => 'jenis surat', 'wajib' => 'sifat'];
    }

    public function messages(): array
    {
        return ['kode.regex' => 'Kode hanya boleh huruf, angka, titik, dan tanda minus (mis. PS-09).'];
    }

    /** @return array{0: array, 1: int[]} [atribut, id jenis surat] */
    public function dataSyarat(): array
    {
        $v = $this->validated();

        return [[
            'nama' => $v['nama'],
            'kode' => $v['kode'],
            'keterangan' => $v['keterangan'] ?? null,
            'wajib' => (bool) $v['wajib'],
            'aktif' => $v['status'] === 'Aktif',
        ], array_map('intval', $v['jenis_surat'] ?? [])];
    }
}
