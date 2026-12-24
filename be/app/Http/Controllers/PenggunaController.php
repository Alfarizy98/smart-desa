<?php

namespace App\Http\Controllers;

use App\Http\Requests\PenggunaRequest;
use App\Models\HakAkses;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
            'pengguna' => User::with('hakAkses.jabatan')->filter($request->query())
                ->urut($request->query('sort'), $request->query('dir'))
                ->paginate($perPage)->withQueryString(),
            'stats' => [
                'total' => User::count(),
                'aktif' => User::where('status', 'Aktif')->count(),
                'nonaktif' => User::where('status', 'Nonaktif')->count(),
                'hari_ini' => User::whereDate('login_terakhir', today())->count(),
            ],
            'hakAksesList' => HakAkses::with('jabatan:id,nama,kode')->orderBy('id')
                ->get(['id', 'nama', 'status', 'inti', 'jabatan_id', 'izin']),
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
        $this->pastikanBolehKelola($request, $pengguna);
        $data = $request->validate(
            ['password' => ['required', 'confirmed', Password::min(8)]],
            [], ['password' => 'kata sandi baru']
        );
        // remember_token diganti → "Ingat saya" di perangkat lain ikut gugur.
        $this->simpanAman(fn () => $pengguna->forceFill(['password' => $data['password'], 'remember_token' => null])->save(), 'kata sandi');

        return redirect()->route('pengguna.index')->with('sukses', "Kata sandi {$pengguna->name} berhasil direset.");
    }

    /** Khusus Super Admin: atur grup akses (jabatan) & izin custom per pengguna. */
    public function aturHakAkses(Request $request, User $pengguna): RedirectResponse
    {
        if (! $request->user()->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat mengatur hak akses khusus pengguna.');
        }

        $data = $request->validate([
            'hak_akses_id' => ['required', 'integer', Rule::exists('hak_akses', 'id')],
            'mode_izin' => ['required', Rule::in(['grup', 'custom'])],
            'perm' => ['nullable', 'array'],
            'perm.*' => ['array'],
            'perm.*.*' => [Rule::in(array_keys(HakAkses::AKSI))],
        ], [], [
            'hak_akses_id' => 'grup hak akses',
            'mode_izin' => 'mode izin',
            'perm' => 'matriks izin',
            'perm.*.*' => 'izin',
        ]);

        foreach (array_keys((array) ($data['perm'] ?? [])) as $modul) {
            if (! isset(HakAkses::daftarModul()[$modul])) {
                throw ValidationException::withMessages(['perm' => "Modul \"{$modul}\" tidak dikenal."]);
            }
        }

        $peran = HakAkses::findOrFail($data['hak_akses_id']);

        if ($peran->status !== 'Aktif' && $pengguna->hak_akses_id !== $peran->id) {
            throw ValidationException::withMessages([
                'hak_akses_id' => "Hak akses {$peran->nama} sedang Nonaktif dan tidak bisa diberikan.",
            ]);
        }

        if ($pengguna->is($request->user()) && $pengguna->hak_akses_id !== $peran->id) {
            throw ValidationException::withMessages([
                'hak_akses_id' => 'Anda tidak bisa mengubah hak akses akun Anda sendiri.',
            ]);
        }

        $tetapSuperAdmin = $peran->inti && $pengguna->status === 'Aktif';
        if ($pengguna->isSuperAdmin() && $pengguna->status === 'Aktif' && ! $tetapSuperAdmin
            && User::jumlahSuperAdminAktif() <= 1) {
            throw ValidationException::withMessages([
                'hak_akses_id' => 'Ini Super Admin aktif terakhir; tetapkan Super Admin lain terlebih dahulu.',
            ]);
        }

        $izinKhusus = ($peran->inti || $data['mode_izin'] === 'grup')
            ? null
            : HakAkses::normalisasiIzin($data['perm'] ?? []);

        $this->simpanAman(fn () => $pengguna->update([
            'hak_akses_id' => $peran->id,
            'izin_khusus' => $izinKhusus,
        ]), 'hak akses pengguna');

        $ket = $izinKhusus !== null
            ? 'dengan izin khusus (custom)'
            : "mengikuti grup {$peran->nama}";

        return redirect()->route('pengguna.index')
            ->with('sukses', "Hak akses {$pengguna->name} berhasil diperbarui ({$ket}).");
    }

    public function destroy(Request $request, User $pengguna): RedirectResponse
    {
        if ($pengguna->is($request->user())) {
            throw ValidationException::withMessages(['pengguna' => 'Akun Anda sendiri tidak dapat dihapus.']);
        }
        $this->pastikanBolehKelola($request, $pengguna);
        if ($pengguna->isSuperAdmin() && $pengguna->status === 'Aktif' && User::jumlahSuperAdminAktif() <= 1) {
            throw ValidationException::withMessages(['pengguna' => 'Super Admin aktif terakhir tidak dapat dihapus.']);
        }

        $nama = $pengguna->name;
        $pengguna->delete(); // jejak di arsip surat/log/tanggapan tetap ada (user_id → null)

        return redirect()->route('pengguna.index')->with('sukses', "Pengguna {$nama} berhasil dihapus.");
    }

    private function pastikanBolehKelola(Request $request, User $pengguna): void
    {
        abort_unless($request->user()->bolehKelola($pengguna), 403,
            'Akun ini memiliki izin yang lebih tinggi dari Anda. Hanya Super Admin yang dapat mengelolanya.');
    }
}
