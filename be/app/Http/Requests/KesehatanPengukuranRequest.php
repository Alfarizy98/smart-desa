<?php

namespace App\Http\Requests;

use App\Models\KesehatanPengukuran;
use App\Models\Penduduk;
use App\Support\Antropometri;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class KesehatanPengukuranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function pengukuran(): ?KesehatanPengukuran
    {
        $p = $this->route('pengukuran');

        return $p instanceof KesehatanPengukuran ? $p : null;
    }

    protected function prepareForValidation(): void
    {
        $angka = fn ($v) => ($v = trim(str_replace(',', '.', (string) $v))) === '' ? null : $v;
        $this->merge([
            'berat_badan' => $angka($this->input('berat_badan')),
            'tinggi_badan' => $angka($this->input('tinggi_badan')),
            'lingkar_kepala' => $angka($this->input('lingkar_kepala')),
            'lila' => $angka($this->input('lila')),
            'cara_ukur' => $angka($this->input('tinggi_badan')) === null ? null : $this->input('cara_ukur'),
            'vitamin_a' => $this->boolean('vitamin_a'),
            'asi_eksklusif' => $this->filled('asi_eksklusif') ? $this->boolean('asi_eksklusif') : null,
            'posyandu_id' => $this->input('posyandu_id') ?: null,
        ]);
    }

    public function rules(): array
    {
        $p = $this->pengukuran();

        return [
            'penduduk_id' => $p ? ['exclude'] : ['required', 'integer',
                Rule::exists('penduduk', 'id')->where('status_warga', Penduduk::WARGA)->where('status_dasar', 'hidup')],
            // unik per anak per tanggal dicek di withValidator (kolom date tersimpan 'Y-m-d 00:00:00')
            'tanggal_ukur' => ['required', 'date', 'before_or_equal:today'],
            'posyandu_id' => ['nullable', 'integer', Rule::exists('lembaga', 'id')->where('kategori', 'Posyandu')],
            'berat_badan' => ['required', 'numeric', 'min:0.5', 'max:60'],
            'tinggi_badan' => ['nullable', 'numeric', 'min:30', 'max:130'],
            'cara_ukur' => ['nullable', 'required_with:tinggi_badan', Rule::in(Antropometri::CARA_UKUR)],
            'lingkar_kepala' => ['nullable', 'numeric', 'min:20', 'max:60'],
            'lila' => ['nullable', 'numeric', 'min:5', 'max:30'],
            'vitamin_a' => ['boolean'],
            'asi_eksklusif' => ['nullable', 'boolean'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if ($v->errors()->hasAny(['penduduk_id', 'tanggal_ukur'])) {
                return;
            }
            $anak = Penduduk::semua()->find($this->pengukuran()?->penduduk_id ?? $this->input('penduduk_id'));
            if (! $anak?->tanggal_lahir) {
                $v->errors()->add('penduduk_id', 'Tanggal lahir anak belum diisi di data penduduk.');

                return;
            }
            $tgl = Carbon::parse($this->input('tanggal_ukur'));
            $sudahAda = KesehatanPengukuran::where('penduduk_id', $anak->id)->whereDate('tanggal_ukur', $tgl->toDateString())
                ->when($this->pengukuran(), fn ($q, $p) => $q->whereKeyNot($p->id))->exists();
            if ($sudahAda) {
                $v->errors()->add('tanggal_ukur', 'Anak ini sudah punya data pengukuran pada tanggal tersebut.');

                return;
            }
            $hari = $anak->tanggal_lahir->diffInDays($tgl, false);
            if ($hari < 0) {
                $v->errors()->add('tanggal_ukur', 'Tanggal ukur tidak boleh sebelum tanggal lahir anak.');
            } elseif ($hari > Antropometri::UMUR_MAKS_HARI) {
                $v->errors()->add('tanggal_ukur', 'Pada tanggal tersebut umur anak sudah lebih dari 60 bulan (bukan balita).');
            }
        });
    }

    public function attributes(): array
    {
        return ['penduduk_id' => 'balita', 'tanggal_ukur' => 'tanggal ukur', 'berat_badan' => 'berat badan',
            'tinggi_badan' => 'panjang/tinggi badan', 'cara_ukur' => 'cara ukur', 'lingkar_kepala' => 'lingkar kepala', 'lila' => 'LiLA'];
    }

    public function messages(): array
    {
        return ['penduduk_id.exists' => 'Pilih balita dari data warga yang masih hidup.'];
    }
}
