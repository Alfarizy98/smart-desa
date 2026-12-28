<?php

namespace App\Http\Requests;

use App\Models\KeuanganAnggaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class KeuanganAnggaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function rincian(): ?KeuanganAnggaran
    {
        $r = $this->route('anggaran');

        return $r instanceof KeuanganAnggaran ? $r : null;
    }

    private function kelompok(): ?string
    {
        return $this->rincian()?->kelompok ?? $this->input('kelompok');
    }

    protected function prepareForValidation(): void
    {
        $angka = preg_replace('/\D/', '', (string) $this->input('anggaran'));
        $this->merge([
            'anggaran' => $angka === '' ? null : $angka,
            'kode' => trim((string) $this->input('kode')) ?: null,
        ]);
    }

    public function rules(): array
    {
        $kelompok = $this->kelompok();
        $rekening = array_keys(KeuanganAnggaran::REKENING[$kelompok] ?? []);

        return [
            // kelompok tetap setelah dibuat (realisasinya penerimaan/pengeluaran)
            'kelompok' => $this->rincian() ? ['exclude'] : ['required', Rule::in(array_keys(KeuanganAnggaran::KELOMPOK))],
            'rekening' => ['required', Rule::in($rekening)],
            'kode' => ['nullable', 'string', 'max:30', 'regex:/^[0-9A-Za-z.\-]+$/'],
            'uraian' => ['required', 'string', 'max:200'],
            'sumber_dana' => $kelompok === 'belanja'
                ? ['required', Rule::in(array_keys(KeuanganAnggaran::SUMBER_DANA))]
                : ['exclude'],
            'anggaran' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $v): void
    {
        $v->after(function (Validator $v) {
            $r = $this->rincian();
            if (! $r || ! $r->isPengeluaran() || $v->errors()->has('anggaran')) {
                return;
            }
            $terpakai = (int) $r->realisasi()->sum('jumlah');
            if ((int) $this->input('anggaran') < $terpakai) {
                $v->errors()->add('anggaran', 'Anggaran tidak boleh lebih kecil dari realisasi yang sudah dicatat ('.number_format($terpakai, 0, ',', '.').').');
            }
        });
    }

    /** Data siap simpan. */
    public function dataRincian(): array
    {
        $d = $this->validated();

        return [
            'rekening' => $d['rekening'],
            'kode' => $d['kode'] ?? null,
            'uraian' => $d['uraian'],
            'sumber_dana' => $d['sumber_dana'] ?? null,
            'anggaran' => (int) $d['anggaran'],
            'keterangan' => ($d['keterangan'] ?? null) ?: null,
        ] + (isset($d['kelompok']) ? ['kelompok' => $d['kelompok']] : []);
    }

    public function attributes(): array
    {
        return [
            'rekening' => $this->kelompok() === 'belanja' ? 'bidang' : 'kode rekening',
            'kode' => 'kode kegiatan', 'uraian' => 'uraian', 'sumber_dana' => 'sumber dana', 'anggaran' => 'nilai anggaran',
        ];
    }

    public function messages(): array
    {
        return ['kode.regex' => 'Kode kegiatan hanya boleh berisi angka, huruf, titik, atau tanda hubung.'];
    }
}
