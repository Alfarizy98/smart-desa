<?php

namespace App\Http\Requests;

use App\Models\Sotk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Simpan seluruh bagan SOTK sekaligus. Input per slot:
 *   manual   : slot[<slot>][jabatan|nama|nipd|hp|kosong|pemerintah_desa_id|hapus_foto], foto[<slot>]
 *   otomatis : slot[<slot>][hp|pemerintah_desa_id|hapus_foto], foto[<slot>] — sisanya dari Perangkat Desa
 */
class SotkRequest extends FormRequest
{
    /** @var array<string, Sotk>|null */
    private ?array $slot = null;

    /** @return array<string, Sotk> */
    private function slot(): array
    {
        return $this->slot ??= Sotk::semua()->all();
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $r = [
            'slot' => ['required', 'array'],
            'foto' => ['nullable', 'array'],
        ];
        foreach ($this->slot() as $s => $row) {
            $r["slot.$s"] = [$row->isOtomatis() ? 'nullable' : 'required', 'array'];
            if (! $row->isOtomatis()) {
                $r["slot.$s.jabatan"] = ['required', 'string', 'max:100'];
                $r["slot.$s.nama"] = ['nullable', 'string', 'max:150'];
                $r["slot.$s.nipd"] = ['nullable', 'string', 'max:30'];
            }
            $r["slot.$s.hp"] = ['nullable', 'regex:/^\+?[0-9 ().-]{8,20}$/'];
            $r["slot.$s.kosong"] = ['nullable', 'boolean'];
            $r["slot.$s.hapus_foto"] = ['nullable', 'boolean'];
            $r["slot.$s.pemerintah_desa_id"] = ['nullable', 'integer', 'exists:pemerintah_desa,id'];
            $r["foto.$s"] = ['nullable', 'image', 'max:2048'];
        }

        return $r;
    }

    /** Slot manual yang tidak ditandai lowong wajib punya nama. */
    public function after(): array
    {
        return [function (Validator $v) {
            foreach ($this->slot() as $s => $row) {
                if ($row->isOtomatis()) {
                    continue;
                }
                $isi = $this->input("slot.$s", []);
                if (empty($isi['kosong']) && trim((string) ($isi['nama'] ?? '')) === '') {
                    $v->errors()->add("slot.$s.nama", 'Nama '.$this->labelSlot($s).' wajib diisi, atau centang "Lowong".');
                }
            }
        }];
    }

    public function attributes(): array
    {
        $a = [];
        foreach (array_keys($this->slot()) as $s) {
            $l = $this->labelSlot($s);
            $a["slot.$s.jabatan"] = "jabatan $l";
            $a["slot.$s.nama"] = "nama $l";
            $a["slot.$s.nipd"] = "NIPD $l";
            $a["slot.$s.hp"] = "No. HP $l";
            $a["slot.$s.pemerintah_desa_id"] = "perangkat $l";
            $a["foto.$s"] = "foto $l";
        }

        return $a;
    }

    public function messages(): array
    {
        return ['regex' => 'Format :attribute tidak valid (angka, 8–20 karakter).'];
    }

    private function labelSlot(string $s): string
    {
        $jab = trim((string) $this->input("slot.$s.jabatan", ''));

        return mb_strtolower($jab !== '' ? $jab : $this->slot()[$s]->jabatan);
    }
}
