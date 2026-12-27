<?php

namespace App\Http\Requests;

use App\Models\TanahDesa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TanahDesaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // "1.250,5" → 1250.5 ; "1.250" (pemisah ribuan) → 1250 ; "1250.5" tetap
        $luas = trim((string) $this->input('luas'));
        if (str_contains($luas, ',')) {
            $luas = str_replace(['.', ','], ['', '.'], $luas);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $luas)) {
            $luas = str_replace('.', '', $luas);
        }
        $kas = $this->input('kategori') === TanahDesa::KAS_DESA;
        $this->merge([
            'luas' => $luas === '' ? null : $luas,
            'pemilik' => $kas ? 'Pemerintah Desa' : trim((string) $this->input('pemilik')),
            'asal_perolehan' => $kas ? $this->input('asal_perolehan') : null,
            'patok_batas' => $this->boolean('patok_batas'),
            'papan_nama' => $this->boolean('papan_nama'),
        ]);
    }

    public function rules(): array
    {
        return [
            'kategori' => ['required', Rule::in(TanahDesa::KATEGORI)],
            'pemilik' => ['required', 'string', 'max:150'],
            'status_hak' => ['required', Rule::in(TanahDesa::STATUS_HAK)],
            'nomor_sertifikat' => ['nullable', 'string', 'max:100'],
            'luas' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'kelas' => ['nullable', 'string', 'max:20'],
            'asal_perolehan' => [Rule::requiredIf($this->input('kategori') === TanahDesa::KAS_DESA), 'nullable', Rule::in(TanahDesa::ASAL_PEROLEHAN)],
            'tanggal_perolehan' => ['nullable', 'date', 'before_or_equal:today'],
            'penggunaan' => ['required', Rule::in(TanahDesa::PENGGUNAAN)],
            'patok_batas' => ['boolean'],
            'papan_nama' => ['boolean'],
            'lokasi' => ['nullable', 'string', 'max:200'],
            'mutasi' => ['nullable', 'string', 'max:200'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['pemilik' => 'nama pemilik', 'status_hak' => 'status hak', 'asal_perolehan' => 'asal perolehan',
            'tanggal_perolehan' => 'tanggal perolehan', 'luas' => 'luas tanah'];
    }

    public function messages(): array
    {
        return ['luas.gt' => 'Luas tanah harus lebih dari 0 m².'];
    }
}
