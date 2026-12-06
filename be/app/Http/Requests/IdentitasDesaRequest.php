<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IdentitasDesaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_desa' => ['required', 'string', 'max:100'],
            'kode_desa' => ['required', 'regex:/^[0-9.]{4,20}$/'],
            'jenis' => ['required', Rule::in(['Desa', 'Kelurahan'])],
            'nama_kecamatan' => ['nullable', 'string', 'max:100'],
            'kode_kecamatan' => ['nullable', 'regex:/^[0-9.]{2,20}$/'],
            'nama_kabupaten' => ['nullable', 'string', 'max:100'],
            'kode_kabupaten' => ['nullable', 'regex:/^[0-9.]{2,20}$/'],
            'nama_provinsi' => ['nullable', 'string', 'max:100'],
            'kode_provinsi' => ['nullable', 'regex:/^[0-9]{2,10}$/'],
            'kode_pos' => ['nullable', 'digits:5'],

            'alamat_kantor' => ['nullable', 'string', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'website' => ['nullable', 'url', 'max:150'],

            'nama_kepala_desa' => ['nullable', 'string', 'max:150'],
            'nip_kepala_desa' => ['nullable', 'string', 'max:30'],
            'nama_sekretaris' => ['nullable', 'string', 'max:150'],
            'nip_sekretaris' => ['nullable', 'string', 'max:30'],

            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'luas_wilayah' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'logo' => ['nullable', 'image', 'max:2048'], // PNG/JPG, maks. 2 MB (hint FE)
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_desa' => 'nama desa',
            'kode_desa' => 'kode desa',
            'kode_kecamatan' => 'kode kecamatan',
            'kode_kabupaten' => 'kode kabupaten',
            'kode_provinsi' => 'kode provinsi',
            'kode_pos' => 'kode pos',
            'nip_kepala_desa' => 'NIP kepala desa',
            'nip_sekretaris' => 'NIP sekretaris',
            'luas_wilayah' => 'luas wilayah',
        ];
    }

    public function messages(): array
    {
        return [
            'regex' => ':Attribute hanya boleh berisi angka (dan titik).',
        ];
    }
}
