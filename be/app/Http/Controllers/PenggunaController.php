<?php

namespace App\Http\Controllers;

use App\Http\Requests\PenggunaRequest;
use App\Models\HakAkses;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Daftar pengguna + tambah/ubah/reset kata sandi/hapus (semua lewat modal). */
class PenggunaController extends Controller
{
    private const PER_PAGE = [25, 50];

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true) ? (int) $request->query('per_page') : 25;

        return view('pengguna.index', [
            'pengguna' => User::with('hakAkses')->filter($request->query())
                ->urut($request->query('sort'), $request->query('dir'))
                ->paginate($perPage)->withQueryString(),
            'stats' => [
                'total' => User::count(),
                'aktif' => User::where('status', 'Aktif')->count(),
                'nonaktif' => User::where('status', 'Nonaktif')->count(),
                'hari_ini' => User::whereDate('login_terakhir', today())->count(),
            ],
            'hakAksesList' => HakAkses::orderBy('id')->get(['id', 'nama', 'status', 'inti']),
            'activeKey' => 'pengguna',
        ]);
    }

    public function store(PenggunaRequest $request): RedirectResponse
    {
        $d = $request->validated();
        $user = $this->simpanAman(fn () => User::create([
            'name' => $d['nama'], 'username' => $d['username'], 'email' => $d['email'],
            'password' => $d['password'], 'hak_akses_id' => $d['hak_akses_id'], 'status' => $d['status'],
        ]), 'pengguna');

        return redirect()->route('pengguna.index')->with('sukses', "Pengguna {$user->name} (@{$user->username}) berhasil ditambahkan.");
    }

    public function update(PenggunaRequest $request, User $pengguna): RedirectResponse
    {
        $d = $request->validated();
        $this->simpanAman(fn () => $pengguna->update([
            'name' => $d['nama'], 'username' => $d['username'], 'email' => $d['email'],
            'hak_akses_id' => $d['hak_akses_id'], 'status' => $d['status'],
        ]), 'pengguna');

        return redirect()->route('pengguna.index')->with('sukses', "Pengguna {$pengguna->name} berhasil diperbarui.");
    }

    public function resetPassword(Request $request, User $pengguna): RedirectResponse
    {
        $data = $request->validate(
            ['password' => ['required', 'confirmed', Password::min(8)]],
            [], ['password' => 'kata sandi baru']
        );
        // remember_token diganti → "Ingat saya" di perangkat lain ikut gugur.
        $this->simpanAman(fn () => $pengguna->forceFill(['password' => $data['password'], 'remember_token' => null])->save(), 'kata sandi');

        return redirect()->route('pengguna.index')->with('sukses', "Kata sandi {$pengguna->name} berhasil direset.");
    }

    public function destroy(Request $request, User $pengguna): RedirectResponse
    {
        if ($pengguna->is($request->user())) {
            throw ValidationException::withMessages(['pengguna' => 'Akun Anda sendiri tidak dapat dihapus.']);
        }
        if ($pengguna->isSuperAdmin() && $pengguna->status === 'Aktif' && User::jumlahSuperAdminAktif() <= 1) {
            throw ValidationException::withMessages(['pengguna' => 'Super Admin aktif terakhir tidak dapat dihapus.']);
        }

        $nama = $pengguna->name;
        $pengguna->delete(); // jejak di arsip surat/log/tanggapan tetap ada (user_id → null)

        return redirect()->route('pengguna.index')->with('sukses', "Pengguna {$nama} berhasil dihapus.");
    }
}
