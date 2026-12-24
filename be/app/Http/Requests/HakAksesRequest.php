<?php

namespace App\Http\Requests;

use App\Models\HakAkses;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Tambah/Ubah hak akses + matriks izin perm[<modul>][] = lihat|tambah|ubah|hapus.
 * Peran inti (Super Admin) selalu Aktif & berizin penuh (matriksnya diabaikan).
 * Selain Super Admin hanya bisa mengelola peran & memberi izin sebatas izinnya sendiri.
 * Peran milik akun sendiri tidak bisa dinonaktifkan / dicabut izin kelola penggunanya.
 */
class HakAksesRequest extends FormRequest
{
    public function authorize(): Response
    {
        $hak = $this->route('hakAkses');

        return ! $hak instanceof HakAkses || $this->user()->bolehBerikan($hak)
            ? Response::allow()
            : Response::deny('Hak akses ini memiliki izin yang melebihi izin Anda. Hanya Super Admin yang dapat mengubahnya.');
    }

    public function rules(): array
    {
        /** @var HakAkses|null $hak */
        $hak = $this->route('hakAkses');

        return [
            'nama' => ['required', 'string', 'max:60', Rule::unique('hak_akses', 'nama')->ignore($hak)],
            'jabatan_id' => ['nullable', 'integer', Rule::exists('jabatan', 'id')],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['Aktif', 'Nonaktif'])],
            'perm' => ['nullable', 'array'],
            'perm.*' => ['array'],
            'perm.*.*' => [Rule::in(array_keys(HakAkses::AKSI))],
        ];
    }

    public function attributes(): array
    {
        return ['nama' => 'nama hak akses', 'jabatan_id' => 'jabatan', 'perm' => 'matriks izin', 'perm.*.*' => 'izin'];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            foreach (array_keys((array) $this->input('perm', [])) as $modul) {
                if (! isset(HakAkses::daftarModul()[$modul])) {
                    $v->errors()->add('perm', "Modul \"{$modul}\" tidak dikenal.");
                }
            }

            if (! $this->user()->mencakupIzin(HakAkses::normalisasiIzin($this->input('perm', [])))) {
                $v->errors()->add('perm', 'Anda hanya bisa memberikan izin yang Anda miliki sendiri.');
            }

            /** @var HakAkses|null $hak */
            $hak = $this->route('hakAkses');
            if (! $hak) {
                return;
            }
            if ($hak->inti && $this->input('status') !== 'Aktif') {
                $v->errors()->add('status', 'Hak akses inti (Super Admin) tidak dapat dinonaktifkan.');
            }
            if (! $hak->inti && $this->user()->hak_akses_id === $hak->id) {
                if ($this->input('status') !== 'Aktif') {
                    $v->errors()->add('status', 'Anda tidak bisa menonaktifkan hak akses yang sedang Anda pakai.');
                }
                $izin = HakAkses::normalisasiIzin($this->input('perm', []));
                if (! in_array('ubah', $izin['pengguna'] ?? [], true)) {
                    $v->errors()->add('perm', 'Anda tidak bisa mencabut izin Ubah "Pengguna & Hak Akses" dari hak akses yang sedang Anda pakai.');
                }
            }
        }];
    }
}
