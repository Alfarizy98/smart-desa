<?php

namespace App\Http\Requests;

use App\Models\Penduduk;
use App\Models\Wilayah;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Satu request untuk tiga level (dusun / rw / rt). Level ditentukan server:
 *  - tambah: dari `parent_id` (kosong → dusun; dusun → rw; rw → rt)
 *  - ubah  : level simpul yang diubah.
 * Nama field = atribut `name` form FE: `dusun`, `rw`, `rt`, `nik_ketua`.
 */
class WilayahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Simpul yang diubah (null saat tambah). */
    public function simpul(): ?Wilayah
    {
        $w = $this->route('wilayah');

        return $w instanceof Wilayah ? $w : null;
    }

    public function induk(): ?Wilayah
    {
        if ($this->simpul()) {
            return $this->simpul()->parent;
        }

        return $this->filled('parent_id') ? Wilayah::find($this->input('parent_id')) : null;
    }

    public function level(): string
    {
        if ($this->simpul()) {
            return $this->simpul()->level;
        }

        return $this->induk() ? (Wilayah::ANAK[$this->induk()->level] ?? 'rt') : 'dusun';
    }

    protected function prepareForValidation(): void
    {
        // "4" → "004" agar RW/RT tidak dobel ("4" vs "004"); dusun cukup dirapikan spasinya
        $rapikan = [];
        foreach (['rw', 'rt'] as $f) {
            if ($this->filled($f)) {
                $rapikan[$f] = Wilayah::normalisasiNomor((string) $this->input($f));
            }
        }
        if ($this->filled('dusun')) {
            $rapikan['dusun'] = preg_replace('/\s+/', ' ', trim((string) $this->input('dusun')));
        }
        $this->merge($rapikan);
    }

    public function rules(): array
    {
        $level = $this->level();
        $induk = $this->induk();
        $id = $this->simpul()?->id;

        // Nama unik di antara saudara (case-insensitive: "dusun mawar" = "Dusun Mawar")
        $unik = function (string $attr, mixed $v, Closure $fail) use ($level, $induk, $id) {
            $ada = Wilayah::where('level', $level)
                ->when($induk, fn ($q) => $q->where('parent_id', $induk->id), fn ($q) => $q->whereNull('parent_id'))
                ->whereRaw('lower(nama) = ?', [mb_strtolower((string) $v)])
                ->when($id, fn ($q) => $q->whereKeyNot($id))
                ->exists();
            if ($ada) {
                $fail(Wilayah::LABEL[$level].' '.$v.' sudah ada'.($induk ? ' di '.$induk->label : '').'.');
            }
        };

        $aturan = [
            'parent_id' => [
                'nullable', 'integer',
                Rule::exists('wilayah', 'id')->whereIn('level', ['dusun', 'rw']),
                function (string $attr, mixed $v, Closure $fail) {
                    if (Wilayah::whereKey($v)->value('locked')) {
                        $fail('Wilayah LUAR DESA terkunci, tidak bisa ditambah RW/RT.');
                    }
                },
            ],
            'nik_ketua' => ['nullable', 'digits:16', Penduduk::ruleNikWarga()],
        ];

        $aturan[$level] = $level === 'dusun'
            ? ['required', 'string', 'max:100', $unik]
            : ['required', 'regex:/^\d{3}$/', 'not_in:000', $unik];

        return $aturan;
    }

    public function attributes(): array
    {
        return [
            'dusun' => 'nama dusun',
            'rw' => 'nomor RW',
            'rt' => 'nomor RT',
            'nik_ketua' => 'ketua/kepala wilayah',
            'parent_id' => 'wilayah induk',
        ];
    }

    public function messages(): array
    {
        return [
            'rw.regex' => 'Nomor RW berupa angka 1–3 digit.',
            'rt.regex' => 'Nomor RT berupa angka 1–3 digit.',
            'rw.not_in' => 'Nomor RW tidak boleh 000.',
            'rt.not_in' => 'Nomor RT tidak boleh 000.',
            'nik_ketua.exists' => 'Ketua harus penduduk (warga) yang terdaftar.',
        ];
    }

    /** Kolom tabel wilayah dari isian tervalidasi. */
    public function dataWilayah(): array
    {
        $nik = $this->validated('nik_ketua');

        return [
            'nama' => $this->validated($this->level()),
            'ketua_id' => $nik ? Penduduk::where('nik', $nik)->value('id') : null,
        ];
    }
}
