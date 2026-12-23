<?php

namespace App\Http\Controllers;

use App\Http\Requests\PermohonanSuratRequest;
use App\Models\JenisSurat;
use App\Models\PermohonanSurat;
use App\Models\Penduduk;
use App\Models\Surat;
use App\Services\SuratService;
use App\Support\NomorUnik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Permohonan Surat (langkah 6 modul Surat). Operator mencatat permohonan
 * (pengajuan oleh warga: WebMandiriSuratController), memeriksa, lalu
 * memproses lewat alur Cetak Surat (?permohonan=ID). Penerbitan surat
 * memindahkan status ke Menunggu Tandatangan (SuratService::terbitkan).
 */
class PermohonanSuratController extends Controller
{
    private const PER_PAGE = [10, 25, 50];

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true)
            ? (int) $request->query('per_page') : 25;

        return view('permohonan-surat.index', [
            'permohonan' => PermohonanSurat::query()
                ->with(['jenisSurat:id,aktif,template_html', 'surat' => fn ($q) => Surat::kolomRingan($q), 'lampiran:dokumen_warga.id,nama,jenis,mime'])
                ->filter($request->query())
                ->urut($request->query('sort'), $request->query('dir'))
                ->paginate($perPage)->withQueryString(),
            'stats' => PermohonanSurat::stats(),
            'activeKey' => 'permohonan-surat',
        ]);
    }

    /** Buka dokumen warga yang dilampirkan pada permohonan ini (hanya lampiran permohonan ini). */
    public function lampiran(Request $request, PermohonanSurat $permohonanSurat, int $dokumen): \Symfony\Component\HttpFoundation\Response
    {
        return $permohonanSurat->lampiran()->findOrFail($dokumen)->respons($request->boolean('unduh'));
    }

    public function create(): View
    {
        return $this->formView(new PermohonanSurat);
    }

    public function store(PermohonanSuratRequest $request): RedirectResponse
    {
        $p = $this->simpanAman(fn () => NomorUnik::simpan(fn () => PermohonanSurat::create($request->dataPermohonan() + [
            'no_antrean' => PermohonanSurat::antreanBerikutnya(),
            'tanggal_kirim' => now(),
            'status' => PermohonanSurat::DIPERIKSA,
        ])), 'permohonan surat');

        return redirect()->route('permohonan-surat.index')
            ->with('sukses', "Permohonan {$p->nama_surat} a.n. {$p->nama_pemohon} dicatat dengan no. antrean {$p->no_antrean}.");
    }

    public function edit(PermohonanSurat $permohonanSurat): View|RedirectResponse
    {
        if (! $permohonanSurat->bisaDiubah()) {
            return redirect()->route('permohonan-surat.index')
                ->with('gagal', "Permohonan berstatus {$permohonanSurat->status} tidak dapat diubah lagi.");
        }

        return $this->formView($permohonanSurat);
    }

    public function update(PermohonanSuratRequest $request, PermohonanSurat $permohonanSurat): RedirectResponse
    {
        if (! $permohonanSurat->bisaDiubah()) {
            return redirect()->route('permohonan-surat.index')
                ->with('gagal', "Permohonan berstatus {$permohonanSurat->status} tidak dapat diubah lagi.");
        }
        $this->simpanAman(fn () => $permohonanSurat->update($request->dataPermohonan()), 'permohonan surat');

        return redirect()->route('permohonan-surat.index')
            ->with('sukses', "Permohonan {$permohonanSurat->no_antrean} a.n. {$permohonanSurat->nama_pemohon} diperbarui.");
    }

    /** Ubah status lewat tombol aksi (hanya transisi yang diizinkan). */
    public function status(Request $request, PermohonanSurat $permohonanSurat): RedirectResponse
    {
        $p = $permohonanSurat;
        $data = $request->validate([
            'status' => ['required', Rule::in(PermohonanSurat::TRANSISI[$p->status] ?? [])],
            'catatan' => [Rule::requiredIf(in_array($request->input('status'), [PermohonanSurat::BELUM_LENGKAP, PermohonanSurat::DIBATALKAN], true)),
                'nullable', 'string', 'max:255'],
        ], [
            'status.in' => "Permohonan berstatus {$p->status} tidak dapat diubah ke status tersebut.",
            'catatan.required' => 'Tuliskan alasannya agar pemohon tahu apa yang harus dilakukan.',
        ]);

        $this->simpanAman(fn () => $p->update([
            'status' => $data['status'],
            // catatan hanya relevan utk Belum Lengkap/Dibatalkan; status lain mengosongkannya
            'catatan' => in_array($data['status'], [PermohonanSurat::BELUM_LENGKAP, PermohonanSurat::DIBATALKAN], true)
                ? $data['catatan'] : null,
        ]), 'permohonan surat');

        return back()->with('sukses', "Permohonan {$p->no_antrean} a.n. {$p->nama_pemohon} kini berstatus {$p->status}.");
    }

    /** Unggah surat bertanda tangan: permohonan langsung siap dan warga bisa mengunduhnya. */
    public function unggahSurat(Request $request, PermohonanSurat $permohonanSurat, SuratService $service): RedirectResponse
    {
        $p = $permohonanSurat;
        if (! $p->surat || ! in_array($p->status, [PermohonanSurat::MENUNGGU_TTD, PermohonanSurat::SIAP_DIAMBIL], true)) {
            return back()->with('gagal', 'Surat hanya bisa diunggah untuk permohonan yang suratnya sudah terbit dan belum diserahkan.');
        }
        $service->validasiPdf($request);
        $hasil = $this->simpanAman(fn () => $service->simpanPdfTtd($p->surat, $request), 'PDF surat');

        return back()->with('sukses', "Surat {$p->surat->no_surat} a.n. {$p->nama_pemohon} diunggah. ".($hasil?->bisaDiunduh()
            ? 'Warga sudah bisa mengunduhnya dari Layanan Mandiri.'
            : 'Pemohon di surat berbeda dengan pemohon permohonan, jadi warga tidak bisa mengunduhnya.'));
    }

    public function destroy(PermohonanSurat $permohonanSurat): RedirectResponse
    {
        // Permohonan yang sedang/sudah dilayani (ada surat terbit) tidak dihapus — batalkan dulu
        if (! $permohonanSurat->bisaDiubah() && $permohonanSurat->status !== PermohonanSurat::DIBATALKAN) {
            return back()->with('gagal', "Permohonan berstatus {$permohonanSurat->status} tidak dapat dihapus.");
        }
        $label = "{$permohonanSurat->no_antrean} a.n. {$permohonanSurat->nama_pemohon}";
        $this->simpanAman(fn () => $permohonanSurat->delete(), 'permohonan surat');

        return back()->with('sukses', "Permohonan {$label} dihapus. Surat yang sudah terbit tetap ada di arsip.");
    }

    private function formView(PermohonanSurat $p): View
    {
        $pemohonId = old('penduduk_id', $p->penduduk_id);

        return view('permohonan-surat.form', [
            'p' => $p,
            'jenisList' => JenisSurat::where('aktif', true)->orderBy('nama')->get(['id', 'nama', 'boleh_non_warga']),
            // jenis id => persyaratan aktif (checklist info di form, berubah saat jenis dipilih)
            'syaratPerJenis' => JenisSurat::where('aktif', true)
                ->with(['syarat' => fn ($q) => $q->where('aktif', true)])->get()
                ->mapWithKeys(fn ($j) => [$j->id => $j->syarat->map(fn ($s) => [
                    'nama' => $s->nama, 'keterangan' => $s->keterangan, 'wajib' => $s->wajib,
                ])->values()]),
            'pemohon' => $pemohonId ? Penduduk::semua()->find($pemohonId) : null,
            'activeKey' => 'permohonan-surat',
        ]);
    }
}
