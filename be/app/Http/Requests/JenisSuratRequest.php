<?php

namespace App\Http\Requests;

use App\Models\JenisSurat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Data meta jenis surat (modal Tambah/Ubah). Template disimpan terpisah. */
class JenisSuratRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** "-" dari dropdown masa berlaku = tidak ada. */
    protected function prepareForValidation(): void
    {
        if ($this->input('masa_berlaku') === '-') {
            $this->merge(['masa_berlaku' => null]);
        }
    }

    public function rules(): array
    {
        $jenis = $this->route('jenisSurat');

        return [
            'nama' => ['required', 'string', 'max:150', Rule::unique('jenis_surat', 'nama')->ignore($jenis)],
            'kode_klasifikasi' => ['required', 'string', 'max:30'],
            'kategori_surat_id' => ['nullable', 'integer', Rule::exists('kategori_surat', 'id')],
            'masa_berlaku' => ['nullable', Rule::in(JenisSurat::MASA_BERLAKU)],
            'lampiran' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['Aktif', 'Nonaktif'])],
            'boleh_non_warga' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama surat',
            'kode_klasifikasi' => 'kode / klasifikasi',
            'kategori_surat_id' => 'kategori surat',
            'masa_berlaku' => 'masa berlaku',
        ];
    }

    /** Data siap simpan ke kolom tabel. */
    public function dataJenis(): array
    {
        $v = $this->validated();

        return [
            'nama' => $v['nama'],
            'kode_klasifikasi' => $v['kode_klasifikasi'],
            'kategori_surat_id' => $v['kategori_surat_id'] ?? null,
            'masa_berlaku' => $v['masa_berlaku'] ?? null,
            'lampiran' => JenisSurat::parseLampiran($v['lampiran'] ?? null) ?: null,
            'aktif' => $v['status'] === 'Aktif',
            'boleh_non_warga' => $this->boolean('boleh_non_warga'),
        ];
    }
}
