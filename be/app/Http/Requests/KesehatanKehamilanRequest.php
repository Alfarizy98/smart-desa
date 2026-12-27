<?php

namespace App\Http\Requests;

use App\Models\KesehatanKehamilan;
use App\Models\Penduduk;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KesehatanKehamilanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function kehamilan(): ?KesehatanKehamilan
    {
        $k = $this->route('kehamilan');

        return $k instanceof KesehatanKehamilan ? $k : null;
    }

    protected function prepareForValidation(): void
    {
        $angka = fn ($v) => ($v = trim(str_replace(',', '.', (string) $v))) === '' ? null : $v;
        $this->merge([
            'lila' => $angka($this->input('lila')),
            'tinggi_badan' => $angka($this->input('tinggi_badan')),
            'buku_kia' => $this->boolean('buku_kia'),
            'posyandu_id' => $this->input('posyandu_id') ?: null,
            'faktor_risiko' => array_values((array) $this->input('faktor_risiko', [])),
            'tanggal_selesai' => $this->input('status') === 'Hamil' ? null : ($this->input('tanggal_selesai') ?: null),
        ]);
    }

    public function rules(): array
    {
        $k = $this->kehamilan();
        $pendudukId = $k?->penduduk_id ?? (int) $this->input('penduduk_id');

        return [
            'penduduk_id' => $k ? ['exclude'] : ['required', 'integer',
                Rule::exists('penduduk', 'id')->where('status_warga', Penduduk::WARGA)->where('status_dasar', 'hidup')->where('jenis_kelamin', 'P')],
            'status' => ['required', Rule::in(KesehatanKehamilan::STATUS),
                function (string $a, mixed $v, Closure $fail) use ($k, $pendudukId) {
                    if ($v === 'Hamil' && KesehatanKehamilan::where('penduduk_id', $pendudukId)->aktif()
                        ->when($k, fn ($q) => $q->whereKeyNot($k->id))->exists()) {
                        $fail('Ibu ini masih tercatat hamil di data lain. Selesaikan dulu kehamilan sebelumnya.');
                    }
                }],
            'posyandu_id' => ['nullable', 'integer', Rule::exists('lembaga', 'id')->where('kategori', 'Posyandu')],
            'kehamilan_ke' => ['required', 'integer', 'min:1', 'max:20'],
            'hpht' => ['required', 'date', 'before_or_equal:today',
                Rule::when($this->input('status') === 'Hamil', ['after_or_equal:'.today()->subDays(300)->toDateString()])],
            'lila' => ['nullable', 'numeric', 'min:10', 'max:50'],
            'tinggi_badan' => ['nullable', 'numeric', 'min:100', 'max:200'],
            'faktor_risiko' => ['array'],
            'faktor_risiko.*' => [Rule::in(KesehatanKehamilan::FAKTOR_RISIKO)],
            'buku_kia' => ['boolean'],
            'tanggal_selesai' => [Rule::requiredIf($this->input('status') !== 'Hamil'), 'nullable', 'date', 'after:hpht', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['penduduk_id' => 'ibu hamil', 'hpht' => 'HPHT', 'kehamilan_ke' => 'kehamilan ke-', 'lila' => 'LiLA',
            'tinggi_badan' => 'tinggi badan', 'tanggal_selesai' => 'tanggal melahirkan/keguguran'];
    }

    public function messages(): array
    {
        return [
            'penduduk_id.exists' => 'Pilih penduduk perempuan dari data warga yang masih hidup.',
            'hpht.after_or_equal' => 'HPHT lebih dari 300 hari lalu — perbarui status kehamilan (melahirkan/keguguran).',
        ];
    }
}
