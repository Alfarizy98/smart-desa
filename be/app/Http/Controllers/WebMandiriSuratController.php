<?php

namespace App\Http\Controllers;

use App\Contracts\PengirimPesan;
use App\Models\JenisSurat;
use App\Models\Penduduk;
use App\Models\PermohonanDraf;
use App\Models\PermohonanSurat;
use App\Models\Surat;
use App\Models\WargaAkun;
use App\Services\SuratService;
use App\Support\KodeIsianRegistry;
use App\Support\NomorUnik;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Pengajuan surat dari akun warga: satu halaman isian → terkirim. Isian tersimpan otomatis sebagai
 * draf (satu per jenis surat) dan dihapus saat dikirim. Kiriman ganda tertahan oleh kunci baris akun
 * dan aturan "jenis & pemohon yang sama masih diproses".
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

    /** Langkah 1: pilih jenis surat, keterangan tambahan (opsional), no. HP aktif. */
    public function ajukan(Request $request): View
    {
        $akun = $this->akun();
        $jenisList = JenisSurat::untukOnline()->orderBy('nama')->get(['id', 'nama']);
        $pilih = $jenisList->firstWhere('id', (int) $request->query('jenis'));
        $draf = $pilih ? $akun->draf()->where('jenis_surat_id', $pilih->id)->first() : null;

        return view('web.mandiri.ajukan', [
            'jenisList' => $jenisList,
            'pilih' => $pilih?->id,
            'keterangan' => $draf?->keterangan,
            'noHp' => $draf?->no_hp ?: $akun->no_hp,
        ]);
    }

    public function lanjutAjukan(Request $request): RedirectResponse
    {
        $request->merge([
            'no_hp' => preg_replace('/[\s\-]/', '', (string) $request->input('no_hp')),
            'keterangan' => Str::squish((string) $request->input('keterangan')) ?: null,
        ]);
        $d = $request->validate([
            'jenis_surat_id' => ['required', 'integer', Rule::in(JenisSurat::untukOnline()->pluck('id')->all())],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'no_hp' => ['required', 'regex:/^(\+62|62|0)8\d{7,12}$/'],
        ], [
            'jenis_surat_id.required' => 'Pilih jenis surat yang ingin diajukan.',
            'jenis_surat_id.in' => 'Jenis surat ini tidak bisa diajukan online.',
            'no_hp.regex' => 'No. HP harus nomor seluler Indonesia (08… / +628…).',
        ], ['no_hp' => 'nomor HP', 'keterangan' => 'keterangan tambahan']);

        $jenis = JenisSurat::findOrFail($d['jenis_surat_id']);
        if ($sudah = $this->sudahDiajukan($jenis)) {
            return $sudah;
        }
        $this->draf($jenis)->fill(['keterangan' => $d['keterangan'], 'no_hp' => WargaAkun::hpBaku($d['no_hp'])])->save();

        return redirect()->route('web.mandiri.surat.isi', $jenis->id);
    }

    /** Langkah 2, satu halaman: pemohon (data diambil dari data desa), isian khusus jenis surat, keperluan, kirim. */
    public function isi(int $jenis): View|RedirectResponse
    {
        $jenis = JenisSurat::untukOnline()->with(['syarat' => fn ($q) => $q->where('aktif', true)])->findOrFail($jenis);
        $draf = $this->draf($jenis);
        if (blank($draf->no_hp)) {
            return redirect()->route('web.mandiri.surat.ajukan', ['jenis' => $jenis->id]);   // langkah 1 belum diisi
        }
        if ($sudah = $this->sudahDiajukan($jenis)) {
            return $sudah;
        }
        $calon = $this->akun()->calonPemohon()->load('wilayahRt.parent.parent');

        return view('web.mandiri.isi', [
            'jenis' => $jenis,
            'draf' => $draf,
            'calon' => $calon,
            'info' => $calon->mapWithKeys(fn (Penduduk $p) => [$p->id => self::infoPemohon($p)]),
            'manual' => KodeIsianRegistry::manualDalam($jenis->template_html),
            'berlaku' => self::berlaku($jenis),
            'diproses' => $this->pemohonDiproses($jenis, $calon->pluck('id')->all()),
        ]);
    }

    /** Data pemohon yang ditampilkan (hanya dibaca) di form, sama seperti yang tercetak di surat. */
    public static function infoPemohon(Penduduk $p): array
    {
        $besar = fn (?string $v) => filled($v) ? mb_strtoupper(trim($v)) : '-';
        $rtRw = $p->rt || $p->rw ? 'RT '.($p->rt ?: '-').' / RW '.($p->rw ?: '-') : null;

        return [
            'tempat' => $besar($p->tempat_lahir),
            'tanggal' => $p->tanggal_lahir ? mb_strtoupper($p->tanggal_lahir->locale('id')->translatedFormat('d F Y')) : '-',
            'umur' => $p->umur !== null ? $p->umur.' TAHUN' : '-',
            'alamat' => $besar(implode(' - ', array_filter([$p->alamat, $rtRw, $p->dusun ? (preg_match('/^dusun\b/i', trim($p->dusun)) ? $p->dusun : 'Dusun '.$p->dusun) : null]))),
            'pendidikan' => $besar($p->pendidikan_kk),
            'wn' => $besar($p->kewarganegaraan),
            'agama' => $besar($p->agama),
        ];
    }

    /** Perkiraan masa berlaku dari teks "1 Bulan", "6 Bulan", "1 Tahun", … (null bila tidak terbaca). */
    public static function berlaku(JenisSurat $jenis): ?array
    {
        if (! preg_match('/(\d+)\s*(hari|minggu|bulan|tahun)/i', (string) $jenis->masa_berlaku, $m)) {
            return null;
        }
        $dari = today();

        return [$dari, match (strtolower($m[2])) {
            'hari' => $dari->copy()->addDays((int) $m[1]),
            'minggu' => $dari->copy()->addWeeks((int) $m[1]),
            'bulan' => $dari->copy()->addMonthsNoOverflow((int) $m[1]),
            default => $dari->copy()->addYears((int) $m[1]),
        }];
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
                'isian' => array_map(fn ($v) => Str::limit($v, 500, ''), $d['isian'])]);
        }
        $draf->save();

        return response()->json(['jam' => now()->format('H.i')]);
    }

    public function hapusDraf(int $jenis): RedirectResponse
    {
        $hapus = $this->akun()->draf()->where('jenis_surat_id', $jenis)->delete();

        return redirect()->route('web.mandiri.surat.saya')->with($hapus ? ['sukses' => 'Isian yang belum dikirim sudah dihapus.'] : []);
    }

    /* --------------------------------------------------------------- kirim */

    public function kirim(Request $request, int $jenis): RedirectResponse
    {
        $jenis = JenisSurat::untukOnline()->findOrFail($jenis);
        $d = $this->validator($jenis, $this->rapikan($request, $jenis) + ['pernyataan' => $request->input('pernyataan')])->validate();
        $akun = $this->akun();
        $draf = $this->draf($jenis)->fill(['penduduk_id' => (int) $d['penduduk_id'], 'keperluan' => $d['keperluan'], 'isian' => $d['isian'] ?? []]);
        if (blank($draf->no_hp)) {
            return redirect()->route('web.mandiri.surat.ajukan', ['jenis' => $jenis->id])->with('gagal', 'Isi nomor HP aktif terlebih dahulu.');
        }
        if ($this->pemohonDiproses($jenis, [$draf->penduduk_id]) !== []) {
            return $this->keSurat($jenis, $draf->pemohon->nama);
        }

        $p = $this->simpanAman(fn () => NomorUnik::simpan(function () use ($akun, $jenis, $draf) {
            // Baris akun dikunci: kiriman kedua menunggu, lalu tertahan aturan "masih diproses"
            WargaAkun::whereKey($akun->id)->lockForUpdate()->first();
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
                'no_hp' => $draf->no_hp,
                'keperluan' => $draf->keperluan,
                'keterangan' => $draf->keterangan,
                'isian' => $draf->isian ?: null,
                'tanggal_kirim' => now(),
                'status' => PermohonanSurat::DIPERIKSA,
            ]);
            PermohonanDraf::where('warga_akun_id', $akun->id)->where('jenis_surat_id', $jenis->id)->delete();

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

    /** Unduh surat yang sudah terbit. Setelah diunduh, permohonan dianggap sudah diserahkan. */
    public function unduh(int $permohonan, SuratService $service): Response
    {
        $p = PermohonanSurat::milikWarga($this->akun())->with('surat')->findOrFail($permohonan);
        if (! $p->bisaDiunduh() || ! $service->pdfTersedia($p->surat)) {
            return redirect()->route('web.mandiri.beranda')->with('gagal', 'Surat ini belum bisa diunduh. Hubungi kantor desa bila seharusnya sudah selesai.');
        }
        PermohonanSurat::whereKey($p->id)->where('status', PermohonanSurat::SIAP_DIAMBIL)->update(['status' => PermohonanSurat::SUDAH_DIAMBIL]);

        return $service->kirimPdf($p->surat, Str::slug($p->nama_surat.' '.$p->nama_pemohon).'.pdf', false);
    }

    /** Arsip warga: buka PDF surat di browser (lihat) atau unduh sebagai berkas. */
    public function arsip(int $surat, string $cara, SuratService $service): Response
    {
        $s = Surat::arsipWarga($this->akun())->findOrFail($surat);
        if (! $service->pdfTersedia($s)) {
            return redirect()->route('web.mandiri.surat.saya', ['tab' => 'arsip'])->with('gagal', 'Berkas surat tidak ditemukan. Hubungi kantor desa.');
        }
        // Surat dari Layanan Mandiri yang dibuka/diunduh warga dianggap sudah diambil
        PermohonanSurat::where('surat_id', $s->id)->where('penduduk_id', $s->penduduk_id)
            ->where('status', PermohonanSurat::SIAP_DIAMBIL)->update(['status' => PermohonanSurat::SUDAH_DIAMBIL]);

        return $service->kirimPdf($s, Str::slug($s->nama_surat.' '.$s->nama_pemohon).'.pdf', $cara !== 'unduh');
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

        return redirect()->route('web.mandiri.surat.saya')->with(...$berhasil
            ? ['sukses', "Pengajuan {$p->nama_surat} dibatalkan."]
            : ['gagal', "Pengajuan {$p->nama_surat} sudah diproses dan tidak bisa dibatalkan dari sini. Hubungi kantor desa."]);
    }

    /* -------------------------------------------------------------- privat */

    private function draf(JenisSurat $jenis): PermohonanDraf
    {
        return PermohonanDraf::firstOrNew(['warga_akun_id' => $this->akun()->id, 'jenis_surat_id' => $jenis->id],
            ['penduduk_id' => $this->akun()->penduduk_id]);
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

    private function validator(JenisSurat $jenis, array $data): \Illuminate\Validation\Validator
    {
        // Jenis surat khusus warga: anggota KK yang non-warga tidak bisa menjadi pemohon
        $boleh = $this->akun()->calonPemohon()->reject(fn ($p) => $p->isNonWarga() && ! $jenis->boleh_non_warga);
        $aturan = [
            'penduduk_id' => ['required', Rule::in($boleh->pluck('id')->all())],
            'keperluan' => ['required', 'string', 'min:5', 'max:255'],
            'pernyataan' => ['accepted'],
        ];
        $nama = ['keperluan' => 'keperluan'];
        foreach (KodeIsianRegistry::manualDalam($jenis->template_html) as $k) {
            $aturan["isian.{$k->kode}"] = $k->aturan();
            $nama["isian.{$k->kode}"] = mb_strtolower($k->keterangan);
        }

        return Validator::make($data, $aturan, [
            'penduduk_id.*' => 'Pilih diri sendiri atau anggota Kartu Keluarga Anda.',
            'pernyataan.accepted' => 'Centang pernyataan ini untuk mengirim.',
            'isian.*.in' => 'Pilih salah satu pilihan yang tersedia.',
            'isian.*.regex' => 'Isi dengan angka saja, mis. 250 atau 150.000.000.',
        ], $nama);
    }

    private function cekBatas(WargaAkun $akun, JenisSurat $jenis, PermohonanDraf $draf): void
    {
        $proses = [PermohonanSurat::BELUM_LENGKAP, PermohonanSurat::DIPERIKSA, PermohonanSurat::MENUNGGU_TTD];
        if ($this->pemohonDiproses($jenis, [$draf->penduduk_id]) !== []) {
            throw new HttpResponseException($this->keSurat($jenis, $draf->pemohon->nama));
        }
        $pesan = match (true) {
            $this->milik()->whereIn('status', $proses)->count() >= self::MAKS_AKTIF => 'Anda masih punya '.self::MAKS_AKTIF.' pengajuan yang diproses. Tunggu salah satunya selesai.',
            $this->milik()->where('tanggal_kirim', '>', now()->subDay())->count() >= self::MAKS_SEHARI => 'Pengajuan dalam sehari sudah mencapai batas. Coba lagi besok, atau datang ke kantor desa.',
            default => null,
        };
        if ($pesan) {
            throw ValidationException::withMessages(['batas' => $pesan]);
        }
    }

    /** Pemohon (dari $ids) yang masih punya pengajuan online jenis ini yang sedang diproses. */
    private function pemohonDiproses(JenisSurat $jenis, array $ids): array
    {
        return PermohonanSurat::where('sumber', PermohonanSurat::ONLINE)->where('jenis_surat_id', $jenis->id)
            ->whereIn('penduduk_id', array_filter($ids))
            ->whereIn('status', [PermohonanSurat::BELUM_LENGKAP, PermohonanSurat::DIPERIKSA, PermohonanSurat::MENUNGGU_TTD])
            ->pluck('penduduk_id')->unique()->values()->all();
    }

    /**
     * Semua calon pemohon yang boleh memakai jenis ini sudah punya pengajuan yang diproses → tidak ada
     * yang bisa diajukan lagi: draf dihapus, warga diarahkan ke halaman Surat untuk memantau statusnya.
     */
    private function sudahDiajukan(JenisSurat $jenis): ?RedirectResponse
    {
        $boleh = $this->akun()->calonPemohon()->reject(fn (Penduduk $p) => $p->isNonWarga() && ! $jenis->boleh_non_warga)->pluck('id')->all();
        if ($boleh === [] || count($this->pemohonDiproses($jenis, $boleh)) < count($boleh)) {
            return null;
        }

        return $this->keSurat($jenis);
    }

    private function keSurat(JenisSurat $jenis, ?string $atasNama = null): RedirectResponse
    {
        $this->akun()->draf()->where('jenis_surat_id', $jenis->id)->delete();

        return redirect()->route('web.mandiri.surat.saya')->with('gagal', "{$jenis->nama}".($atasNama ? " atas nama {$atasNama}" : '')
            .' sudah diajukan dan masih diproses. Pantau statusnya di sini; batalkan dulu bila ingin mengubahnya.');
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
