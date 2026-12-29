<?php

namespace App\Http\Controllers;

use App\Http\Requests\JenisSuratRequest;
use App\Models\IdentitasDesa;
use App\Models\JenisSurat;
use App\Models\KategoriSurat;
use App\Models\Penduduk;
use App\Support\HtmlBersih;
use App\Support\KodeIsianRegistry;
use App\Support\SuratMerge;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pengaturan Surat: master jenis surat (modal tambah/ubah di halaman list) +
 * editor template (halaman terpisah, TinyMCE + menu Kode Isian).
 * Jenis "Sistem" = bawaan: tidak bisa diubah/dihapus, hanya dilihat & diduplikat.
 */
class JenisSuratController extends Controller
{
    private const PER_PAGE = [10, 15, 25, 50];

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true)
            ? (int) $request->query('per_page') : 15;

        return view('jenis-surat.index', [
            'jenis' => JenisSurat::with('kategori:id,nama')
                ->filter($request->query())
                ->urut($request->query('sort'), $request->query('dir'))
                ->paginate($perPage)
                ->withQueryString(),
            'kategoriList' => KategoriSurat::urut()->get(['id', 'nama', 'aktif']),
            'stats' => JenisSurat::stats(),
            'masaBerlaku' => JenisSurat::MASA_BERLAKU,
            'identitasDesa' => IdentitasDesa::ambil(),
            'activeKey' => 'jenis-surat',
        ]);
    }

    public function store(JenisSuratRequest $request): RedirectResponse
    {
        $jenis = $this->simpanAman(
            fn () => JenisSurat::create($request->dataJenis() + ['sumber' => JenisSurat::KUSTOM]),
            'jenis surat'
        );

        // Langsung ke editor: jenis baru belum punya template
        return redirect()->route('jenis-surat.template', $jenis)
            ->with('sukses', "Jenis surat {$jenis->nama} ditambahkan. Susun templatenya di bawah ini.");
    }

    public function update(JenisSuratRequest $request, JenisSurat $jenisSurat): RedirectResponse
    {
        $this->tolakSistem($jenisSurat);
        $this->simpanAman(fn () => $jenisSurat->update($request->dataJenis()), 'jenis surat');

        return redirect()->route('jenis-surat.index', $request->query())
            ->with('sukses', "Jenis surat {$jenisSurat->nama} diperbarui.");
    }

    public function destroy(JenisSurat $jenisSurat): RedirectResponse
    {
        $this->tolakSistem($jenisSurat);
        $nama = $jenisSurat->nama;
        $jenisSurat->delete();

        return redirect()->route('jenis-surat.index')->with('sukses', "Jenis surat {$nama} dihapus.");
    }

    /* --------------------------------------------------------- template */

    public function template(JenisSurat $jenisSurat): View
    {
        return view('jenis-surat.template', [
            'jenis' => $jenisSurat,
            'kodeIsian' => KodeIsianRegistry::untukEditor(),
            'activeKey' => 'jenis-surat',
        ]);
    }

    public function simpanTemplate(Request $request, JenisSurat $jenisSurat): RedirectResponse
    {
        $this->tolakSistem($jenisSurat);
        $data = $request->validate(
            ['template_html' => ['required', 'string', 'max:1000000']],
            ['template_html.required' => 'Isi template surat masih kosong.'],
        );

        // Tata letak dari TinyMCE dipertahankan; skrip dibuang karena template tampil di sesi admin lain
        $data['template_html'] = HtmlBersih::suratAman($data['template_html']);
        $this->simpanAman(fn () => $jenisSurat->update($data), 'template surat');

        return redirect()->route('jenis-surat.template', $jenisSurat)
            ->with('sukses', "Template {$jenisSurat->nama} disimpan.");
    }

    /**
     * Pratinjau template dengan data nyata (SuratMerge): isi editor saat ini +
     * pemohon contoh (opsional). Kode yang konteksnya belum ada (nomor surat,
     * keperluan, isian manual) tetap tampil sebagai [kode].
     */
    public function pratinjau(Request $request, JenisSurat $jenisSurat): JsonResponse
    {
        $data = $request->validate([
            'template_html' => ['nullable', 'string', 'max:1000000'],
            'nik' => ['nullable', 'digits:16'],
        ]);
        $pemohon = ($data['nik'] ?? null)
            ? Penduduk::semua()->where('nik', $data['nik'])->first()
            : null;

        return response()->json([
            'html' => HtmlBersih::suratAman((new SuratMerge)->gabung($data['template_html'] ?? $jenisSurat->template_html, array_filter([
                'jenis' => $jenisSurat,
                'penduduk' => $pemohon,
            ]))),
        ]);
    }

    /* ------------------------------------------------------ aksi baris */

    /** Salin jenis + template → Kustom, nonaktif (cek dulu sebelum dipakai). */
    public function duplikat(JenisSurat $jenisSurat): RedirectResponse
    {
        $nama = $this->namaSalinan($jenisSurat->nama);
        $salinan = $jenisSurat->replicate(['favorit'])->fill([
            'nama' => $nama,
            'sumber' => JenisSurat::KUSTOM,
            'aktif' => false,
            'favorit' => false,
        ]);
        $salinan->save();

        return redirect()->route('jenis-surat.template', $salinan)
            ->with('sukses', "Salinan \"{$nama}\" dibuat (nonaktif). Sesuaikan template lalu aktifkan.");
    }

    public function favorit(JenisSurat $jenisSurat): RedirectResponse
    {
        $jenisSurat->update(['favorit' => ! $jenisSurat->favorit]);

        return back()->with('sukses', $jenisSurat->favorit
            ? "{$jenisSurat->nama} ditandai favorit."
            : "{$jenisSurat->nama} dihapus dari favorit.");
    }

    /** Info untuk katalog warga. Boleh juga untuk jenis Sistem: nama & template bawaannya tidak berubah. */
    public function layanan(Request $request, JenisSurat $jenisSurat): RedirectResponse
    {
        $d = $request->validate([
            'estimasi' => ['nullable', 'string', 'max:60'],
            'biaya' => ['nullable', 'integer', 'min:0', 'max:10000000'],
        ]);
        $this->simpanAman(fn () => $jenisSurat->update(['estimasi' => $d['estimasi'] ?? null, 'biaya' => $d['biaya'] ?? 0]), 'jenis surat');

        return back()->with('sukses', "Info layanan {$jenisSurat->nama} disimpan.");
    }

    /* ------------------------------------------------------ aksi massal */

    public function nonaktifTerpilih(Request $request): RedirectResponse
    {
        $ids = $this->idsTerpilih($request);
        $n = JenisSurat::whereIn('id', $ids)->where('aktif', true)->update(['aktif' => false]);

        return back()->with('sukses', "{$n} jenis surat dinonaktifkan.");
    }

    public function destroyTerpilih(Request $request): RedirectResponse
    {
        $ids = $this->idsTerpilih($request);
        // Jenis Sistem dilewati (tidak boleh dihapus)
        $n = JenisSurat::whereIn('id', $ids)->where('sumber', JenisSurat::KUSTOM)->delete();
        $lewat = count($ids) - $n;

        return back()->with('sukses', "{$n} jenis surat dihapus."
            .($lewat ? " {$lewat} jenis bawaan Sistem dilewati." : ''));
    }

    /* ----------------------------------------------------------- privat */

    private function idsTerpilih(Request $request): array
    {
        return $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:jenis_surat,id'],
        ], ['ids.required' => 'Pilih minimal satu jenis surat.'])['ids'];
    }

    private function tolakSistem(JenisSurat $jenis): void
    {
        abort_if($jenis->isSistem(), 403, 'Jenis surat bawaan Sistem tidak dapat diubah atau dihapus. Gunakan Duplikat.');
    }

    private function namaSalinan(string $nama): string
    {
        $kandidat = "{$nama} (Salinan)";
        for ($i = 2; JenisSurat::where('nama', $kandidat)->exists(); $i++) {
            $kandidat = "{$nama} (Salinan {$i})";
        }

        return $kandidat;
    }
}
