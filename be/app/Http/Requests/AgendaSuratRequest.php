<?php

namespace App\Http\Requests;

use App\Models\AgendaSurat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AgendaSuratRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $ubah = $this->route('agenda') instanceof AgendaSurat;

        return [
            // jenis tidak bisa diganti setelah dicatat (nomor agenda per jenis)
            'jenis' => $ubah ? ['exclude'] : ['required', Rule::in(AgendaSurat::JENIS)],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'nomor_surat' => ['nullable', 'string', 'max:100'],
            'tanggal_surat' => ['nullable', 'date', 'before_or_equal:tanggal'],
            'pihak' => ['required', 'string', 'max:150'],
            'perihal' => ['required', 'string', 'max:255'],
            'disposisi' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        $masuk = ($this->route('agenda')?->jenis ?? $this->input('jenis')) === 'Masuk';

        return [
            'tanggal' => $masuk ? 'tanggal diterima' : 'tanggal dikirim',
            'tanggal_surat' => 'tanggal surat',
            'nomor_surat' => 'nomor surat',
            'pihak' => $masuk ? 'pengirim' : 'tujuan surat',
            'perihal' => 'isi singkat/perihal',
        ];
    }

    public function messages(): array
    {
        return ['tanggal_surat.before_or_equal' => 'Tanggal surat tidak boleh setelah tanggal '.(($this->route('agenda')?->jenis ?? $this->input('jenis')) === 'Masuk' ? 'diterima' : 'dikirim').'.'];
    }
}
