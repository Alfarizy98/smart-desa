<?php

namespace App\Http\Requests;

use App\Models\HakAkses;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/**
 * Tambah/Ubah pengguna (modal). Kata sandi hanya saat tambah (ubah memakai
 * aksi Reset Kata Sandi). Penjaga: akun sendiri tidak bisa mengubah peran/status
 * sendiri, Super Admin aktif terakhir tidak boleh hilang, dan selain Super Admin
 * hanya bisa mengelola akun/peran yang izinnya tidak melebihi izinnya sendiri.
 */
class PenggunaRequest extends FormRequest
{
    public function authorize(): Response
    {
        $target = $this->route('pengguna');

        return ! $target instanceof User || $this->user()->bolehKelola($target)
            ? Response::allow()
            : Response::deny('Akun ini memiliki izin yang lebih tinggi dari Anda. Hanya Super Admin yang dapat mengubahnya.');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => strtolower(trim((string) $this->input('username'))),
            'email' => strtolower(trim((string) $this->input('email'))),
        ]);
    }

    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->route('pengguna');

        return [
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'regex:/^[a-z0-9._-]{3,50}$/', Rule::unique('users', 'username')->ignore($user)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user)],
            'password' => $user ? ['prohibited'] : ['required', 'confirmed', Password::min(8)],
            'hak_akses_id' => ['required', 'integer', Rule::exists('hak_akses', 'id')],
            'status' => ['required', Rule::in(['Aktif', 'Nonaktif'])],
        ];
    }

    public function messages(): array
    {
        return [
            'username.regex' => 'Username 3–50 karakter: huruf kecil, angka, titik, garis bawah, atau tanda hubung.',
        ];
    }

    public function attributes(): array
    {
        return ['nama' => 'nama lengkap', 'hak_akses_id' => 'hak akses', 'password' => 'kata sandi'];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            /** @var User|null $user */
            $user = $this->route('pengguna');
            $peran = HakAkses::find($this->integer('hak_akses_id'));

            // Peran Nonaktif tidak boleh diberikan (kecuali memang sudah peran akun itu).
            if ($peran->status !== 'Aktif' && $user?->hak_akses_id !== $peran->id) {
                $v->errors()->add('hak_akses_id', "Hak akses {$peran->nama} sedang Nonaktif dan tidak bisa diberikan.");
            }

            if ($user?->hak_akses_id !== $peran->id && ! $this->user()->bolehBerikan($peran)) {
                $v->errors()->add('hak_akses_id', "Anda tidak bisa memberikan hak akses {$peran->nama} karena izinnya melebihi izin Anda.");
            }

            if (! $user) {
                return;
            }

            if ($user->is($this->user())) {
                if ($user->hak_akses_id !== $peran->id) {
                    $v->errors()->add('hak_akses_id', 'Anda tidak bisa mengubah hak akses akun Anda sendiri.');
                }
                if ($this->input('status') !== 'Aktif') {
                    $v->errors()->add('status', 'Anda tidak bisa menonaktifkan akun Anda sendiri.');
                }
            }

            $tetapSuperAdmin = $peran->inti && $this->input('status') === 'Aktif';
            if ($user->isSuperAdmin() && $user->status === 'Aktif' && ! $tetapSuperAdmin
                && User::jumlahSuperAdminAktif() <= 1) {
                $v->errors()->add('hak_akses_id', 'Ini Super Admin aktif terakhir; tetapkan Super Admin lain terlebih dahulu.');
            }
        }];
    }
}
