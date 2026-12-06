<?php

namespace App\Http\Requests;

use App\Models\Kematian;
use App\Models\Penduduk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KematianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var Kematian|null $kematian */
        $kematian = $this->route('kematian');

        // NIK harus penduduk terdaftar & masih hidup (kecuali penduduk milik record ini
        // saat edit yang sudah berstatus 'mati').
        $nikRule = ['required', 'digits:16'];
        if ($kematian && $kematian->penduduk) {
            $nikRule[] = Penduduk::ruleNikWarga();
        } else {
            $nikRule[] = Penduduk::ruleNikWarga()->where('status_dasar', 'hidup');
        }

        return [
            'nik' => $nikRule,
            'nama' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
            'tanggal_mati' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:tanggal_lahir'],
            'sebab' => ['nullable', Rule::in(Kematian::SEBAB)],
            'tempat_mati' => ['nullable', Rule::in(Kematian::TEMPAT)],
            'penyebab_detail' => ['nullable', 'string', 'max:1000'],
            'dusun' => ['required', Rule::exists('wilayah', 'nama')->where('level', 'dusun')],
            'pelapor' => ['nullable', 'string', 'max:150'],
            'no_surat' => ['nullable', 'string', 'max:60'],
            'status' => ['required', Rule::in(['Tercatat', 'Proses'])],
        ];
    }

    public function attributes(): array
    {
        return [
            'nik' => 'NIK', 'no_surat' => 'nomor surat',
            'tanggal_mati' => 'tanggal meninggal', 'tempat_mati' => 'tempat meninggal',
        ];
    }

    public function messages(): array
    {
        return [
            'nik.exists' => 'Penduduk tidak ditemukan atau sudah berstatus tidak hidup.',
            'tanggal_mati.after_or_equal' => 'Tanggal meninggal tidak boleh sebelum tanggal lahir.',
        ];
    }
}
