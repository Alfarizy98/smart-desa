<?php

namespace App\Http\Requests;

use App\Models\Lembaga;
use App\Models\LembagaAnggota;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Tambah anggota: penduduk_id wajib (warga, masih hidup, belum jadi anggota lembaga ini).
 * Ubah anggota: penduduknya tetap, hanya jabatan & data keanggotaan. Ketua hanya satu per lembaga.
 */
class LembagaAnggotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function lembaga(): Lembaga
    {
        return $this->route('lembaga');
    }

    private function anggota(): ?LembagaAnggota
    {
        $a = $this->route('anggota');

        return $a instanceof LembagaAnggota ? $a : null;
    }

    protected function prepareForValidation(): void
    {
        $jabatan = preg_replace('/\s+/', ' ', trim((string) $this->input('jabatan')));
        // "ketua" / "KETUA" → bentuk baku
        foreach (Lembaga::JABATAN as $baku) {
            if (strcasecmp($jabatan, $baku) === 0) {
                $jabatan = $baku;
            }
        }
        $this->merge(['jabatan' => $jabatan]);
    }

    public function rules(): array
    {
        $lembaga = $this->lembaga();
        $anggota = $this->anggota();

        return [
            // Saat ubah, penduduk tidak bisa diganti → field diabaikan (bukan divalidasi).
            'penduduk_id' => $anggota ? ['exclude'] : ['required', 'integer',
                Rule::exists('penduduk', 'id')->where('status_warga', 'warga')->where('status_dasar', 'hidup'),
                Rule::unique('lembaga_anggota', 'penduduk_id')->where('lembaga_id', $lembaga->id)],
            'jabatan' => ['required', 'string', 'max:60',
                function (string $a, mixed $v, Closure $fail) use ($lembaga, $anggota) {
                    if ($v !== 'Ketua') {
                        return;
                    }
                    $ada = LembagaAnggota::where('lembaga_id', $lembaga->id)->where('jabatan', 'Ketua')
                        ->when($anggota, fn ($q) => $q->whereKeyNot($anggota->id))->with('penduduk:id,nama')->first();
                    if ($ada) {
                        $fail("Lembaga ini sudah punya Ketua ({$ada->penduduk?->nama}). Ubah jabatan ketua lama lebih dulu.");
                    }
                }],
            'no_anggota' => ['nullable', 'string', 'max:30'],
            'no_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_bergabung' => ['nullable', 'date', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function dataAnggota(): array
    {
        return collect($this->validated())
            ->map(fn ($v) => $v === '' ? null : $v)->all();
    }

    public function attributes(): array
    {
        return ['penduduk_id' => 'penduduk', 'no_anggota' => 'nomor anggota', 'no_sk' => 'nomor SK', 'tanggal_bergabung' => 'tanggal bergabung'];
    }

    public function messages(): array
    {
        return [
            'penduduk_id.required' => 'Pilih penduduk yang akan dijadikan anggota.',
            'penduduk_id.exists' => 'Anggota harus warga desa yang masih hidup.',
            'penduduk_id.unique' => 'Penduduk ini sudah menjadi anggota lembaga ini.',
            'tanggal_bergabung.before_or_equal' => 'Tanggal bergabung tidak boleh di masa depan.',
        ];
    }
}
