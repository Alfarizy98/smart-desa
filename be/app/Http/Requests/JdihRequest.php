<?php

namespace App\Http\Requests;

use App\Models\JdihDokumen;
use App\Models\Media;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JdihRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tahunMaks = (int) now()->year + 2;

        return [
            'tipe_dokumen' => ['required', Rule::in(JdihDokumen::TIPE_DOKUMEN)],
            'jenis' => ['required', Rule::in(JdihDokumen::JENIS)],
            'nomor' => ['required', 'string', 'max:60'],
            'tahun' => ['required', 'integer', 'min:1945', "max:{$tahunMaks}"],
            'judul' => ['required', 'string', 'max:255'],

            'teu_badan' => ['nullable', 'string', 'max:150'],
            'tempat_penetapan' => ['nullable', 'string', 'max:100'],
            'tanggal_penetapan' => ['nullable', 'date'],
            'tanggal_pengundangan' => ['nullable', 'date'],
            'sumber' => ['nullable', 'string', 'max:150'],

            'bidang_hukum' => ['nullable', Rule::in(JdihDokumen::BIDANG_HUKUM)],
            'subjek' => ['nullable', 'string', 'max:255'],
            'bahasa' => ['nullable', 'string', 'max:40'],
            'abstrak' => ['nullable', 'string', 'max:5000'],
            'catatan' => ['nullable', 'string', 'max:2000'],

            'status_hukum' => ['required', Rule::in(array_keys(JdihDokumen::STATUS_HUKUM))],
            'status_publikasi' => ['required', Rule::in(JdihDokumen::STATUS_PUBLIKASI)],

            'file_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:'.Media::MAKS_PDF_KB],
            'file_media' => ['nullable', 'integer', Rule::exists('media', 'id'), function (string $attr, mixed $v, Closure $fail) {
                if ($v && ! Media::find($v)?->isPdf()) {
                    $fail('Berkas dari Media & Library harus berupa PDF.');
                }
            }],
            'hapus_file' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tipe_dokumen' => 'tipe dokumen',
            'jenis' => 'jenis peraturan',
            'nomor' => 'nomor peraturan',
            'tahun' => 'tahun',
            'judul' => 'judul dokumen',
            'teu_badan' => 'T.E.U. badan/pemrakarsa',
            'tempat_penetapan' => 'tempat penetapan',
            'tanggal_penetapan' => 'tanggal penetapan',
            'tanggal_pengundangan' => 'tanggal pengundangan',
            'sumber' => 'sumber (Lembaran/Berita Desa)',
            'bidang_hukum' => 'bidang hukum',
            'subjek' => 'subjek / kata kunci',
            'abstrak' => 'abstrak / materi pokok',
            'status_hukum' => 'status hukum',
            'status_publikasi' => 'status publikasi',
            'file_pdf' => 'berkas PDF',
        ];
    }
}
