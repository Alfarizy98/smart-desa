<?php

namespace App\Http\Requests;

use App\Models\InventarisDesa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InventarisDesaRequest extends FormRequest
{
    private const KOLOM_TANAH = ['luas', 'status_hak', 'nomor_sertifikat', 'kelas', 'penggunaan', 'tanggal_perolehan', 'mutasi'];

    public function authorize(): bool
    {
        return true;
    }

    private function tanah(): bool
    {
        return $this->input('golongan') === InventarisDesa::TANAH;
    }

    protected function prepareForValidation(): void
    {
        $harga = preg_replace('/\D/', '', (string) $this->input('harga'));
        // switch "Aset ini dihapuskan" di form: mati = penghapusan dikosongkan
        $hapus = $this->has('dihapuskan') ? $this->boolean('dihapuskan') : (bool) $this->input('tanggal_hapus');
        $data = [
            'kode_barang' => strtoupper(trim((string) $this->input('kode_barang'))),
            'harga' => $harga === '' ? 0 : $harga,
            'dihapuskan' => $hapus,
            'tanggal_hapus' => $hapus ? ($this->input('tanggal_hapus') ?: null) : null,
            'alasan_hapus' => $hapus ? ($this->input('alasan_hapus') ?: null) : null,
            'patok_batas' => $this->tanah() && $this->boolean('patok_batas'),
            'papan_nama' => $this->tanah() && $this->boolean('papan_nama'),
        ];

        if ($this->tanah()) {
            // satu baris = satu bidang; kondisi fisik tidak dipakai untuk tanah
            $data += ['jumlah' => 1, 'satuan' => 'Bidang', 'kondisi' => 'Baik', 'merk_tipe' => null, 'luas' => $this->angkaLuas()];
            if ($this->input('tanggal_perolehan')) {
                $data['tahun_perolehan'] = (int) substr((string) $this->input('tanggal_perolehan'), 0, 4);
            }
        } else {
            $data += array_fill_keys(self::KOLOM_TANAH, null);
        }
        $this->merge($data);
    }

    /** "1.250,5" → 1250.5 ; "1.250" (pemisah ribuan) → 1250 ; "1250.5" tetap */
    private function angkaLuas(): ?string
    {
        $luas = trim((string) $this->input('luas'));
        if (str_contains($luas, ',')) {
            $luas = str_replace(['.', ','], ['', '.'], $luas);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $luas)) {
            $luas = str_replace('.', '', $luas);
        }

        return $luas === '' ? null : $luas;
    }

    public function rules(): array
    {
        $tahun = (int) now()->year;
        $tanah = $this->tanah();

        return [
            'kode_barang' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9.\-\/]+$/',
                Rule::unique('inventaris_desa', 'kode_barang')->ignore($this->route('inventaris'))],
            'nama_barang' => ['required', 'string', 'max:150'],
            'golongan' => ['required', Rule::in(InventarisDesa::GOLONGAN)],
            'merk_tipe' => ['nullable', 'string', 'max:100'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:1000000'],
            'satuan' => ['required', 'string', 'max:30'],
            'tahun_perolehan' => ['required', 'integer', 'min:1900', "max:{$tahun}"],
            'asal' => ['required', Rule::in(InventarisDesa::ASAL)],
            'harga' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'kondisi' => ['required', Rule::in(InventarisDesa::KONDISI)],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'dihapuskan' => ['boolean', 'exclude'],
            'tanggal_hapus' => ['nullable', 'required_if_accepted:dihapuskan', 'date', 'before_or_equal:today'],
            'alasan_hapus' => ['nullable', 'required_if_accepted:dihapuskan', Rule::in(InventarisDesa::ALASAN_HAPUS)],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            // rincian bidang (golongan Tanah)
            'luas' => [Rule::requiredIf($tanah), 'nullable', 'numeric', 'gt:0', 'max:9999999999'],
            'status_hak' => [Rule::requiredIf($tanah), 'nullable', Rule::in(InventarisDesa::STATUS_HAK)],
            'nomor_sertifikat' => ['nullable', 'string', 'max:100'],
            'kelas' => ['nullable', 'string', 'max:20'],
            'penggunaan' => [Rule::requiredIf($tanah), 'nullable', Rule::in(InventarisDesa::PENGGUNAAN)],
            'tanggal_perolehan' => ['nullable', 'date', 'before_or_equal:today'],
            'patok_batas' => ['boolean'],
            'papan_nama' => ['boolean'],
            'mutasi' => ['nullable', 'string', 'max:200'],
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
            'harga' => 'nilai perolehan', 'tanggal_hapus' => 'tanggal penghapusan', 'alasan_hapus' => 'alasan penghapusan',
            'luas' => 'luas tanah', 'status_hak' => 'status hak', 'penggunaan' => 'penggunaan tanah', 'tanggal_perolehan' => 'tanggal perolehan'];
    }

    public function messages(): array
    {
        return ['kode_barang.regex' => 'Kode barang hanya boleh huruf besar, angka, titik, garis miring, dan tanda hubung.',
            'tanggal_hapus.required_if_accepted' => 'Isi tanggal penghapusan.',
            'alasan_hapus.required_if_accepted' => 'Pilih alasan penghapusan.',
            'luas.gt' => 'Luas tanah harus lebih dari 0 m².'];
    }
}
