<?php

namespace App\Http\Controllers;

use App\Models\DokumenWarga;
use App\Models\PermohonanSurat;
use App\Models\WargaAkun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menu Dokumen Layanan Mandiri: warga mengunggah berkas (KTP, KK, dll.) sekali, lalu melampirkannya
 * ke permohonan surat bila petugas memintanya. Berkas disimpan privat dan hanya dibuka lewat controller ini.
 */
class WebMandiriDokumenController extends Controller
{
    private const MIME = ['image/jpeg', 'image/png', 'application/pdf'];

    public function index(): View
    {
        $akun = $this->akun();

        return view('web.mandiri.dokumen', [
            'akun' => $akun,
            'data' => DokumenWarga::terlihatOleh($akun)->with('akun.penduduk')->latest()->latest('id')->paginate(20),
        ]);
    }

    public function tambah(): View
    {
        return view('web.mandiri.dokumen-tambah', ['punyaKk' => (bool) $this->akun()->penduduk?->no_kk]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $akun = $this->akun();
        $request->merge(['nama' => Str::squish((string) $request->input('nama'))]);
        $d = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'jenis' => ['required', Rule::in(DokumenWarga::JENIS)],
            'berkas' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.DokumenWarga::MAKS_KB],
            'untuk_keluarga' => ['nullable', 'boolean'],
        ], [
            'nama.required' => 'Tulis nama dokumen.',
            'jenis.required' => 'Pilih jenis dokumen.',
            'berkas.required' => 'Pilih file atau ambil foto dokumen.',
            'berkas.mimes' => 'File harus JPG, PNG, atau PDF.',
            'berkas.max' => 'Ukuran file maksimal 10 MB.',
            'berkas.uploaded' => 'File gagal diunggah. Pastikan ukurannya tidak lebih dari 10 MB.',
        ], ['nama' => 'nama dokumen', 'jenis' => 'jenis dokumen', 'berkas' => 'file dokumen']);

        if (DokumenWarga::where('warga_akun_id', $akun->id)->count() >= DokumenWarga::MAKS_PER_AKUN) {
            throw ValidationException::withMessages(['berkas' => 'Dokumen Anda sudah '.DokumenWarga::MAKS_PER_AKUN.'. Hapus dokumen yang tidak dipakai lagi.']);
        }
        $file = $request->file('berkas');
        $mime = $file->getMimeType(); // dari isi file, bukan nama/ekstensinya
        if (! in_array($mime, self::MIME, true)) {
            throw ValidationException::withMessages(['berkas' => 'File harus JPG, PNG, atau PDF.']);
        }

        $path = $file->store("dokumen-warga/{$akun->id}", DokumenWarga::DISK);
        try {
            $this->simpanAman(fn () => DokumenWarga::create([
                'warga_akun_id' => $akun->id, 'nama' => $d['nama'], 'jenis' => $d['jenis'], 'berkas' => $path,
                'mime' => $mime, 'ukuran' => $file->getSize(), 'untuk_keluarga' => (bool) ($d['untuk_keluarga'] ?? false),
            ]), 'dokumen');
        } catch (\Throwable $e) {
            Storage::disk(DokumenWarga::DISK)->delete($path);
            throw $e;
        }

        return redirect()->route('web.mandiri.dokumen')->with('sukses', "Dokumen \"{$d['nama']}\" tersimpan.");
    }

    public function berkas(int $dokumen, string $cara): Response
    {
        return DokumenWarga::terlihatOleh($this->akun())->findOrFail($dokumen)->respons($cara === 'unduh');
    }

    public function hapus(int $dokumen): RedirectResponse
    {
        $d = DokumenWarga::where('warga_akun_id', $this->akun()->id)->findOrFail($dokumen);
        if ($d->permohonan()->whereIn('status', [PermohonanSurat::DIPERIKSA, PermohonanSurat::BELUM_LENGKAP, PermohonanSurat::MENUNGGU_TTD])->exists()) {
            return back()->with('gagal', "Dokumen \"{$d->nama}\" masih dilampirkan pada permohonan yang sedang diproses.");
        }
        $this->simpanAman(fn () => $d->delete(), 'dokumen');

        return redirect()->route('web.mandiri.dokumen')->with('sukses', "Dokumen \"{$d->nama}\" dihapus.");
    }

    /** Lampirkan dokumen tersimpan ke permohonan milik akun ini (selama masih diperiksa / perlu diperbaiki). */
    public function lampirkan(Request $request, int $permohonan): RedirectResponse
    {
        $akun = $this->akun();
        $p = PermohonanSurat::where('warga_akun_id', $akun->id)->findOrFail($permohonan);
        if (! $p->bisaDilampiri()) {
            return back()->with('gagal', 'Permohonan ini sudah diproses, lampiran tidak bisa ditambah lagi.');
        }
        $request->validate(['dokumen' => ['required', 'array', 'max:10'], 'dokumen.*' => ['integer']],
            ['dokumen.required' => 'Pilih dokumen yang ingin dilampirkan.']);
        $ids = DokumenWarga::terlihatOleh($akun)->whereKey($request->input('dokumen'))->pluck('id');
        if ($ids->count() !== count(array_unique($request->input('dokumen')))) {
            abort(404);
        }
        $this->simpanAman(fn () => $p->lampiran()->syncWithoutDetaching($ids), 'lampiran');

        return redirect()->to(route('web.mandiri.surat.saya').'#permohonan-'.$p->id)
            ->with('sukses', 'Dokumen dilampirkan ke permohonan '.$p->nama_surat.'. Petugas akan memeriksanya.');
    }

    private function akun(): WargaAkun
    {
        return Auth::guard('warga')->user();
    }
}
