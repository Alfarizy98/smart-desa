<?php

namespace App\Http\Requests;

use App\Models\IdentitasDesa;
use App\Models\PemerintahDesa;
use App\Models\JenisSurat;
use App\Models\Penduduk;
use App\Models\PermohonanSurat;
use App\Services\SuratService;
use App\Support\KodeIsianRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Form cetak surat (langkah 2): nomor, tanggal, pemohon, keperluan, penanda
 * tangan + input dinamis untuk kode isian manual yang dipakai template.
 */
class CetakSuratRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function jenis(): JenisSurat
    {
        return $this->route('jenisSurat');
    }

    /**
     * Pilihan penanda tangan: perangkat AKTIF di Pemerintah Desa pada jabatan berkode
     * KADES / SEKDES (nama bergelar). Jabatan kosong → cadangan dari Identitas Desa.
     * jabatan dipakai kode [jabatan_kades]; template menulis "[jabatan_kades] [nama_desa]".
     *
     * @return array<string, array{nama: string, jabatan: string, label: string}>
     */
    public static function penandatangan(?IdentitasDesa $d = null): array
    {
        $d ??= IdentitasDesa::ambil();
        $sebutan = $d->sebutan_desa;
        $kades = PemerintahDesa::pemegang(PemerintahDesa::KODE_KADES)?->nama_lengkap ?? $d->nama_kepala_desa;
        $sekdes = PemerintahDesa::pemegang(PemerintahDesa::KODE_SEKDES)?->nama_lengkap ?? $d->nama_sekretaris;
        $opsi = [];
        if ($kades) {
            $opsi['kades'] = ['nama' => $kades, 'jabatan' => "Kepala {$sebutan}",
                'label' => "{$kades} — Kepala {$sebutan}"];
        }
        if ($sekdes) {
            $opsi['sekdes'] = ['nama' => $sekdes, 'jabatan' => "Sekretaris {$sebutan}",
                'label' => "a.n. Kepala {$sebutan} — {$sekdes} (Sekretaris {$sebutan})"];
        }

        return $opsi;
    }

    public function rules(): array
    {
        $rules = [
            'nomor_urut' => ['required', 'integer', 'min:1', 'max:99999'],
            'tanggal_surat' => ['required', 'date_format:Y-m-d'],
            'penduduk_id' => ['required', 'integer', Rule::exists('penduduk', 'id')],
            'keperluan' => ['required', 'string', 'max:255'],
            'ttd' => ['required', Rule::in(array_keys(self::penandatangan()))],
            'manual' => ['nullable', 'array'],
            // permohonan yg dijawab surat ini: harus jenis sama & masih Sedang Diperiksa
            'permohonan_id' => ['nullable', 'integer', Rule::exists('permohonan_surat', 'id')
                ->where('jenis_surat_id', $this->jenis()->id)->where('status', PermohonanSurat::DIPERIKSA)],
        ];
        foreach (KodeIsianRegistry::manualDalam($this->jenis()->template_html) as $k) {
            $rules["manual.{$k->kode}"] = ['required', 'string', 'max:255'];
        }

        return $rules;
    }

    public function attributes(): array
    {
        $attr = [
            'nomor_urut' => 'nomor urut', 'tanggal_surat' => 'tanggal surat',
            'penduduk_id' => 'pemohon', 'ttd' => 'penanda tangan', 'permohonan_id' => 'permohonan',
        ];
        foreach (KodeIsianRegistry::manualDalam($this->jenis()->template_html) as $k) {
            $attr["manual.{$k->kode}"] = strtolower($k->keterangan);
        }

        return $attr;
    }

    public function withValidator(Validator $v): void
    {
        $v->after(function (Validator $v) {
            if ($v->errors()->hasAny(['nomor_urut', 'tanggal_surat', 'penduduk_id'])) {
                return;
            }
            $tahun = Carbon::parse($this->input('tanggal_surat'))->year;
            if (app(SuratService::class)->nomorTerpakai($tahun, (int) $this->input('nomor_urut'))) {
                $v->errors()->add('nomor_urut', "Nomor urut {$this->input('nomor_urut')} tahun {$tahun} sudah dipakai. "
                    .'Nomor berikutnya: '.app(SuratService::class)->nomorBerikutnya($tahun).'.');
            }
            $pemohon = Penduduk::semua()->find($this->input('penduduk_id'));
            if ($pemohon?->isNonWarga() && ! $this->jenis()->boleh_non_warga) {
                $v->errors()->add('penduduk_id', "{$this->jenis()->nama} hanya untuk warga desa; pemohon ini non-warga.");
            }
        });
    }

    /** Draf yang disimpan di session sampai surat diterbitkan. */
    public function draf(): array
    {
        $v = $this->validated();

        return [
            'nomor_urut' => (int) $v['nomor_urut'],
            'tanggal_surat' => $v['tanggal_surat'],
            'penduduk_id' => (int) $v['penduduk_id'],
            'keperluan' => $v['keperluan'],
            'ttd' => $v['ttd'],
            'penandatangan' => array_intersect_key(self::penandatangan()[$v['ttd']], array_flip(['nama', 'jabatan'])),
            'manual' => array_map('trim', $v['manual'] ?? []),
            'permohonan_id' => isset($v['permohonan_id']) ? (int) $v['permohonan_id'] : null,
        ];
    }
}
