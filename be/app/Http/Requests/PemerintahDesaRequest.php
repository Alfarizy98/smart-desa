<?php

namespace App\Http\Requests;

use App\Models\Jabatan;
use App\Models\PemerintahDesa;
use App\Models\Penduduk;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Simpan/ubah perangkat desa (pemerintah-desa-form.html).
 * Aturan bisnis:
 * - NIK wajib dari data penduduk (warga) → penduduk_id diisi controller.
 * - Tanggal SK pemberhentian sudah lewat/hari ini → status otomatis Nonaktif.
 * - Jabatan Kepala Desa / Sekretaris Desa (kode KADES/SEKDES) hanya boleh satu
 *   pemegang aktif — keduanya sumber penanda tangan surat.
 */
class PemerintahDesaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function perangkat(): ?PemerintahDesa
    {
        $p = $this->route('pemerintah_desa');

        return $p instanceof PemerintahDesa ? $p : null;
    }

    protected function prepareForValidation(): void
    {
        $rapi = [];
        foreach (['nama', 'gelar_depan', 'gelar_belakang', 'nama_dengan_gelar', 'tempat_lahir'] as $f) {
            if ($this->filled($f)) {
                $rapi[$f] = preg_replace('/\s+/', ' ', trim((string) $this->input($f)));
            }
        }
        if ($this->filled('nik')) {
            $rapi['nik'] = preg_replace('/\D/', '', (string) $this->input('nik'));
        }
        // SK pemberhentian berlaku → nonaktif (status mengikuti SK, bukan sebaliknya)
        $berhenti = (string) $this->input('tanggal_sk_pemberhentian');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $berhenti) && $berhenti <= now()->toDateString()) {
            $rapi['status_pegawai'] = 'Nonaktif';
        }
        $this->merge($rapi);
    }

    public function rules(): array
    {
        $ref = fn (string $kategori) => Rule::exists('referensi', 'nama')->where('kategori', $kategori);
        $jabatanLama = $this->perangkat()?->jabatan_id;

        return [
            'nik' => ['required', 'digits:16', Penduduk::ruleNikWarga()],
            'nama' => ['required', 'string', 'max:150'],
            'gelar_depan' => ['nullable', 'string', 'max:30'],
            'gelar_belakang' => ['nullable', 'string', 'max:50'],
            'nama_dengan_gelar' => ['nullable', 'string', 'max:200'],
            'tag_id_card' => ['nullable', 'string', 'max:30'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'jenis_kelamin' => ['required', Rule::in(array_keys(PemerintahDesa::JK))],
            'pendidikan' => ['nullable', 'string', $ref('pendidikan')],
            'agama' => ['nullable', 'string', $ref('agama')],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],

            'nipd' => ['nullable', 'string', 'max:30'],
            'nip' => ['nullable', 'string', 'max:30', 'regex:/^[0-9 \-]+$/'],
            'pangkat_golongan' => ['nullable', 'string', 'max:30'],
            'no_sk_pengangkatan' => ['nullable', 'string', 'max:100'],
            'tanggal_sk_pengangkatan' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'no_sk_pemberhentian' => ['nullable', 'string', 'max:100'],
            'tanggal_sk_pemberhentian' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_sk_pengangkatan'],
            'masa_jabatan' => ['nullable', 'string', 'max:150'],
            'status_pegawai' => ['required', Rule::in(PemerintahDesa::STATUS)],

            // Jabatan nonaktif tidak bisa dipilih — kecuali jabatan lama perangkat ini
            'jabatan_id' => ['required', 'integer',
                Rule::exists('jabatan', 'id')->where(fn ($q) => $q->where(fn ($w) => $w->where('status', 'Aktif')
                    ->when($jabatanLama, fn ($x) => $x->orWhere('id', $jabatanLama)))),
                $this->satuPemegangAktif()],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:9999'],
        ];
    }

    /** Kades & Sekdes: maksimal satu perangkat aktif (penanda tangan surat harus jelas). */
    private function satuPemegangAktif(): Closure
    {
        return function (string $a, mixed $v, Closure $fail) {
            if ($this->input('status_pegawai') !== 'Aktif') {
                return;
            }
            $j = Jabatan::find($v);
            if (! $j || ! in_array($j->kode, [PemerintahDesa::KODE_KADES, PemerintahDesa::KODE_SEKDES], true)) {
                return;
            }
            $lain = PemerintahDesa::aktif()->where('jabatan_id', $j->id)
                ->when($this->perangkat(), fn ($q, $p) => $q->whereKeyNot($p->id))->first();
            if ($lain) {
                $fail("Jabatan {$j->nama} masih dipegang {$lain->nama_lengkap} (aktif). "
                    .'Isi SK pemberhentian perangkat tersebut terlebih dahulu.');
            }
        };
    }

    public function attributes(): array
    {
        return [
            'nik' => 'NIK', 'nama' => 'nama', 'tanggal_lahir' => 'tanggal lahir', 'jenis_kelamin' => 'jenis kelamin',
            'nama_dengan_gelar' => 'nama dengan gelar', 'tag_id_card' => 'tag ID card', 'nipd' => 'NIPD', 'nip' => 'NIP',
            'pangkat_golongan' => 'pangkat/golongan', 'no_sk_pengangkatan' => 'nomor keputusan pengangkatan',
            'tanggal_sk_pengangkatan' => 'tanggal keputusan pengangkatan',
            'no_sk_pemberhentian' => 'nomor keputusan pemberhentian',
            'tanggal_sk_pemberhentian' => 'tanggal keputusan pemberhentian',
            'masa_jabatan' => 'masa jabatan', 'status_pegawai' => 'status pegawai', 'jabatan_id' => 'jabatan',
        ];
    }

    public function messages(): array
    {
        return [
            'nik.exists' => 'NIK tidak ditemukan pada data penduduk (warga). Pilih penduduk dari daftar.',
            'nip.regex' => 'NIP hanya boleh berisi angka, spasi, dan tanda hubung.',
            'jabatan_id.exists' => 'Pilih jabatan aktif dari daftar.',
            'tanggal_sk_pemberhentian.after_or_equal' => 'Tanggal keputusan pemberhentian tidak boleh sebelum tanggal pengangkatan.',
        ];
    }
}
