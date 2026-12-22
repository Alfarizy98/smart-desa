<?php

namespace App\Http\Controllers;

use App\Models\JenisSurat;
use App\Models\PermohonanSurat;
use App\Models\WargaAkun;
use App\Support\NomorUnik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Pengajuan surat dari akun warga. Pemohon selalu penduduk pemilik akun (tidak pernah
 * dibaca dari kiriman form); hasilnya masuk ke daftar Permohonan Surat yang dipakai petugas.
 */
class WebMandiriSuratController extends Controller
{
    /** Permohonan online yang belum terbit suratnya, per akun. */
    public const MAKS_AKTIF = 3;

    /** Permohonan online dalam 24 jam, termasuk yang dibatalkan. */
    public const MAKS_SEHARI = 5;

    public function form(): View
    {
        return view('web.mandiri.surat', [
            'akun' => $this->akun(),
            'jenisList' => JenisSurat::untukOnline($this->akun()->penduduk)
                ->with(['syarat' => fn ($q) => $q->where('aktif', true)])->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function kirim(Request $request): RedirectResponse
    {
        $request->merge(['keperluan' => Str::squish((string) $request->input('keperluan'))]);
        $d = $request->validate([
            'jenis_surat_id' => ['required', 'integer'],
            'keperluan' => ['required', 'string', 'min:5', 'max:255'],
        ], [], ['jenis_surat_id' => 'jenis surat']);

        $akun = $this->akun();
        $jenis = JenisSurat::untukOnline($akun->penduduk)->find($d['jenis_surat_id'])
            ?? throw ValidationException::withMessages(['jenis_surat_id' => 'Jenis surat ini tidak tersedia. Pilih jenis lain.']);

        $p = $this->simpanAman(fn () => NomorUnik::simpan(function () use ($akun, $jenis, $d) {
            // Baris akun dikunci agar dua kiriman serentak tidak sama-sama lolos batas
            WargaAkun::whereKey($akun->id)->lockForUpdate()->first();
            $this->cekBatas($akun, $jenis);

            return PermohonanSurat::create([
                'no_antrean' => PermohonanSurat::antreanBerikutnya(),
                'sumber' => PermohonanSurat::ONLINE,
                'jenis_surat_id' => $jenis->id,
                'nama_surat' => $jenis->nama,
                'penduduk_id' => $akun->penduduk_id,
                'nik_pemohon' => $akun->penduduk->nik,
                'nama_pemohon' => $akun->penduduk->nama,
                'no_hp' => $akun->no_hp,
                'keperluan' => $d['keperluan'],
                'tanggal_kirim' => now(),
                'status' => PermohonanSurat::DIPERIKSA,
            ]);
        }), 'permohonan surat');

        return redirect()->route('web.mandiri.beranda')
            ->with('sukses', "Permohonan {$p->nama_surat} terkirim dengan no. antrean {$p->no_antrean}. Pantau statusnya di halaman ini.");
    }

    public function batal(int $permohonan): RedirectResponse
    {
        $p = $this->milik()->findOrFail($permohonan);
        $berhasil = $this->simpanAman(fn () => DB::transaction(function () use ($p) {
            // Status dibaca ulang di bawah kunci: petugas bisa saja baru menerbitkan suratnya
            $kini = PermohonanSurat::whereKey($p->id)->lockForUpdate()->first();

            return $kini?->bisaDibatalkanWarga()
                && $kini->update(['status' => PermohonanSurat::DIBATALKAN, 'catatan' => 'Dibatalkan oleh pemohon.']);
        }), 'permohonan surat');

        return redirect()->route('web.mandiri.beranda')->with(...$berhasil
            ? ['sukses', "Permohonan {$p->nama_surat} dibatalkan."]
            : ['gagal', "Permohonan {$p->nama_surat} sudah diproses dan tidak bisa dibatalkan dari sini. Hubungi kantor desa."]);
    }

    private function cekBatas(WargaAkun $akun, JenisSurat $jenis): void
    {
        $aktif = $this->milik()->whereIn('status', [PermohonanSurat::BELUM_LENGKAP, PermohonanSurat::DIPERIKSA, PermohonanSurat::MENUNGGU_TTD])
            ->pluck('jenis_surat_id');
        $pesan = match (true) {
            $aktif->contains($jenis->id) => "Permohonan {$jenis->nama} Anda sebelumnya masih diproses. Tunggu selesai, atau batalkan dulu bila ingin mengubahnya.",
            $aktif->count() >= self::MAKS_AKTIF => 'Anda masih punya '.self::MAKS_AKTIF.' permohonan yang diproses. Tunggu salah satunya selesai.',
            $this->milik()->where('tanggal_kirim', '>', now()->subDay())->count() >= self::MAKS_SEHARI => 'Pengajuan dalam sehari sudah mencapai batas. Coba lagi besok, atau datang ke kantor desa.',
            default => null,
        };
        if ($pesan) {
            throw ValidationException::withMessages(['jenis_surat_id' => $pesan]);
        }
    }

    /** Permohonan online milik akun ini; yang dicatat petugas hanya bisa diubah petugas. */
    private function milik()
    {
        return PermohonanSurat::where('penduduk_id', $this->akun()->penduduk_id)->where('sumber', PermohonanSurat::ONLINE);
    }

    private function akun(): WargaAkun
    {
        return Auth::guard('warga')->user();
    }
}
