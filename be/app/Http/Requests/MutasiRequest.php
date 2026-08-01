<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MutasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $ref = fn (string $kategori) => Rule::exists('referensi', 'nama')->where('kategori', $kategori);

        return [
            'jenis_mutasi' => ['required', $ref('jenis_mutasi')],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'no_surat' => ['nullable', 'string', 'max:60'],
            'status' => ['required', Rule::in(['Tercatat', 'Proses'])],

            // Data penduduk (snapshot; nik boleh warga terdaftar)
            'nik' => ['required', 'digits:16'],
            'nama' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'dusun' => ['required', Rule::exists('wilayah', 'nama')->where('level', 'dusun')],

            // Perpindahan
            'asal' => ['nullable', 'string', 'max:255', 'required_if:jenis_mutasi,Pindah Masuk'],
            'tujuan' => ['nullable', 'string', 'max:255', 'required_if:jenis_mutasi,Pindah Keluar'],
            'alasan' => ['nullable', $ref('alasan_mutasi')],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'jenis_mutasi' => 'jenis mutasi',
            'nik' => 'NIK',
            'no_surat' => 'nomor surat',
            'asal' => 'alamat asal',
            'tujuan' => 'alamat tujuan',
        ];
    }

    public function messages(): array
    {
        return [
            'asal.required_if' => 'Alamat asal wajib diisi untuk Pindah Masuk.',
            'tujuan.required_if' => 'Alamat tujuan wajib diisi untuk Pindah Keluar.',
        ];
    }
}
