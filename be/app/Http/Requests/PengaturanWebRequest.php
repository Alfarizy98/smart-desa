<?php

namespace App\Http\Requests;

use App\Models\PengaturanWeb;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PengaturanWebRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'tampil_statistik' => $this->boolean('tampil_statistik'),
            'tampil_peta' => $this->boolean('tampil_peta'),
            'tampil_kesehatan' => $this->boolean('tampil_kesehatan'),
            'hapus_gambar_hero' => $this->boolean('hapus_gambar_hero'),
        ]);
    }

    public function rules(): array
    {
        $url = ['nullable', 'string', 'max:255', 'regex:#^https?://[^\s]+$#i'];

        return [
            'judul_hero' => ['required', 'string', 'max:120'],
            'subjudul_hero' => ['nullable', 'string', 'max:200'],
            'gambar_hero' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'hapus_gambar_hero' => ['boolean'],
            'gambar_hero_media' => ['nullable', 'integer', 'exists:media,id'],
            'sekilas_info' => ['nullable', 'string', 'max:2000'],
            'judul_sambutan' => ['nullable', 'string', 'max:120'],
            'sambutan' => ['nullable', 'string', 'max:2000'],
            'artikel_per_halaman' => ['required', 'integer', Rule::in(PengaturanWeb::PER_HALAMAN)],
            'tampil_statistik' => ['boolean'],
            'tampil_peta' => ['boolean'],
            'tampil_kesehatan' => ['boolean'],
            'facebook' => $url,
            'instagram' => $url,
            'youtube' => $url,
            'whatsapp' => ['nullable', 'regex:/^\+?[0-9 \-]{8,20}$/'],
        ];
    }

    public function attributes(): array
    {
        return [
            'judul_hero' => 'judul utama', 'subjudul_hero' => 'subjudul', 'gambar_hero' => 'gambar latar',
            'sekilas_info' => 'sekilas info', 'judul_sambutan' => 'judul sambutan', 'sambutan' => 'teks sambutan',
            'artikel_per_halaman' => 'artikel per halaman', 'whatsapp' => 'nomor WhatsApp',
        ];
    }

    public function messages(): array
    {
        return [
            'facebook.regex' => 'Tautan Facebook harus diawali http:// atau https://.',
            'instagram.regex' => 'Tautan Instagram harus diawali http:// atau https://.',
            'youtube.regex' => 'Tautan YouTube harus diawali http:// atau https://.',
            'whatsapp.regex' => 'Nomor WhatsApp hanya angka (boleh diawali +), 8–20 digit.',
            'gambar_hero.max' => 'Ukuran gambar latar maksimal 4 MB.',
        ];
    }
}
