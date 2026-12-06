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

        // Non-warga (pemohon surat dari luar desa) cukup nama; NIK opsional.
        // Field yang wajib bagi warga menjadi opsional untuk non-warga.
        $wajib = $this->nonWarga() ? 'nullable' : 'required';

        return [
            'status_warga' => ['required', Rule::in([Penduduk::WARGA, Penduduk::NON_WARGA])],

            // Identitas
            'nama' => ['required', 'string', 'max:150'],
            'nik' => ['nullable', 'digits:16', Rule::unique('penduduk', 'nik')->ignore($penduduk)],
            'tag_id_card' => ['nullable', 'string', 'max:30'],
            'ktp_el' => [$wajib, $ref('ktp_el')],
            'jenis_kelamin' => [$wajib, Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
            'akta_lahir' => ['nullable', 'string', 'max:60'],
            'golongan_darah' => ['nullable', $ref('golongan_darah')],
            'agama' => [$wajib, $ref('agama')],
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
            'status_kawin' => [$wajib, $ref('status_kawin')],
            'akta_kawin' => ['nullable', 'string', 'max:60'],
            'tanggal_kawin' => ['nullable', 'date', 'before_or_equal:today'],
            'akta_cerai' => ['nullable', 'string', 'max:60'],
            'tanggal_cerai' => ['nullable', 'date', 'before_or_equal:today', 'after_or_equal:tanggal_kawin'],

            // Keluarga
            'no_kk' => ['nullable', 'digits:16'],
            'shdk' => [$wajib, $ref('shdk')],
            'nik_ayah' => ['nullable', 'digits:16'],
            'nama_ayah' => ['nullable', 'string', 'max:150'],
            'nik_ibu' => ['nullable', 'digits:16'],
            'nama_ibu' => ['nullable', 'string', 'max:150'],

            // Kewarganegaraan
            'kewarganegaraan' => [$wajib, $ref('kewarganegaraan')],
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
            'dusun' => [$wajib, Rule::exists('wilayah', 'nama')->where('level', 'dusun')],
            'rw' => [$wajib, 'string', 'max:5'],
            'rt' => [$wajib, 'string', 'max:5'],
            'alamat' => [$wajib, 'string', 'max:255'],
            'alamat_sebelumnya' => ['nullable', 'string', 'max:255'],
            'status_penduduk' => [$wajib, $ref('status_penduduk')],
            'status_dasar' => [$wajib, $ref('status_dasar')],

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

    public function nonWarga(): bool
    {
        return $this->input('status_warga') === Penduduk::NON_WARGA;
    }

    /** Data lama/form tanpa pilihan status → anggap warga (perilaku sebelum ada non-warga). */
    protected function prepareForValidation(): void
    {
        if (! $this->filled('status_warga')) {
            $this->merge(['status_warga' => Penduduk::WARGA]);
        }
    }

    /**
     * "Jadikan Warga" (non-warga → warga) dicatat sebagai Mutasi Pindah Masuk,
     * yang butuh NIK. Wajibkan NIK pada transisi ini.
     */
    public function withValidator($validator): void
    {
        $penduduk = $this->route('penduduk');
        $validator->sometimes('nik', 'required', fn () => $penduduk instanceof Penduduk
            && $penduduk->isNonWarga() && ! $this->nonWarga());
    }

    public function attributes(): array
    {
        return [
            'nik' => 'NIK',
            'status_warga' => 'jenis penduduk',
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
