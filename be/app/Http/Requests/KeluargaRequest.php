<?php

namespace App\Http\Requests;

use App\Models\Keluarga;
use App\Models\Penduduk;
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
        // Nama parameter route = 'kartuKeluarga' (lihat ->parameters() di web.php).
        // Salah nama = ignore() tak jalan → validasi unik menolak no_kk milik record ini sendiri.
        /** @var Keluarga|null $keluarga */
        $keluarga = $this->route('kartuKeluarga');

        return [
            'no_kk' => ['required', 'digits:16', Rule::unique('keluarga', 'no_kk')->ignore($keluarga)],
            'tanggal_terbit' => ['nullable', 'date', 'before_or_equal:today'],
            'kelas_sosial' => ['required', Rule::in(['Prasejahtera', 'Sejahtera I', 'Sejahtera II', 'Mampu'])],
            'status' => ['required', Rule::in(['Aktif', 'Arsip'])],

            // Kepala keluarga (penduduk terdaftar)
            'nik_kepala' => ['required', 'digits:16', Penduduk::ruleNikWarga()],

            // Alamat
            'dusun' => ['required', Rule::exists('wilayah', 'nama')->where('level', 'dusun')],
            'rw' => ['required', 'string', 'max:5'],
            'rt' => ['required', 'string', 'max:5'],
            'alamat' => ['required', 'string', 'max:255'],

            // Anggota tambahan (opsional) — nik penduduk + SHDK
            'anggota' => ['nullable', 'array'],
            'anggota.*.nik' => ['nullable', 'digits:16', Penduduk::ruleNikWarga()],
            'anggota.*.shdk' => ['nullable', Rule::exists('referensi', 'nama')->where('kategori', 'shdk')],
        ];
    }

    public function attributes(): array
    {
        return [
            'no_kk' => 'No. KK',
            'nik_kepala' => 'kepala keluarga',
            'kelas_sosial' => 'kelas sosial',
            'dusun' => 'dusun',
            'rw' => 'RW',
            'rt' => 'RT',
        ];
    }
}
