<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Profil Saya: ubah nama/email sendiri + ganti kata sandi (wajib sandi lama). */
class AkunController extends Controller
{
    public function edit(Request $request): View
    {
        return view('akun.edit', ['user' => $request->user()->load('hakAkses'), 'activeKey' => 'akun']);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user)],
        ], [], ['nama' => 'nama lengkap']);

        $this->simpanAman(fn () => $user->update(['name' => $data['nama'], 'email' => $data['email']]), 'akun');

        return redirect()->route('akun.edit')->with('sukses', 'Profil berhasil diperbarui.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password_lama' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:password_lama', Password::min(8)],
        ], [
            'password_lama.current_password' => 'Kata sandi lama tidak sesuai.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi lama.',
        ], ['password_lama' => 'kata sandi lama', 'password' => 'kata sandi baru']);

        $this->simpanAman(fn () => $request->user()->update(['password' => $data['password']]), 'kata sandi');
        // Sesi lain (perangkat lain) ikut keluar setelah sandi diganti.
        Auth::logoutOtherDevices($data['password']);

        return redirect()->route('akun.edit')->with('sukses', 'Kata sandi berhasil diganti.');
    }
}
