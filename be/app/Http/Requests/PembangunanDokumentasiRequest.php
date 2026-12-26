<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PembangunanDokumentasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'persentase' => ['required', 'integer', 'between:0,100'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'foto_media' => ['nullable', 'integer', Rule::exists('media', 'id')->where(fn ($q) => $q->where('mime', 'like', 'image/%'))],
        ];
    }

    public function attributes(): array
    {
        return ['tanggal' => 'tanggal dokumentasi', 'persentase' => 'persentase progres', 'foto' => 'foto progres'];
    }

    public function messages(): array
    {
        return [
            'tanggal.before_or_equal' => 'Tanggal dokumentasi tidak boleh di masa depan.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
