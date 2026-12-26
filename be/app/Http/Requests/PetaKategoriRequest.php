<?php

namespace App\Http\Requests;

use App\Models\PetaKategori;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PetaKategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama' => preg_replace('/\s+/', ' ', trim((string) $this->input('nama'))),
            'warna' => strtolower(trim((string) $this->input('warna'))),
        ]);
    }

    public function rules(): array
    {
        $kategori = $this->route('kategori');
        $jenisTerkunci = $kategori instanceof PetaKategori && $kategori->objek()->exists();

        return [
            'nama' => ['required', 'string', 'max:60',
                Rule::unique('peta_kategori', 'nama')->where('jenis', $this->input('jenis'))->ignore($kategori)],
            'jenis' => ['required', Rule::in(array_keys(PetaKategori::JENIS)),
                function (string $a, mixed $v, $fail) use ($kategori, $jenisTerkunci) {
                    if ($jenisTerkunci && $v !== $kategori->jenis) {
                        $fail('Jenis kategori tidak bisa diubah karena sudah dipakai objek peta.');
                    }
                }],
            'warna' => ['required', 'regex:/^#[0-9a-f]{6}$/'],
            'ikon' => ['required', Rule::in(PetaKategori::IKON)],
        ];
    }

    public function attributes(): array
    {
        return ['nama' => 'nama kategori', 'jenis' => 'jenis', 'warna' => 'warna', 'ikon' => 'ikon'];
    }

    public function messages(): array
    {
        return ['nama.unique' => 'Kategori dengan nama dan jenis ini sudah ada.', 'warna.regex' => 'Warna harus kode heksadesimal, mis. #198754.'];
    }
}
