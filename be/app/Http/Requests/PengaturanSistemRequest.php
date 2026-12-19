<?php

namespace App\Http\Requests;

use App\Models\PengaturanSistem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PengaturanSistemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_aplikasi' => ['required', 'string', 'max:100'],
            'tagline' => ['required', 'string', 'max:150'],
            'deskripsi_singkat' => ['nullable', 'string', 'max:255'],
            'teks_footer' => ['nullable', 'string', 'max:150'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimes:png,ico,jpg,jpeg,webp', 'max:512'],
            'hapus_logo' => ['nullable', 'boolean'],
            'hapus_favicon' => ['nullable', 'boolean'],

            'zona_waktu' => ['required', Rule::in(array_keys(PengaturanSistem::ZONA_WAKTU))],
            'format_tanggal' => ['required', Rule::in(array_keys(PengaturanSistem::FORMAT_TANGGAL))],
            'per_halaman_default' => ['required', 'integer', Rule::in(PengaturanSistem::PER_HALAMAN)],

            'maks_percobaan_login' => ['required', 'integer', 'min:3', 'max:20'],
            'durasi_kunci_menit' => ['required', 'integer', 'min:1', 'max:60'],
            'panjang_sandi_min' => ['required', 'integer', 'min:6', 'max:32'],

            'mode_pemeliharaan' => ['nullable', 'boolean'],
            'pesan_pemeliharaan' => ['nullable', 'string', 'max:255'],
            'kontak_bantuan' => ['nullable', 'string', 'max:100'],
            'tautan_bantuan' => ['nullable', 'url', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_aplikasi' => 'nama aplikasi',
            'tagline' => 'tagline',
            'deskripsi_singkat' => 'deskripsi singkat',
            'teks_footer' => 'teks footer',
            'zona_waktu' => 'zona waktu',
            'format_tanggal' => 'format tanggal',
            'per_halaman_default' => 'baris per halaman bawaan',
            'maks_percobaan_login' => 'maksimal percobaan login',
            'durasi_kunci_menit' => 'durasi penguncian',
            'panjang_sandi_min' => 'panjang kata sandi minimal',
            'pesan_pemeliharaan' => 'pesan pemeliharaan',
            'kontak_bantuan' => 'kontak bantuan',
            'tautan_bantuan' => 'tautan pusat bantuan',
        ];
    }
}
