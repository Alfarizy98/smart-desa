<?php

namespace App\Http\Requests;

use App\Models\JenisSurat;
use App\Models\Penduduk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Tambah/ubah permohonan surat (operator; status diatur lewat tombol aksi). */
class PermohonanSuratRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['no_hp' => preg_replace('/[\s\-]/', '', (string) $this->input('no_hp')) ?: null]);
    }

    public function rules(): array
    {
        return [
            'jenis_surat_id' => ['required', 'integer', Rule::exists('jenis_surat', 'id')->where('aktif', true)],
            // rule exists mentah tidak terkena WargaScope → warga & non-warga valid
            'penduduk_id' => ['required', 'integer', Rule::exists('penduduk', 'id')->where('status_dasar', 'hidup')],
            'no_hp' => ['nullable', 'regex:/^(\+62|0)8\d{7,12}$/'],
            'keperluan' => ['required', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['jenis_surat_id' => 'jenis surat', 'penduduk_id' => 'pemohon', 'no_hp' => 'no. HP'];
    }

    public function messages(): array
    {
        return [
            'jenis_surat_id.exists' => 'Jenis surat tidak ditemukan atau nonaktif.',
            'penduduk_id.exists' => 'Pemohon tidak ditemukan atau sudah tidak berstatus hidup.',
            'no_hp.regex' => 'No. HP harus nomor seluler Indonesia (08… / +628…).',
        ];
    }

    public function withValidator(Validator $v): void
    {
        $v->after(function (Validator $v) {
            if ($v->errors()->hasAny(['jenis_surat_id', 'penduduk_id'])) {
                return;
            }
            $jenis = JenisSurat::find($this->input('jenis_surat_id'));
            $pemohon = Penduduk::semua()->find($this->input('penduduk_id'));
            if ($pemohon->isNonWarga() && ! $jenis->boleh_non_warga) {
                $v->errors()->add('penduduk_id', "{$jenis->nama} hanya untuk warga desa; pemohon ini non-warga.");
            }
        });
    }

    /** Data siap simpan + snapshot jenis & pemohon. */
    public function dataPermohonan(): array
    {
        $v = $this->validated();
        $jenis = JenisSurat::findOrFail($v['jenis_surat_id']);
        $pemohon = Penduduk::semua()->findOrFail($v['penduduk_id']);

        return $v + [
            'nama_surat' => $jenis->nama,
            'nik_pemohon' => $pemohon->nik,
            'nama_pemohon' => $pemohon->nama,
        ];
    }
}
