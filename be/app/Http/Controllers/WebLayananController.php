<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengaduanPublikRequest;
use App\Models\Pengaduan;
use App\Models\Wilayah;
use App\Support\BerkasPrivat;
use App\Support\NomorUnik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Pengaduan warga di situs publik (tanpa login): kirim & cek status. Hasilnya masuk
 * ke modul admin Pengaduan. Layanan yang butuh akun ada di WebMandiriController.
 *
 * Halaman status dibuka lewat POST lalu disimpan di session (bukan di URL), agar
 * nomor tiket tidak tertinggal di riwayat peramban, log server, atau Referer.
 */
class WebLayananController extends Controller
{
    /** Menit halaman status tetap terbuka setelah data dicocokkan. */
    private const MASA_LIHAT = 15;

    /* ------------------------------------------------------------ pengaduan */

    public function pengaduan(): View
    {
        return view('web.pengaduan', [
            'dusun' => Wilayah::where('level', 'dusun')->where('locked', false)->orderBy('urutan')->get(['id', 'nama']),
        ]);
    }

    public function kirimPengaduan(PengaduanPublikRequest $request): RedirectResponse
    {
        $data = $request->dataPengaduan();

        $p = $this->simpanAman(function () use ($request, $data) {
            $lampiran = $request->file('lampiran')?->store('pengaduan', BerkasPrivat::DISK) ?: null;
            try {
                return NomorUnik::simpan(fn () => Pengaduan::create($data + [
                    'kode_tiket' => Pengaduan::kodeBaru(),
                    'kode_lacak' => Pengaduan::kodeLacakBaru(),
                    'lampiran' => $lampiran,
                    'tanggal_lapor' => now()->toDateString(),
                    'status' => 'Baru',
                ]));
            } catch (Throwable $e) {
                BerkasPrivat::hapus($lampiran);
                throw $e;
            }
        }, 'pengaduan');

        $this->ingat($p->id);

        return redirect()->route('web.pengaduan.status')->with('terkirim', true);
    }

    public function statusPengaduan(): View
    {
        $id = $this->diingat();

        return view('web.pengaduan-status', [
            'p' => $id ? Pengaduan::with(['tanggapan', 'dusun:id,nama'])->find($id) : null,
        ]);
    }

    /** Foto pada pengaduan yang sedang dibuka di sesi ini (nomor tiket + kode lacak sudah cocok). */
    public function fotoPengaduan(): StreamedResponse
    {
        $id = $this->diingat();
        abort_unless((bool) $id, 404);

        return BerkasPrivat::gambar(Pengaduan::whereKey($id)->value('lampiran'));
    }

    public function cekPengaduan(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'kode_tiket' => ['required', 'string', 'max:20'],
            'kode_lacak' => ['required', 'string', 'max:12'],
        ], [], ['kode_tiket' => 'nomor tiket', 'kode_lacak' => 'kode lacak']);

        $id = Pengaduan::where('kode_tiket', strtoupper(trim($d['kode_tiket'])))
            ->where('kode_lacak', strtoupper(trim($d['kode_lacak'])))->value('id');

        if (! $id) {
            session()->forget('layanan.pengaduan');
            throw ValidationException::withMessages(['kode_tiket' => 'Nomor tiket dan kode lacak tidak cocok.']);
        }
        $this->ingat($id);

        return redirect()->route('web.pengaduan.status');
    }

    /** Tutup halaman status (mis. di komputer bersama). */
    public function tutupStatus(): RedirectResponse
    {
        session()->forget('layanan.pengaduan');

        return redirect()->route('web.pengaduan.status');
    }

    /* --------------------------------------------------------------- session */

    private function ingat(int $id): void
    {
        session(['layanan.pengaduan' => ['id' => $id, 'sampai' => now()->addMinutes(self::MASA_LIHAT)->getTimestamp()]]);
    }

    private function diingat(): ?int
    {
        $d = session('layanan.pengaduan');

        return $d && $d['sampai'] >= now()->getTimestamp() ? $d['id'] : null;
    }
}
