<?php

namespace App\Http\Controllers;

use App\Contracts\PengirimPesan;
use App\Models\JenisSurat;
use App\Models\PermohonanDraf;
use App\Models\PermohonanSurat;
use App\Models\WargaAkun;
use App\Support\KodeIsianRegistry;
use App\Support\NomorUnik;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Pengajuan surat dari akun warga: 1 pemohon → 2 data surat → 3 tinjau → terkirim.
 * Isian disimpan sebagai draf (satu per jenis surat) dan draf itu habis dipakai saat dikirim,
 * sehingga tombol kirim yang tertekan dua kali tidak membuat dua pengajuan.
 *
 * Pemohon hanya boleh pemilik akun atau anggota satu KK. Isian khusus tiap jenis surat
 * mengikuti kode isian manual di templatenya, dan terbawa ke form Cetak Surat petugas.
 */
class WebMandiriSuratController extends Controller
{
    /** Pengajuan yang belum terbit suratnya, per akun. */
    public const MAKS_AKTIF = 3;

    /** Pengajuan dalam 24 jam, termasuk yang dibatalkan. */
    public const MAKS_SEHARI = 5;

    /* ------------------------------------------------------------- katalog */

    public function katalog(Request $request): View
    {
        $q = Str::limit(trim((string) $request->string('q')), 60, '');

        return view('web.mandiri.surat', [
            'jenisList' => JenisSurat::untukOnline()->when($q !== '', fn ($x) => $x->where('nama', 'like', '%'.$q.'%'))->orderBy('nama')->get(),
            'q' => $q,
            'akun' => Auth::guard('warga')->user(),
        ]);
    }

    public function detail(int $jenis): View
    {
        return view('web.mandiri.surat-detail', [
            'jenis' => JenisSurat::untukOnline()->with(['syarat' => fn ($q) => $q->where('aktif', true)])->findOrFail($jenis),
            'akun' => Auth::guard('warga')->user(),
        ]);
    }

    /* -------------------------------------------------------- isian & draf */

    public function isi(int $jenis, int $langkah = 1): View|RedirectResponse
    {
        $jenis = JenisSurat::untukOnline()->with(['syarat' => fn ($q) => $q->where('aktif', true)])->findOrFail($jenis);
        $draf = $this->draf($jenis);
        // Langkah tidak bisa dilompati: isian sebelumnya harus sudah benar
        for ($i = 1; $i < $langkah; $i++) {
            $cek = $this->validator($i, $jenis, $this->dataDraf($draf));
            if ($cek->fails()) {
                return redirect()->route('web.mandiri.surat.isi', [$jenis->id, $i])
                    ->withErrors($draf->exists ? $cek->errors() : []);
            }
        }

        return view("web.mandiri.isi-{$langkah}", [
            'jenis' => $jenis, 'draf' => $draf, 'langkah' => $langkah,
            'calon' => $langkah === 1 ? $this->akun()->calonPemohon() : null,
            'manual' => KodeIsianRegistry::manualDalam($jenis->template_html),
        ]);
    }

    public function simpan(Request $request, int $jenis, int $langkah): RedirectResponse
    {
        $jenis = JenisSurat::untukOnline()->findOrFail($jenis);
        $d = $this->validator($langkah, $jenis, $this->rapikan($request, $jenis))->validate();
        $draf = $this->draf($jenis)->fill($langkah === 1
            ? ['penduduk_id' => $d['penduduk_id']]
            : ['keperluan' => $d['keperluan'], 'isian' => $d['isian'] ?? []]);
        if ($langkah === 1) {
            $this->cekBatas($this->akun(), $jenis, $draf); // beri tahu sekarang, sebelum warga mengisi datanya
        }
        $this->simpanAman(fn () => $draf->save(), 'draf');

        return redirect()->route('web.mandiri.surat.isi', [$jenis->id, $langkah + 1]);
    }

    /** Simpan otomatis saat mengetik: isian boleh belum lengkap, tetapi hanya kolom yang dikenal. */
    public function simpanOtomatis(Request $request, int $jenis): JsonResponse
    {
        $jenis = JenisSurat::untukOnline()->findOrFail($jenis);
        $draf = $this->draf($jenis);
        $d = $this->rapikan($request, $jenis);
        if ($request->has('penduduk_id') && $this->akun()->calonPemohon()->contains('id', (int) $d['penduduk_id'])) {
            $draf->penduduk_id = (int) $d['penduduk_id'];
        }
        if ($request->has('keperluan')) {
            $draf->fill(['keperluan' => Str::limit($d['keperluan'], 255, '') ?: null,
                'isian' => array_map(fn ($v) => Str::limit($v, 255, ''), $d['isian'])]);
        }
        $draf->save();

        return response()->json(['jam' => now()->format('H.i')]);
    }

    public function hapusDraf(int $jenis): RedirectResponse
    {
        $this->akun()->draf()->where('jenis_surat_id', $jenis)->delete();

        return redirect()->route('web.mandiri.beranda')->with('sukses', 'Draf dihapus.');
    }

    /* --------------------------------------------------------------- kirim */

    public function kirim(Request $request, int $jenis): RedirectResponse
    {
        $jenis = JenisSurat::untukOnline()->findOrFail($jenis);
        $request->validate(['pernyataan' => ['accepted']], ['pernyataan.accepted' => 'Centang pernyataan ini untuk mengirim.']);
        $akun = $this->akun();

        $p = $this->simpanAman(fn () => NomorUnik::simpan(function () use ($akun, $jenis) {
            // Baris akun dikunci: kiriman kedua menunggu, lalu mendapati drafnya sudah habis dipakai
            WargaAkun::whereKey($akun->id)->lockForUpdate()->first();
            $draf = $akun->draf()->where('jenis_surat_id', $jenis->id)->first();
            if (! $draf) {
                return null;
            }
            foreach ([1, 2] as $i) {
                $this->validator($i, $jenis, $this->dataDraf($draf))->validate();
            }
            $this->cekBatas($akun, $jenis, $draf);
            $p = PermohonanSurat::create([
                'no_antrean' => PermohonanSurat::antreanBerikutnya(),
                'sumber' => PermohonanSurat::ONLINE,
                'warga_akun_id' => $akun->id,
                'jenis_surat_id' => $jenis->id,
                'nama_surat' => $jenis->nama,
                'penduduk_id' => $draf->pemohon->id,
                'nik_pemohon' => $draf->pemohon->nik,
                'nama_pemohon' => $draf->pemohon->nama,
                'no_hp' => $akun->no_hp,
                'keperluan' => $draf->keperluan,
                'isian' => $draf->isian ?: null,
                'tanggal_kirim' => now(),
                'status' => PermohonanSurat::DIPERIKSA,
            ]);
            $draf->delete();

            return $p;
        }), 'pengajuan surat');

        if (! $p) {
            return redirect()->route('web.mandiri.beranda')->with('sukses', 'Pengajuan ini sudah terkirim. Lihat di riwayat.');
        }
        try {
            app(PengirimPesan::class)->kirimNotifikasi($akun->no_hp, "Pengajuan {$p->nama_surat} a.n. {$p->nama_pemohon} diterima dengan nomor {$p->no_antrean}.");
        } catch (Throwable $e) {
            report($e); // notifikasi gagal tidak membatalkan pengajuan
        }

        return redirect()->route('web.mandiri.surat.terkirim', $p->id);
    }

    public function terkirim(int $permohonan): View
    {
        return view('web.mandiri.terkirim', ['p' => $this->milik()->findOrFail($permohonan)]);
    }

    /** Unduh surat bertanda tangan. Setelah diunduh, permohonan dianggap sudah diserahkan. */
    public function unduh(int $permohonan): Response
    {
        $p = PermohonanSurat::milikWarga($this->akun())->with('surat')->findOrFail($permohonan);
        if (! $p->bisaDiunduh() || ! Storage::disk('public')->exists($p->surat->file_pdf)) {
            return redirect()->route('web.mandiri.beranda')->with('gagal', 'Surat ini belum bisa diunduh. Hubungi kantor desa bila seharusnya sudah selesai.');
        }
        PermohonanSurat::whereKey($p->id)->where('status', PermohonanSurat::SIAP_DIAMBIL)->update(['status' => PermohonanSurat::SUDAH_DIAMBIL]);

        return response()->download(Storage::disk('public')->path($p->surat->file_pdf),
            Str::slug($p->nama_surat.' '.$p->nama_pemohon).'.pdf',
            ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store']);
    }

    public function batal(int $permohonan): RedirectResponse
    {
        $p = $this->milik()->findOrFail($permohonan);
        $berhasil = $this->simpanAman(fn () => DB::transaction(function () use ($p) {
            // Status dibaca ulang di bawah kunci: petugas bisa saja baru menerbitkan suratnya
            $kini = PermohonanSurat::whereKey($p->id)->lockForUpdate()->first();

            return $kini?->bisaDibatalkanWarga()
                && $kini->update(['status' => PermohonanSurat::DIBATALKAN, 'catatan' => 'Dibatalkan oleh pemohon.']);
        }), 'pengajuan surat');

        return redirect()->route('web.mandiri.dokumen')->with(...$berhasil
            ? ['sukses', "Pengajuan {$p->nama_surat} dibatalkan."]
            : ['gagal', "Pengajuan {$p->nama_surat} sudah diproses dan tidak bisa dibatalkan dari sini. Hubungi kantor desa."]);
    }

    /* -------------------------------------------------------------- privat */

    private function draf(JenisSurat $jenis): PermohonanDraf
    {
        return PermohonanDraf::firstOrNew(['warga_akun_id' => $this->akun()->id, 'jenis_surat_id' => $jenis->id],
            ['penduduk_id' => $this->akun()->penduduk_id]);
    }

    private function dataDraf(PermohonanDraf $draf): array
    {
        return ['penduduk_id' => $draf->penduduk_id, 'keperluan' => $draf->keperluan, 'isian' => $draf->isian ?? []];
    }

    /** Hanya kolom yang dikenal, spasi berlebih dibuang. */
    private function rapikan(Request $request, JenisSurat $jenis): array
    {
        $teks = fn (mixed $v) => is_string($v) ? Str::squish($v) : '';

        return [
            'penduduk_id' => $request->input('penduduk_id'),
            'keperluan' => $teks($request->input('keperluan')),
            'isian' => KodeIsianRegistry::manualDalam($jenis->template_html)
                ->mapWithKeys(fn ($k) => [$k->kode => $teks($request->input('isian.'.$k->kode))])->all(),
        ];
    }

    private function validator(int $langkah, JenisSurat $jenis, array $data): \Illuminate\Validation\Validator
    {
        if ($langkah === 1) {
            // Jenis surat khusus warga: anggota KK yang non-warga tidak bisa menjadi pemohon
            $boleh = $this->akun()->calonPemohon()->reject(fn ($p) => $p->isNonWarga() && ! $jenis->boleh_non_warga);

            return Validator::make($data, ['penduduk_id' => ['required', Rule::in($boleh->pluck('id')->all())]],
                ['penduduk_id.*' => 'Pilih diri sendiri atau anggota Kartu Keluarga Anda.']);
        }
        $aturan = ['keperluan' => ['required', 'string', 'min:5', 'max:255']];
        $nama = [];
        foreach (KodeIsianRegistry::manualDalam($jenis->template_html) as $k) {
            $aturan["isian.{$k->kode}"] = ['required', 'string', 'max:255'];
            $nama["isian.{$k->kode}"] = mb_strtolower($k->keterangan);
        }

        return Validator::make($data, $aturan, [], $nama);
    }

    private function cekBatas(WargaAkun $akun, JenisSurat $jenis, PermohonanDraf $draf): void
    {
        $proses = [PermohonanSurat::BELUM_LENGKAP, PermohonanSurat::DIPERIKSA, PermohonanSurat::MENUNGGU_TTD];
        $pesan = match (true) {
            PermohonanSurat::where('sumber', PermohonanSurat::ONLINE)->where('penduduk_id', $draf->penduduk_id)
                ->where('jenis_surat_id', $jenis->id)->whereIn('status', $proses)->exists() => "{$jenis->nama} atas nama {$draf->pemohon->nama} masih diproses. Tunggu selesai, atau batalkan dulu bila ingin mengubahnya.",
            $this->milik()->whereIn('status', $proses)->count() >= self::MAKS_AKTIF => 'Anda masih punya '.self::MAKS_AKTIF.' pengajuan yang diproses. Tunggu salah satunya selesai.',
            $this->milik()->where('tanggal_kirim', '>', now()->subDay())->count() >= self::MAKS_SEHARI => 'Pengajuan dalam sehari sudah mencapai batas. Coba lagi besok, atau datang ke kantor desa.',
            default => null,
        };
        if ($pesan) {
            throw ValidationException::withMessages(['batas' => $pesan]);
        }
    }

    /** Pengajuan yang dikirim dari akun ini. */
    private function milik()
    {
        return PermohonanSurat::where('warga_akun_id', $this->akun()->id);
    }

    private function akun(): WargaAkun
    {
        return Auth::guard('warga')->user();
    }
}
