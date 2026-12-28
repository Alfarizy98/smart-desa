<?php

namespace App\Http\Requests;

use App\Models\BantuanPenerima;
use App\Models\BantuanProgram;
use App\Models\Penduduk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class BantuanPenerimaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $ubah = $this->route('penerima') instanceof BantuanPenerima;

        return [
            // penerima tidak diganti; hapus lalu tambah bila keliru orang
            'penduduk_id' => $ubah ? ['exclude'] : ['required', 'integer'],
            'nomor_kartu' => ['nullable', 'string', 'max:50'],
            'tanggal_terdaftar' => ['nullable', 'date', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $v): void
    {
        $v->after(function (Validator $v) {
            if ($this->route('penerima') instanceof BantuanPenerima || $v->errors()->has('penduduk_id')) {
                return;
            }
            /** @var BantuanProgram $program */
            $program = $this->route('program');
            $p = Penduduk::query()->where('status_dasar', 'hidup')->find($this->integer('penduduk_id'));
            if (! $p) {
                $v->errors()->add('penduduk_id', 'Penduduk tidak ditemukan atau bukan warga desa yang masih hidup.');

                return;
            }
            $sudah = $program->penerima()->with('penduduk:id,nama')
                ->where(fn ($q) => $q->where('penduduk_id', $p->id)->when($program->isKeluarga() && $p->keluarga_id, fn ($q) => $q->orWhere('keluarga_id', $p->keluarga_id)))
                ->first();
            if ($program->isKeluarga() && ! $p->keluarga_id) {
                $v->errors()->add('penduduk_id', "{$p->nama} belum tercatat dalam Kartu Keluarga. Program ini bersasaran keluarga.");
            } elseif ($sudah && $sudah->penduduk_id === $p->id) {
                $v->errors()->add('penduduk_id', "{$p->nama} sudah terdaftar sebagai penerima program ini.");
            } elseif ($sudah) {
                $v->errors()->add('penduduk_id', 'KK '.($p->keluarga?->no_kk ?? '').' sudah terdaftar di program ini lewat '.($sudah->penduduk?->nama ?? 'anggota lain').'.');
            }
        });
    }

    /** Data siap simpan; KK diambil dari data penduduk untuk program bersasaran keluarga. */
    public function dataPenerima(BantuanProgram $program): array
    {
        $d = $this->validated();
        $data = [
            'nomor_kartu' => ($d['nomor_kartu'] ?? null) ?: null,
            'tanggal_terdaftar' => ($d['tanggal_terdaftar'] ?? null) ?: null,
            'keterangan' => ($d['keterangan'] ?? null) ?: null,
        ];
        if (isset($d['penduduk_id'])) {
            $p = Penduduk::findOrFail((int) $d['penduduk_id']);
            $data += ['penduduk_id' => $p->id, 'keluarga_id' => $program->isKeluarga() ? $p->keluarga_id : null];
        }

        return $data;
    }

    public function attributes(): array
    {
        return ['penduduk_id' => 'penerima', 'nomor_kartu' => 'nomor kartu peserta', 'tanggal_terdaftar' => 'tanggal terdaftar'];
    }
}
