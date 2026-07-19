<?php

namespace App\Http\Requests;

use App\Models\Keluarga;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KeluargaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var Keluarga|null $keluarga */
        $keluarga = $this->route('kartu_keluarga');

        return [
            'no_kk' => ['required', 'digits:16', Rule::unique('keluarga', 'no_kk')->ignore($keluarga)],
            'tanggal_terbit' => ['nullable', 'date', 'before_or_equal:today'],
            'kelas_sosial' => ['required', Rule::in(['Prasejahtera', 'Sejahtera I', 'Sejahtera II', 'Mampu'])],
            'status' => ['required', Rule::in(['Aktif', 'Arsip'])],

            // Kepala keluarga (penduduk terdaftar)
            'nik_kepala' => ['required', 'digits:16', 'exists:penduduk,nik'],

            // Alamat
            'dusun' => ['required', Rule::exists('wilayah', 'nama')->where('level', 'dusun')],
            'rw' => ['required', 'string', 'max:5'],
            'rt' => ['required', 'string', 'max:5'],
            'alamat' => ['nullable', 'string', 'max:255'],

            // Anggota tambahan (opsional) — nik penduduk + SHDK
            'anggota' => ['nullable', 'array'],
            'anggota.*.nik' => ['nullable', 'digits:16', 'exists:penduduk,nik'],
            'anggota.*.shdk' => ['nullable', Rule::exists('referensi', 'nama')->where('kategori', 'shdk')],
        ];
    }

    public function attributes(): array
    {
        return [
            'no_kk' => 'No. KK',
            'nik_kepala' => 'NIK kepala keluarga',
            'kelas_sosial' => 'kelas sosial',
        ];
    }
}
