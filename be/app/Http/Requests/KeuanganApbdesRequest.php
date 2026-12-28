<?php

namespace App\Http\Requests;

use App\Models\KeuanganApbdes;
use App\Models\KeuanganRealisasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class KeuanganApbdesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['terbit' => $this->boolean('terbit')]);
    }

    public function rules(): array
    {
        $apbdes = $this->route('apbdes');
        $ubah = $apbdes instanceof KeuanganApbdes;
        $maks = (int) now()->year + 1;

        return [
            'tahun' => ['required', 'integer', 'min:2000', "max:{$maks}",
                Rule::unique('keuangan_apbdes', 'tahun')->ignore($ubah ? $apbdes->id : null)],
            'status' => ['required', Rule::in(KeuanganApbdes::STATUS)],
            'nomor_perdes' => ['nullable', 'required_unless:status,Rancangan', 'string', 'max:100'],
            'tanggal_penetapan' => ['nullable', 'required_unless:status,Rancangan', 'date', 'before_or_equal:today'],
            'terbit' => ['boolean'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            // salin rincian anggaran dari APBDes lain (hanya saat membuat)
            'salin_dari' => $ubah ? ['exclude'] : ['nullable', 'integer', Rule::exists('keuangan_apbdes', 'id')],
        ];
    }

    public function withValidator(Validator $v): void
    {
        $v->after(function (Validator $v) {
            $apbdes = $this->route('apbdes');
            if (! $apbdes instanceof KeuanganApbdes || $v->errors()->has('tahun')) {
                return;
            }
            // transaksi tercatat per tanggal di tahun anggaran → tahun dikunci bila sudah ada realisasi
            if ((int) $this->input('tahun') !== $apbdes->tahun && KeuanganRealisasi::milik($apbdes)->exists()) {
                $v->errors()->add('tahun', "Tahun anggaran tidak bisa diubah karena APBDes {$apbdes->tahun} sudah punya transaksi realisasi.");
            }
            if ($this->input('status') === 'Rancangan' && $apbdes->status !== 'Rancangan' && KeuanganRealisasi::milik($apbdes)->exists()) {
                $v->errors()->add('status', 'APBDes yang sudah punya realisasi tidak bisa dikembalikan menjadi Rancangan.');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'tahun' => 'tahun anggaran', 'nomor_perdes' => 'nomor Perdes APBDes',
            'tanggal_penetapan' => 'tanggal penetapan', 'salin_dari' => 'APBDes sumber salinan',
        ];
    }

    public function messages(): array
    {
        return [
            'tahun.unique' => 'APBDes tahun :input sudah ada.',
            'nomor_perdes.required_unless' => 'Nomor Perdes APBDes wajib diisi bila status bukan Rancangan.',
            'tanggal_penetapan.required_unless' => 'Tanggal penetapan wajib diisi bila status bukan Rancangan.',
        ];
    }
}
