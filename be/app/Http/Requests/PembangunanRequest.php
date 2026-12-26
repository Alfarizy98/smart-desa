<?php

namespace App\Http\Requests;

use App\Models\Pembangunan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PembangunanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // "Rp 125.000.000" / "125.000.000" → 125000000
        $anggaran = preg_replace('/\D/', '', (string) $this->input('anggaran'));
        $this->merge([
            'anggaran' => $anggaran === '' ? null : $anggaran,
            'hapus_foto' => $this->boolean('hapus_foto'),
            'latitude' => trim((string) $this->input('latitude')) ?: null,
            'longitude' => trim((string) $this->input('longitude')) ?: null,
        ]);
    }

    public function rules(): array
    {
        $tahunMaks = (int) now()->year + 2;

        return [
            'judul' => ['required', 'string', 'max:150'],
            'bidang' => ['nullable', Rule::in(Pembangunan::BIDANG)],
            'tahun_anggaran' => ['required', 'integer', 'min:2000', "max:{$tahunMaks}"],
            'sumber_dana' => ['required', Rule::in(Pembangunan::SUMBER_DANA)],
            'anggaran' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'sifat_proyek' => ['required', Rule::in(Pembangunan::SIFAT)],
            'volume' => ['nullable', 'string', 'max:60'],
            'pelaksana' => ['nullable', 'string', 'max:150'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'wilayah_id' => ['nullable', 'integer', Rule::exists('wilayah', 'id')->where('level', 'dusun')],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'manfaat' => ['nullable', 'string', 'max:2000'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'status_publikasi' => ['required', Rule::in(Pembangunan::STATUS_PUBLIKASI)],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'foto_media' => ['nullable', 'integer', Rule::exists('media', 'id')->where(fn ($q) => $q->where('mime', 'like', 'image/%'))],
            'hapus_foto' => ['boolean'],
        ];
    }

    /** Kolom tabel pembangunan saja (tanpa field berkas). */
    public function dataKegiatan(): array
    {
        return collect($this->validated())
            ->except(['foto', 'foto_media', 'hapus_foto'])
            ->map(fn ($v) => $v === '' ? null : $v)
            ->all();
    }

    public function attributes(): array
    {
        return [
            'judul' => 'nama kegiatan', 'tahun_anggaran' => 'tahun anggaran', 'sumber_dana' => 'sumber dana',
            'sifat_proyek' => 'sifat proyek', 'tanggal_mulai' => 'tanggal mulai', 'tanggal_selesai' => 'target selesai',
            'wilayah_id' => 'dusun', 'lokasi' => 'rincian lokasi', 'status_publikasi' => 'status publikasi',
            'foto' => 'foto kegiatan', 'foto_media' => 'foto dari Media & Library',
        ];
    }

    public function messages(): array
    {
        return [
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
            'tanggal_selesai.after_or_equal' => 'Target selesai tidak boleh sebelum tanggal mulai.',
            'latitude.required_with' => 'Isi latitude dan longitude sekaligus, atau klik titik di peta.',
            'longitude.required_with' => 'Isi latitude dan longitude sekaligus, atau klik titik di peta.',
        ];
    }
}
