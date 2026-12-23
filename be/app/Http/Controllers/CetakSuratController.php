<?php

namespace App\Http\Controllers;

use App\Http\Requests\CetakSuratRequest;
use App\Models\IdentitasDesa;
use App\Models\JenisSurat;
use App\Models\KategoriSurat;
use App\Models\Penduduk;
use App\Models\PermohonanSurat;
use App\Services\SuratService;
use App\Support\KodeIsianRegistry;
use App\Support\NomorSurat;
use App\Support\SuratMerge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Alur cetak surat 3 langkah (pola OpenSID):
 *   1. index  — pilih jenis surat (aktif & bertemplate)
 *   2. form   — nomor, pemohon, keperluan, penanda tangan, isian manual → draf di session
 *   3. editor — template sudah di-merge (SuratMerge), bisa disunting → terbit (arsip)
 */
class CetakSuratController extends Controller
{
    public function __construct(private SuratService $service) {}

    private function kunciDraf(JenisSurat $jenis): string
    {
        return "cetak_surat.{$jenis->id}";
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $basis = JenisSurat::with('kategori:id,nama,deskripsi,urutan,aktif')->where('aktif', true);
        $semuaSurat = (clone $basis)->filter($request->only('q'))
            ->urut($request->query('sort'), $request->query('dir'))
            ->get();

        // Kelompokkan surat aktif berdasarkan kategori aktif sesuai urutan;
        // surat tanpa kategori (atau berkategori nonaktif) masuk ke "Lainnya / Tanpa Kategori".
        $kategoriAktif = KategoriSurat::aktif()->urut()->get();
        $grup = collect();

        foreach ($kategoriAktif as $kat) {
            $items = $semuaSurat->where('kategori_surat_id', $kat->id)->values();
            if ($q !== '' && $items->isEmpty()) {
                continue;
            }
            $grup->push([
                'id' => 'kat-'.$kat->id,
                'nama' => $kat->nama,
                'deskripsi' => $kat->deskripsi,
                'surat' => $items,
            ]);
        }

        $idAktif = $kategoriAktif->pluck('id')->all();
        $tanpaKategori = $semuaSurat->filter(fn (JenisSurat $s) => ! $s->kategori_surat_id || ! in_array($s->kategori_surat_id, $idAktif, true))->values();
        if ($tanpaKategori->isNotEmpty()) {
            $grup->push([
                'id' => 'kat-lain',
                'nama' => 'Tanpa Kategori',
                'deskripsi' => 'Jenis surat yang belum dikelompokkan ke kategori.',
                'surat' => $tanpaKategori,
            ]);
        }

        return view('cetak-surat.index', [
            'kategoriGrup' => $grup,
            'totalSurat' => $semuaSurat->count(),
            'q' => $q,
            'semua' => (clone $basis)->orderBy('nama')->get(['id', 'nama', 'boleh_non_warga']),
            'identitasDesa' => IdentitasDesa::ambil(),
            // Dari daftar Penduduk (?penduduk=ID): pemohon ikut terbawa ke form
            'pemohon' => $this->pendudukDari($request),
            'activeKey' => 'cetak-surat',
        ]);
    }

    public function form(Request $request, JenisSurat $jenisSurat): View
    {
        $this->pastikanBisaDicetak($jenisSurat);
        $draf = $request->session()->get($this->kunciDraf($jenisSurat), []);
        // Dari daftar Permohonan (?permohonan=ID): isi awal pemohon + keperluan
        $permohonan = $this->permohonanUntuk($jenisSurat, $request->query('permohonan', $draf['permohonan_id'] ?? null));
        if ($permohonan && ($draf['permohonan_id'] ?? null) !== $permohonan->id) {
            $draf = ['permohonan_id' => $permohonan->id, 'penduduk_id' => $permohonan->penduduk_id,
                'keperluan' => $permohonan->keperluan, 'manual' => $permohonan->isian ?? []];
        }
        // Dari daftar Penduduk (?penduduk=ID): draf milik pemohon lain tidak ikut terbawa
        $dipilih = $request->query('permohonan') ? null : $this->pendudukDari($request);
        if ($dipilih && (($draf['penduduk_id'] ?? null) !== $dipilih->id || $permohonan)) {
            $draf = ['penduduk_id' => $dipilih->id];
            $permohonan = null;
        }
        $tahun = (int) now()->year;
        $pemohonId = old('penduduk_id', $draf['penduduk_id'] ?? null);

        return view('cetak-surat.form', [
            'jenis' => $jenisSurat,
            'draf' => $draf,
            'nomorBerikutnya' => $this->service->nomorBerikutnya($tahun),
            'contohNomor' => NomorSurat::format($jenisSurat->kode_klasifikasi, $this->service->nomorBerikutnya($tahun), $tahun),
            'pemohon' => $pemohonId ? Penduduk::semua()->find($pemohonId) : null,
            'manual' => KodeIsianRegistry::manualDalam($jenisSurat->template_html),
            'penandatangan' => CetakSuratRequest::penandatangan(),
            'permohonan' => $permohonan,
            'activeKey' => 'cetak-surat',
        ]);
    }

    private function pendudukDari(Request $request): ?Penduduk
    {
        $id = $request->query('penduduk');

        return is_string($id) && ctype_digit($id) ? Penduduk::semua()->find((int) $id) : null;
    }

    /** Permohonan yang sedang diperiksa utk jenis ini (selain itu diabaikan). */
    private function permohonanUntuk(JenisSurat $jenis, mixed $id): ?PermohonanSurat
    {
        return $id ? PermohonanSurat::whereKey((int) $id)->where('jenis_surat_id', $jenis->id)
            ->where('status', PermohonanSurat::DIPERIKSA)->first() : null;
    }

    public function simpanDraf(CetakSuratRequest $request, JenisSurat $jenisSurat): RedirectResponse
    {
        $this->pastikanBisaDicetak($jenisSurat);
        $request->session()->put($this->kunciDraf($jenisSurat), $request->draf());

        return redirect()->route('cetak-surat.editor', $jenisSurat);
    }

    public function editor(Request $request, JenisSurat $jenisSurat): View|RedirectResponse
    {
        $this->pastikanBisaDicetak($jenisSurat);
        $draf = $request->session()->get($this->kunciDraf($jenisSurat));
        if (! $draf) {
            return redirect()->route('cetak-surat.form', $jenisSurat)
                ->with('gagal', 'Isi data surat terlebih dahulu sebelum membuka editor.');
        }
        $tanggal = Carbon::parse($draf['tanggal_surat']);
        $pemohon = Penduduk::semua()->find($draf['penduduk_id']);

        $isi = old('isi_html') ?? (new SuratMerge)->gabung($jenisSurat->template_html, [
            'jenis' => $jenisSurat,
            'penduduk' => $pemohon,
            'nomor_surat' => NomorSurat::format($jenisSurat->kode_klasifikasi, $draf['nomor_urut'], $tanggal->year),
            'tanggal' => $tanggal,
            'keperluan' => $draf['keperluan'],
            'penandatangan' => $draf['penandatangan'],
            'manual' => $draf['manual'],
        ]);

        return view('cetak-surat.editor', [
            'jenis' => $jenisSurat,
            'draf' => $draf,
            'pemohon' => $pemohon,
            'noSurat' => NomorSurat::format($jenisSurat->kode_klasifikasi, $draf['nomor_urut'], $tanggal->year),
            'isi' => $isi,
            'activeKey' => 'cetak-surat',
        ]);
    }

    public function terbit(Request $request, JenisSurat $jenisSurat): RedirectResponse
    {
        $this->pastikanBisaDicetak($jenisSurat);
        $draf = $request->session()->get($this->kunciDraf($jenisSurat));
        if (! $draf) {
            return redirect()->route('cetak-surat.form', $jenisSurat)
                ->with('gagal', 'Draf surat tidak ditemukan (sesi berakhir). Isi ulang data surat.');
        }
        $data = $request->validate(
            ['isi_html' => ['required', 'string', 'max:1000000']],
            ['isi_html.required' => 'Isi surat masih kosong.'],
        );

        try {
            $surat = $this->simpanAman(fn () => $this->service->terbitkan($jenisSurat, $draf, $data['isi_html']), 'surat');
        } catch (ValidationException $e) {
            // Nomor keburu dipakai operator lain → kembali ke form untuk ganti nomor
            return redirect()->route('cetak-surat.form', $jenisSurat)->withErrors($e->errors());
        }
        $request->session()->forget($this->kunciDraf($jenisSurat));

        $pesan = "Surat {$surat->no_surat} diterbitkan dan tersimpan di arsip.";
        if ($id = $draf['permohonan_id'] ?? null) {
            $p = PermohonanSurat::with('surat')->find($id);
            $this->service->beritahuTerbit($p);
            $pesan .= $p?->bisaDiunduh()
                ? ' Permohonan terkait kini Siap Diambil dan warga bisa mengunduhnya dari Layanan Mandiri.'
                : ' Permohonan terkait kini Siap Diambil.';
        }

        return redirect()->route('surat.show', $surat)->with('sukses', $pesan);
    }

    private function pastikanBisaDicetak(JenisSurat $jenis): void
    {
        abort_unless($jenis->aktif, 404, 'Jenis surat ini nonaktif.');
        abort_unless($jenis->template_html, 404, 'Template jenis surat ini belum disusun.');
    }
}
