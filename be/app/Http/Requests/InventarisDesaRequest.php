<?php

namespace App\Http\Requests;

use App\Models\InventarisDesa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InventarisDesaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $harga = preg_replace('/\D/', '', (string) $this->input('harga'));
        $this->merge([
            'kode_barang' => strtoupper(trim((string) $this->input('kode_barang'))),
            'harga' => $harga === '' ? 0 : $harga,
            'tanggal_hapus' => $this->input('tanggal_hapus') ?: null,
            'alasan_hapus' => $this->input('tanggal_hapus') ? ($this->input('alasan_hapus') ?: null) : null,
        ]);
    }

    public function rules(): array
    {
        $tahun = (int) now()->year;

        return [
            'kode_barang' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9.\-\/]+$/',
                Rule::unique('inventaris_desa', 'kode_barang')->ignore($this->route('inventaris'))],
            'nama_barang' => ['required', 'string', 'max:150'],
            'golongan' => ['required', Rule::in(InventarisDesa::GOLONGAN)],
            'merk_tipe' => ['nullable', 'string', 'max:100'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:1000000'],
            'satuan' => ['required', 'string', 'max:30'],
            'tahun_perolehan' => ['required', 'integer', 'min:1945', "max:{$tahun}"],
            'asal' => ['required', Rule::in(InventarisDesa::ASAL)],
            'harga' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'kondisi' => ['required', Rule::in(InventarisDesa::KONDISI)],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'tanggal_hapus' => ['nullable', 'date', 'before_or_equal:today'],
            'alasan_hapus' => ['nullable', 'required_with:tanggal_hapus', Rule::in(InventarisDesa::ALASAN_HAPUS)],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $tgl = $this->input('tanggal_hapus');
            if ($tgl && (int) substr($tgl, 0, 4) < (int) $this->input('tahun_perolehan')) {
                $v->errors()->add('tanggal_hapus', 'Tanggal penghapusan tidak boleh sebelum tahun perolehan.');
            }
        });
    }

    public function attributes(): array
    {
        return ['kode_barang' => 'kode barang', 'nama_barang' => 'nama barang', 'tahun_perolehan' => 'tahun perolehan',
            'harga' => 'nilai perolehan', 'tanggal_hapus' => 'tanggal penghapusan', 'alasan_hapus' => 'alasan penghapusan'];
    }

    public function messages(): array
    {
        return ['kode_barang.regex' => 'Kode barang hanya boleh huruf besar, angka, titik, garis miring, dan tanda hubung.',
            'alasan_hapus.required_with' => 'Pilih alasan penghapusan barang.'];
    }
}
