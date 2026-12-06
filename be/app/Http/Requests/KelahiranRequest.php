<?php

namespace App\Http\Requests;

use App\Models\Kelahiran;
use App\Models\Penduduk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KelahiranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var Kelahiran|null $kelahiran */
        $kelahiran = $this->route('kelahiran');
        $anakId = $kelahiran?->anak_id;

        return [
            'no_akta' => ['nullable', 'string', 'max:60'],
            // NIK bayi baru — unik di penduduk (kecuali bayi milik kelahiran ini saat edit)
            'nik_anak' => ['required', 'digits:16', Rule::unique('penduduk', 'nik')->ignore($anakId)],
            'nama_anak' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'jam_lahir' => ['nullable', 'date_format:H:i'],
            'anak_ke' => ['nullable', 'integer', 'min:1', 'max:30'],
            'berat_kg' => ['nullable', 'numeric', 'min:0', 'max:9'],
            'panjang_cm' => ['nullable', 'integer', 'min:0', 'max:99'],
            'penolong' => ['nullable', Rule::in(Kelahiran::PENOLONG)],
            'status' => ['required', Rule::in(['Tercatat', 'Proses'])],

            // Orang tua — ibu WAJIB penduduk terdaftar (bayi gabung KK ibu)
            'nik_ibu' => ['required', 'digits:16', Penduduk::ruleNikWarga()],
            'nama_ibu' => ['nullable', 'string', 'max:150'],
            'nik_ayah' => ['nullable', 'digits:16', Penduduk::ruleNikWarga()],
            'nama_ayah' => ['nullable', 'string', 'max:150'],
            'dusun' => ['required', Rule::exists('wilayah', 'nama')->where('level', 'dusun')],
        ];
    }

    private function ref(string $kategori)
    {
        return Rule::exists('referensi', 'nama')->where('kategori', $kategori);
    }

    public function attributes(): array
    {
        return [
            'nik_anak' => 'NIK anak',
            'nama_anak' => 'nama anak',
            'no_akta' => 'nomor akta',
            'nik_ibu' => 'NIK ibu',
            'nik_ayah' => 'NIK ayah',
            'jam_lahir' => 'jam lahir',
        ];
    }

    public function messages(): array
    {
        return [
            'nik_ibu.required' => 'Ibu wajib dipilih (bayi mengikuti Kartu Keluarga ibu).',
            'nik_ibu.exists' => 'Ibu harus penduduk yang terdaftar.',
        ];
    }
}
