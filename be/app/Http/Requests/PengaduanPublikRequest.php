<?php

namespace App\Http\Requests;

use App\Models\Pengaduan;
use App\Models\Penduduk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Pengaduan dari form situs publik (tanpa login). */
class PengaduanPublikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $anonim = $this->boolean('anonim');
        $this->merge([
            'anonim' => $anonim,
            // Anonim = identitas benar-benar dibuang, bukan sekadar disembunyikan dari admin
            'nama_pelapor' => $anonim ? null : $this->input('nama_pelapor'),
            'nik_pelapor' => $anonim ? null : $this->input('nik_pelapor'),
            'kontak' => $anonim ? null : (preg_replace('/[\s\-]/', '', (string) $this->input('kontak')) ?: null),
        ]);
    }

    public function rules(): array
    {
        return [
            'situs_web' => ['prohibited'], // jebakan bot: kolom tersembunyi
            'anonim' => ['boolean'],
            'nama_pelapor' => [Rule::requiredIf(! $this->boolean('anonim')), 'nullable', 'string', 'max:150'],
            'nik_pelapor' => ['nullable', 'digits:16'],
            'kontak' => ['nullable', 'regex:/^(\+62|0)8\d{7,12}$/'],
            'kategori' => ['required', Rule::in(array_keys(Pengaduan::KATEGORI))],
            'wilayah_id' => ['nullable', 'integer', Rule::exists('wilayah', 'id')->where('level', 'dusun')->where('locked', false)],
            'judul' => ['required', 'string', 'min:5', 'max:200'],
            'isi' => ['required', 'string', 'min:20', 'max:3000'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'lampiran' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_pelapor' => 'nama', 'nik_pelapor' => 'NIK', 'kontak' => 'no. HP', 'wilayah_id' => 'dusun',
            'judul' => 'judul pengaduan', 'isi' => 'isi pengaduan', 'lampiran' => 'foto',
        ];
    }

    public function messages(): array
    {
        return [
            'kontak.regex' => 'No. HP harus nomor seluler Indonesia (08… / +628…).',
            'nama_pelapor.required' => 'Isi nama Anda, atau centang "Kirim sebagai anonim".',
            'situs_web.prohibited' => 'Kiriman tidak dapat diproses.',
            'lampiran.uploaded' => 'Foto gagal diunggah. Ukuran maksimal 2 MB.',
        ];
    }

    /** Kolom siap simpan (tanpa kode & lampiran). */
    public function dataPengaduan(): array
    {
        $d = collect($this->validated())->except(['situs_web', 'lampiran'])->all();

        // NIK tidak dibuktikan di form ini → tautkan ke penduduk hanya bila namanya juga cocok
        $penduduk = empty($d['nik_pelapor']) ? null : Penduduk::semua()->where('nik', $d['nik_pelapor'])->first(['id', 'nama']);
        $sama = $penduduk && mb_strtolower(trim($penduduk->nama)) === mb_strtolower(trim($d['nama_pelapor']));

        return $d + ['penduduk_id' => $sama ? $penduduk->id : null];
    }
}
