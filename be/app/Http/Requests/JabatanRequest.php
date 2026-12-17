<?php

namespace App\Http\Requests;

use App\Models\Jabatan;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JabatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function jabatan(): ?Jabatan
    {
        $j = $this->route('jabatan');

        return $j instanceof Jabatan ? $j : null;
    }

    protected function prepareForValidation(): void
    {
        $rapi = [];
        if ($this->filled('nama')) {
            $rapi['nama'] = preg_replace('/\s+/', ' ', trim((string) $this->input('nama')));
        }
        // Kode: huruf besar, spasi → tanda hubung ("kaur keu" → "KAUR-KEU")
        if ($this->filled('kode')) {
            $rapi['kode'] = preg_replace('/\s+/', '-', strtoupper(trim((string) $this->input('kode'))));
        }
        if ($this->filled('bagan_warna')) {
            $rapi['bagan_warna'] = strtoupper(trim((string) $this->input('bagan_warna')));
        }
        // Offset: "75" → "75%", "-10 %" → "-10%"
        if ($this->filled('bagan_offset')) {
            $o = str_replace(' ', '', (string) $this->input('bagan_offset'));
            $rapi['bagan_offset'] = preg_match('/^-?\d+$/', $o) ? $o.'%' : $o;
        }
        $this->merge($rapi);
    }

    public function rules(): array
    {
        $id = $this->jabatan()?->id;

        $unikTanpaHuruf = fn (string $kolom, string $label) => function (string $a, mixed $v, Closure $fail) use ($id, $kolom, $label) {
            $ada = Jabatan::whereRaw("lower({$kolom}) = ?", [mb_strtolower((string) $v)])
                ->when($id, fn ($q) => $q->whereKeyNot($id))->exists();
            if ($ada) {
                $fail("{$label} \"{$v}\" sudah dipakai jabatan lain.");
            }
        };

        return [
            'nama' => ['required', 'string', 'max:100', $unikTanpaHuruf('nama', 'Nama jabatan')],
            'kode' => ['nullable', 'string', 'max:20', 'regex:/^[A-Z0-9][A-Z0-9.\-]*$/', $unikTanpaHuruf('kode', 'Kode')],
            'jabatan_atasan_id' => [
                'nullable', 'integer', Rule::exists('jabatan', 'id'),
                function (string $a, mixed $v, Closure $fail) use ($id) {
                    if (! $id) {
                        return;
                    }
                    if ((int) $v === $id) {
                        $fail('Jabatan tidak bisa menjadi atasan dirinya sendiri.');
                    } elseif (in_array((int) $v, $this->jabatan()->idTurunan(), true)) {
                        $fail('Atasan tidak boleh bawahan dari jabatan ini (struktur jadi melingkar).');
                    }
                },
            ],
            'status' => ['required', Rule::in(Jabatan::STATUS)],
            'tupoksi' => ['nullable', 'string', 'max:2000'],
            'bagan_tingkat' => ['nullable', 'integer', 'min:1', 'max:20'],
            'bagan_offset' => ['nullable', 'regex:/^-?\d{1,3}%$/'],
            'bagan_layout' => ['required', Rule::in(Jabatan::LAYOUT)],
            'bagan_warna' => ['required', 'regex:/^#[0-9A-F]{6}$/'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:9999'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama jabatan',
            'kode' => 'kode jabatan',
            'jabatan_atasan_id' => 'atasan',
            'tupoksi' => 'tupoksi',
            'bagan_tingkat' => 'tingkat bagan',
            'bagan_offset' => 'offset bagan',
            'bagan_layout' => 'layout bagan',
            'bagan_warna' => 'warna bagan',
            'urutan' => 'urutan tampil',
        ];
    }

    public function messages(): array
    {
        return [
            'kode.regex' => 'Kode jabatan hanya huruf, angka, titik, dan tanda hubung (mis. KAUR-KEU).',
            'bagan_offset.regex' => 'Offset bagan berupa angka persen, mis. 75% atau -10%.',
            'bagan_warna.regex' => 'Warna bagan harus kode heksadesimal, mis. #198754.',
        ];
    }
}
