<?php

namespace App\Http\Requests;

use App\Models\IndeksDesa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndeksDesaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Skor boleh diketik dgn koma desimal ("66,14") → "66.14". */
    protected function prepareForValidation(): void
    {
        $rapi = [];
        foreach (['skor', ...array_keys(IndeksDesa::DIMENSI)] as $f) {
            if ($this->filled($f)) {
                $rapi[$f] = str_replace(',', '.', trim((string) $this->input($f)));
            }
        }
        $this->merge($rapi);
    }

    public function rules(): array
    {
        $id = ($r = $this->route('statistik')) instanceof IndeksDesa ? $r->id : null;
        $skor = ['numeric', 'min:0', 'max:100', 'decimal:0,2'];

        return [
            'tahun' => ['required', 'integer', 'min:'.IndeksDesa::TAHUN_AWAL, 'max:'.(now()->year + 1),
                Rule::unique('indeks_desa', 'tahun')->ignore($id)],
            'skor' => ['required', ...$skor],
            'status' => ['required', Rule::in(array_keys(IndeksDesa::STATUS))],
            ...collect(IndeksDesa::DIMENSI)->map(fn () => ['nullable', ...$skor])->all(),
            'sumber' => ['required', Rule::in(IndeksDesa::SUMBER)],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'tahun.unique' => 'Data Indeks Desa tahun :input sudah ada. Ubah data tahun tersebut.',
            'tahun.min' => 'Indeks Desa mulai berlaku tahun :min (sebelumnya IDM).',
            'decimal' => ':attribute maksimal 2 angka di belakang koma.',
        ];
    }

    public function attributes(): array
    {
        return ['skor' => 'skor Indeks Desa']
            + collect(IndeksDesa::DIMENSI)->map(fn ($d) => 'skor dimensi '.$d[0])->all();
    }
}
