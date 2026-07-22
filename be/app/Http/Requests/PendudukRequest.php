<?php

namespace App\Http\Requests;

use App\Models\Penduduk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PendudukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var Penduduk|null $penduduk */
        $penduduk = $this->route('penduduk');

        $ref = fn (string $kategori) => Rule::exists('referensi', 'nama')
            ->where('kategori', $kategori);

        return [
            // Identitas
            'nama' => ['required', 'string', 'max:150'],
            'nik' => ['nullable', 'digits:16', Rule::unique('penduduk', 'nik')->ignore($penduduk)],
            'tag_id_card' => ['nullable', 'string', 'max:30'],
            'ktp_el' => ['required', $ref('ktp_el')],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
            'akta_lahir' => ['nullable', 'string', 'max:60'],
            'golongan_darah' => ['nullable', $ref('golongan_darah')],
            'agama' => ['required', $ref('agama')],
            'suku' => ['nullable', $ref('suku')],

            // Rincian kelahiran
            'waktu_lahir' => ['nullable', 'date_format:H:i'],
            'jenis_kelahiran' => ['nullable', $ref('jenis_kelahiran')],
            'anak_ke' => ['nullable', 'integer', 'min:0', 'max:30'],
            'tempat_dilahirkan' => ['nullable', $ref('tempat_dilahirkan')],
            'penolong_kelahiran' => ['nullable', $ref('penolong_kelahiran')],
            'berat_lahir' => ['nullable', 'numeric', 'min:0', 'max:9'],
            'panjang_lahir' => ['nullable', 'integer', 'min:0', 'max:99'],

            // Perkawinan
            'status_kawin' => ['required', $ref('status_kawin')],
            'akta_kawin' => ['nullable', 'string', 'max:60'],
            'tanggal_kawin' => ['nullable', 'date', 'before_or_equal:today'],
            'akta_cerai' => ['nullable', 'string', 'max:60'],
            'tanggal_cerai' => ['nullable', 'date', 'before_or_equal:today', 'after_or_equal:tanggal_kawin'],

            // Keluarga
            'no_kk' => ['nullable', 'digits:16'],
            'shdk' => ['required', $ref('shdk')],
            'nik_ayah' => ['nullable', 'digits:16'],
            'nama_ayah' => ['nullable', 'string', 'max:150'],
            'nik_ibu' => ['nullable', 'digits:16'],
            'nama_ibu' => ['nullable', 'string', 'max:150'],

            // Kewarganegaraan
            'kewarganegaraan' => ['required', $ref('kewarganegaraan')],
            'negara_asal' => ['nullable', 'string', 'max:60'],
            'no_paspor' => ['nullable', 'string', 'max:30'],
            'tanggal_akhir_paspor' => ['nullable', 'date'],
            'no_kitas' => ['nullable', 'string', 'max:30'],
            'tanggal_akhir_kitas' => ['nullable', 'date'],

            // Pendidikan & pekerjaan
            'pendidikan_kk' => ['nullable', $ref('pendidikan')],
            'pendidikan_ditempuh' => ['nullable', 'string', 'max:40'],
            'pekerjaan' => ['nullable', $ref('pekerjaan')],

            // Alamat (di-resolve ke wilayah_id oleh controller)
            'dusun' => ['required', Rule::exists('wilayah', 'nama')->where('level', 'dusun')],
            'rw' => ['required', 'string', 'max:5'],
            'rt' => ['required', 'string', 'max:5'],
            'alamat' => ['required', 'string', 'max:255'],
            'alamat_sebelumnya' => ['nullable', 'string', 'max:255'],
            'status_penduduk' => ['required', $ref('status_penduduk')],
            'status_dasar' => ['required', $ref('status_dasar')],

            // Kesehatan & sosial
            'cacat' => ['nullable', $ref('cacat')],
            'sakit_menahun' => ['nullable', $ref('sakit_menahun')],
            'akseptor_kb' => ['nullable', $ref('cara_kb')],
            'hamil' => ['nullable', Rule::in(['Ya', 'Tidak'])],
            'jumlah_anak' => ['nullable', 'integer', 'min:0', 'max:30'],
            'jenis_asuransi' => ['nullable', $ref('asuransi')],
            'no_asuransi' => ['nullable', 'string', 'max:30'],
            'bpjs_ketenagakerjaan' => ['nullable', 'string', 'max:30'],

            // Kontak
            'telepon' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:100'],
            'telegram' => ['nullable', 'string', 'max:50'],
            'foto' => ['nullable', 'image', 'max:2048'], // maks. 2 MB sesuai hint FE
        ];
    }

    public function attributes(): array
    {
        return [
            'nik' => 'NIK',
            'no_kk' => 'No. KK',
            'shdk' => 'SHDK',
            'ktp_el' => 'status rekam KTP-el',
            'pendidikan_kk' => 'pendidikan dalam KK',
            'dusun' => 'dusun',
            'rw' => 'RW',
            'rt' => 'RT',
        ];
    }
}
