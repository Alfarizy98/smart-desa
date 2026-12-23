<?php

namespace App\Http\Requests;

use App\Models\KodeIsian;
use App\Support\KodeIsianRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Kode isian kustom (modal Tambah/Ubah). Form mengirim sumber_penduduk &
 * sumber_desa (dua dropdown, tampil sesuai tipe) → digabung jadi sumber_field.
 */
class KodeIsianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** "[Nama Usaha]" → "nama_usaha"; sumber dipilih sesuai tipe. */
    protected function prepareForValidation(): void
    {
        $kode = strtolower(trim((string) $this->input('kode'), " \t[]"));
        $kode = preg_replace('/\s+/', '_', $kode);
        $tipe = $this->input('tipe');

        $this->merge([
            'kode' => $kode,
            'sumber_field' => match ($tipe) {
                KodeIsian::PENDUDUK => $this->input('sumber_penduduk') ?: null,
                KodeIsian::DESA => $this->input('sumber_desa') ?: null,
                default => null,
            },
            'jenis_input' => $tipe === KodeIsian::MANUAL ? ($this->input('jenis_input') ?: KodeIsian::INPUT_TEKS) : KodeIsian::INPUT_TEKS,
        ]);
    }

    public function rules(): array
    {
        return [
            'kode' => [
                'required', 'string', 'max:50', 'regex:/^[a-z][a-z0-9_]*$/',
                Rule::notIn(KodeIsianRegistry::kodeSistem()),
                Rule::unique('kode_isian', 'kode')->ignore($this->route('kodeIsian')),
            ],
            'keterangan' => ['required', 'string', 'max:100'],
            'tipe' => ['required', Rule::in(array_keys(KodeIsian::TIPE))],
            'sumber_field' => [
                Rule::requiredIf(fn () => $this->input('tipe') !== KodeIsian::MANUAL),
                'nullable',
                Rule::in(array_keys(KodeIsian::sumberUntuk($this->input('tipe')))),
            ],
            'jenis_input' => ['required', Rule::in(array_keys(KodeIsian::INPUT))],
            'pilihan' => [Rule::requiredIf(fn () => $this->input('jenis_input') === KodeIsian::INPUT_PILIHAN), 'nullable', 'string', 'max:2000'],
            'petunjuk' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode.regex' => 'Kode hanya huruf kecil, angka, dan garis bawah, diawali huruf (mis. nama_usaha).',
            'kode.not_in' => 'Kode ini sudah dipakai kode isian bawaan Sistem.',
            'sumber_field.required' => 'Pilih data yang diambil.',
            'pilihan.required' => 'Tulis daftar pilihannya, satu pilihan per baris.',
        ];
    }

    public function attributes(): array
    {
        return ['sumber_field' => 'sumber data'];
    }

    public function dataKode(): array
    {
        $d = collect($this->validated())->only(['kode', 'keterangan', 'tipe', 'sumber_field', 'jenis_input', 'pilihan', 'petunjuk'])->all();
        $manual = $d['tipe'] === KodeIsian::MANUAL;
        $d['pilihan'] = $manual && $d['jenis_input'] === KodeIsian::INPUT_PILIHAN
            ? implode("\n", (new KodeIsian(['pilihan' => $d['pilihan']]))->daftarPilihan()) : null;
        $d['petunjuk'] = $manual ? ($d['petunjuk'] ?? null) : null;

        return $d;
    }
}
