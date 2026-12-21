<?php

namespace App\Http\Controllers;

use App\Models\TemaWeb;
use App\Support\Tema\KatalogTema;
use App\Support\Tema\LisensiTema;
use App\Support\Tema\PemasangTema;
use App\Support\Tema\Tema;
use App\Support\Tema\TemaAktif;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Pengaturan → Tema Web: pilih, pratinjau, lisensi premium, sesuaikan, pasang .zip. */
class TemaController extends Controller
{
    public function index(Request $request): View
    {
        $baris = TemaWeb::all()->keyBy('slug');
        $domain = $request->getHost();
        $aktifSlug = $baris->firstWhere('aktif', true)?->slug ?? 'bawaan';

        $daftar = KatalogTema::semua()->map(function (Tema $t) use ($baris, $domain, $aktifSlug) {
            $b = $baris->get($t->slug);
            $lis = $t->premium && $b?->lisensi ? LisensiTema::periksa($b->lisensi, $t->slug, $domain) : null;

            return [
                'tema' => $t,
                'aktif' => $t->slug === $aktifSlug,
                'lisensi' => $lis,
                'boleh' => ! $t->premium || ($lis['ok'] ?? false),
                'nilai' => $t->nilai($b?->opsi),
                'disesuaikan' => ! empty($b?->opsi),
            ];
        });

        $aktif = $daftar->get($aktifSlug) ?? $daftar->first();

        return view('tema.index', [
            'daftar' => $daftar,
            'aktif' => $aktif,
            'terpakai' => TemaAktif::sekarang($request),
            'domain' => $domain,
            'stats' => [
                'total' => $daftar->count(),
                'premium' => $daftar->filter(fn ($d) => $d['tema']->premium)->count(),
                'berlisensi' => $daftar->filter(fn ($d) => $d['tema']->premium && $d['boleh'])->count(),
            ],
            'font' => Tema::FONT,
            'activeKey' => 'tema',
        ]);
    }

    public function aktifkan(Request $request, string $slug): RedirectResponse
    {
        $t = $this->tema($slug);
        $b = TemaWeb::untuk($slug);
        if ($t->premium) {
            $cek = LisensiTema::periksa($b->lisensi, $slug, $request->getHost());
            if (! $cek['ok']) {
                return back()->with('gagal', "Tema premium {$t->nama} butuh lisensi sah: {$cek['pesan']}");
            }
        }
        DB::transaction(function () use ($b) {
            TemaWeb::where('aktif', true)->update(['aktif' => false]);
            $b->aktif = true;
            $b->save();
        });
        $request->session()->forget(TemaAktif::SESI_PRATINJAU);

        return redirect()->route('tema.index')->with('sukses', "Tema {$t->nama} sekarang dipakai web desa.");
    }

    public function lisensi(Request $request, string $slug): RedirectResponse
    {
        $t = $this->tema($slug);
        $kode = (string) $request->validate(['kode' => ['required', 'string', 'max:2000']], ['kode.required' => 'Tempel kode lisensi dari penjual tema.'])['kode'];
        $cek = LisensiTema::periksa($kode, $slug, $request->getHost());
        if (! $cek['ok']) {
            return back()->withErrors(['kode' => $cek['pesan']])->withInput()->with('modal_lisensi', $slug);
        }
        $b = TemaWeb::untuk($slug);
        $b->lisensi = preg_replace('/\s+/', '', $kode);
        $b->save();

        $sampai = $cek['data']['s'] ? ' sampai '.\Carbon\Carbon::parse($cek['data']['s'])->translatedFormat('d F Y') : ' tanpa batas waktu';

        return redirect()->route('tema.index')->with('sukses', "Lisensi {$t->nama} aktif untuk {$cek['data']['d']}{$sampai}. Klik Aktifkan untuk memakainya.");
    }

    public function opsi(Request $request, string $slug): RedirectResponse
    {
        $t = $this->tema($slug);
        $hex = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $d = $request->validate([
            'warna' => ['required', 'array'],
            'warna.utama' => $hex, 'warna.utama_2' => $hex, 'warna.gelap' => $hex, 'warna.aksen' => $hex, 'warna.latar' => $hex,
            'font.isi' => ['required', Rule::in(Tema::FONT)],
            'font.judul' => ['required', Rule::in(Tema::FONT)],
            'radius' => ['required', 'integer', 'between:0,32'],
        ], [], [
            'warna.utama' => 'warna utama', 'warna.utama_2' => 'warna kedua', 'warna.gelap' => 'warna gelap',
            'warna.aksen' => 'warna aksen', 'warna.latar' => 'warna latar', 'font.isi' => 'font isi', 'font.judul' => 'font judul',
        ]);

        $b = TemaWeb::untuk($slug);
        // Simpan hanya yang berbeda dari bawaan tema → pembaruan tema tetap terbawa
        $opsi = ['warna' => array_diff_assoc(array_map('strtolower', $d['warna']), $t->warna), 'font' => array_diff_assoc($d['font'], $t->font)];
        if ((int) $d['radius'] !== $t->radius) {
            $opsi['radius'] = (int) $d['radius'];
        }
        $opsi = array_filter($opsi, fn ($v) => $v !== [] && $v !== null);
        $b->opsi = $opsi ?: null;
        $b->save();

        return redirect()->route('tema.index')->with('sukses', "Penyesuaian tema {$t->nama} disimpan.");
    }

    public function reset(string $slug): RedirectResponse
    {
        $t = $this->tema($slug);
        TemaWeb::where('slug', $slug)->update(['opsi' => null]);

        return redirect()->route('tema.index')->with('sukses', "Tema {$t->nama} dikembalikan ke tampilan aslinya.");
    }

    public function pratinjau(Request $request, string $slug): RedirectResponse
    {
        $this->tema($slug);
        $request->session()->put(TemaAktif::SESI_PRATINJAU, $slug);

        return redirect()->route('web.beranda');
    }

    public function akhiriPratinjau(Request $request): RedirectResponse
    {
        $request->session()->forget(TemaAktif::SESI_PRATINJAU);

        return redirect()->route('tema.index');
    }

    public function unggah(Request $request): RedirectResponse
    {
        $request->validate(
            ['paket' => ['required', 'file', 'mimes:zip', 'max:'.config('tema.maks_zip_kb')]],
            ['paket.required' => 'Pilih berkas paket tema (.zip).', 'paket.mimes' => 'Paket tema harus berupa berkas .zip.'],
        );
        $t = PemasangTema::pasang($request->file('paket')->getRealPath());

        return redirect()->route('tema.index')->with('sukses', "Tema {$t->nama} v{$t->versi} berhasil dipasang.".($t->premium ? ' Masukkan lisensi untuk mengaktifkannya.' : ''));
    }

    public function destroy(string $slug): RedirectResponse
    {
        $t = $this->tema($slug);
        if (TemaWeb::where('slug', $slug)->where('aktif', true)->exists()) {
            return back()->with('gagal', "Tema {$t->nama} sedang dipakai. Aktifkan tema lain sebelum menghapusnya.");
        }
        if ($t->sumber !== 'unggahan') {
            return back()->with('gagal', 'Tema bawaan tidak bisa dihapus.');
        }
        PemasangTema::hapus($t);
        TemaWeb::where('slug', $slug)->delete();

        return redirect()->route('tema.index')->with('sukses', "Tema {$t->nama} dihapus.");
    }

    private function tema(string $slug): Tema
    {
        return KatalogTema::cari($slug) ?? abort(404);
    }
}
