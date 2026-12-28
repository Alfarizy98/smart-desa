<?php

namespace App\Http\Requests;

use App\Models\BantuanProgram;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BantuanProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $nilai = preg_replace('/\D/', '', (string) $this->input('nilai'));
        $this->merge(['nilai' => $nilai === '' ? null : $nilai]);
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'sasaran' => ['required', Rule::in(BantuanProgram::SASARAN)],
            'asal_dana' => ['required', Rule::in(BantuanProgram::ASAL_DANA)],
            'bentuk' => ['required', Rule::in(BantuanProgram::BENTUK)],
            'nilai' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['required', Rule::in(BantuanProgram::STATUS)],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $v): void
    {
        $v->after(function (Validator $v) {
            $program = $this->route('program');
            if ($program instanceof BantuanProgram && $this->input('sasaran') !== $program->sasaran && $program->penerima()->exists()) {
                $v->errors()->add('sasaran', 'Sasaran tidak bisa diubah karena program sudah punya penerima.');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama program', 'asal_dana' => 'asal dana', 'bentuk' => 'bentuk bantuan', 'nilai' => 'nilai bantuan',
            'tanggal_mulai' => 'tanggal mulai', 'tanggal_selesai' => 'tanggal selesai',
        ];
    }
}
