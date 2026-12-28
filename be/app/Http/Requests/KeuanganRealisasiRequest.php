<?php

namespace App\Http\Requests;

use App\Models\KeuanganAnggaran;
use App\Models\KeuanganApbdes;
use App\Models\KeuanganRealisasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class KeuanganRealisasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $angka = preg_replace('/\D/', '', (string) $this->input('jumlah'));
        $this->merge(['jumlah' => $angka === '' ? null : $angka]);
    }

    public function rules(): array
    {
        /** @var KeuanganApbdes $apbdes */
        $apbdes = $this->route('apbdes');

        return [
            'anggaran_id' => ['required', 'integer', Rule::exists('keuangan_anggaran', 'id')->where('apbdes_id', $apbdes->id)],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'uraian' => ['required', 'string', 'max:200'],
            'nomor_bukti' => ['nullable', 'string', 'max:60'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:999999999999'],
        ];
    }

    public function withValidator(Validator $v): void
    {
        $v->after(function (Validator $v) {
            /** @var KeuanganApbdes $apbdes */
            $apbdes = $this->route('apbdes');
            if (! $apbdes->bolehRealisasi()) {
                $v->errors()->add('anggaran_id', "APBDes {$apbdes->tahun} masih Rancangan. Tetapkan APBDes lebih dulu sebelum mencatat realisasi.");

                return;
            }
            if (! $v->errors()->has('tanggal') && (int) date('Y', strtotime((string) $this->input('tanggal'))) !== $apbdes->tahun) {
                $v->errors()->add('tanggal', "Tanggal transaksi harus di dalam tahun anggaran {$apbdes->tahun}.");
            }
            if ($v->errors()->hasAny(['anggaran_id', 'jumlah'])) {
                return;
            }
            $rincian = KeuanganAnggaran::find($this->integer('anggaran_id'));
            if ($rincian?->isPengeluaran()) {
                $lama = $this->route('realisasi');
                $terpakai = (int) $rincian->realisasi()->when($lama instanceof KeuanganRealisasi, fn ($q) => $q->whereKeyNot($lama->id))->sum('jumlah');
                $sisa = $rincian->anggaran - $terpakai;
                if ((int) $this->input('jumlah') > $sisa) {
                    $v->errors()->add('jumlah', 'Jumlah melebihi sisa anggaran "'.$rincian->uraian.'" (sisa '.KeuanganApbdes::rupiah(max(0, $sisa)).').');
                }
            }
        });
    }

    public function attributes(): array
    {
        return ['anggaran_id' => 'rincian anggaran', 'tanggal' => 'tanggal transaksi', 'nomor_bukti' => 'nomor bukti', 'jumlah' => 'jumlah'];
    }
}
