<?php

namespace App\Http\Controllers;

use App\Http\Requests\JdihRequest;
use App\Models\IdentitasDesa;
use App\Models\JdihDokumen;
use App\Models\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Modul JDIH (Jaringan Dokumentasi dan Informasi Hukum Desa).
 * CRUD Produk Hukum Desa sesuai standar metadata Permenkumham No. 8 Tahun 2019.
 */
class JdihController extends Controller
{
    private const PER_PAGE = [15, 25, 50];

    public function index(Request $request): View
    {
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true)
            ? (int) $request->query('per_page') : 25;

        $dokumen = JdihDokumen::with('user:id,name')
            ->filter($request->query())
            ->urut($request->query('sort'), $request->query('dir'))
            ->paginate($perPage)
            ->withQueryString();

        $daftarTahun = JdihDokumen::query()
            ->select('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun');

        return view('jdih.index', [
            'dokumen' => $dokumen,
            'daftarTahun' => $daftarTahun,
            'stats' => [
                'total' => JdihDokumen::count(),
                'berlaku' => JdihDokumen::where('status_hukum', 'Berlaku')->count(),
                'terbit' => JdihDokumen::where('status_publikasi', 'Terbit')->count(),
                'berkas' => JdihDokumen::whereNotNull('file_pdf')->count(),
            ],
            'activeKey' => 'jdih',
        ]);
    }

    public function create(): View
    {
        $desa = IdentitasDesa::ambil();
        $pemrakarsa = $desa->nama_desa
            ? 'Pemerintah '.($desa->sebutan_desa ?: 'Desa').' '.$desa->nama_desa
            : null;

        return view('jdih.form', [
            'dokumen' => new JdihDokumen([
                'tipe_dokumen' => 'Peraturan Perundang-undangan',
                'jenis' => 'Peraturan Desa (Perdes)',
                'tahun' => (int) now()->year,
                'teu_badan' => $pemrakarsa,
                'tempat_penetapan' => $desa->nama_desa,
                'bahasa' => 'Bahasa Indonesia',
                'status_hukum' => 'Berlaku',
                'status_publikasi' => 'Terbit',
            ]),
            'activeKey' => 'jdih',
        ]);
    }

    public function store(JdihRequest $request): RedirectResponse
    {
        $dok = $this->simpanAman(fn () => DB::transaction(function () use ($request) {
            $data = $this->siapkanData($request, null);
            $data['slug'] = JdihDokumen::buatSlugUnik($data['judul']);
            $data['user_id'] = $request->user()?->id;

            return JdihDokumen::create($data);
        }), 'dokumen JDIH');

        return redirect()->route('jdih.show', $dok)
            ->with('sukses', "Dokumen JDIH \"{$dok->judul}\" berhasil ditambahkan.");
    }

    public function show(JdihDokumen $jdih): View
    {
        $jdih->load('user:id,name');

        return view('jdih.show', [
            'dokumen' => $jdih,
            'activeKey' => 'jdih',
        ]);
    }

    public function edit(JdihDokumen $jdih): View
    {
        return view('jdih.form', [
            'dokumen' => $jdih,
            'activeKey' => 'jdih',
        ]);
    }

    public function update(JdihRequest $request, JdihDokumen $jdih): RedirectResponse
    {
        $this->simpanAman(fn () => DB::transaction(function () use ($request, $jdih) {
            $data = $this->siapkanData($request, $jdih);
            if ($jdih->judul !== $data['judul']) {
                $data['slug'] = JdihDokumen::buatSlugUnik($data['judul'], $jdih->id);
            }
            $jdih->update($data);
        }), 'dokumen JDIH');

        return redirect()->route('jdih.show', $jdih)
            ->with('sukses', "Dokumen JDIH \"{$jdih->judul}\" berhasil diperbarui.");
    }

    public function destroy(JdihDokumen $jdih): RedirectResponse
    {
        $judul = $jdih->judul;
        $fileLama = $jdih->file_pdf;

        $this->simpanAman(fn () => $jdih->delete(), 'dokumen JDIH');

        if ($fileLama && ! Media::milikPustaka($fileLama)) {
            Storage::disk('public')->delete($fileLama);
        }

        return redirect()->route('jdih.index')
            ->with('sukses', "Dokumen JDIH \"{$judul}\" berhasil dihapus.");
    }

    /** Unduh atau pratinjau (?stream=1) berkas PDF dokumen JDIH. */
    public function unduh(Request $request, JdihDokumen $jdih): Response
    {
        if (! $jdih->file_pdf || ! Storage::disk('public')->exists($jdih->file_pdf)) {
            abort(404, 'Berkas PDF dokumen JDIH belum tersedia.');
        }

        $namaUnduh = $jdih->file_nama_asli ?: ($jdih->slug.'.pdf');

        if ($request->boolean('stream')) {
            return response()->file(Storage::disk('public')->path($jdih->file_pdf), [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.addslashes($namaUnduh).'"',
            ]);
        }

        return Storage::disk('public')->download($jdih->file_pdf, $namaUnduh);
    }

    private function siapkanData(JdihRequest $request, ?JdihDokumen $lama): array
    {
        $data = collect($request->validated())
            ->except(['file_pdf', 'file_media', 'hapus_file'])
            ->map(fn ($v) => $v === '' ? null : $v)
            ->all();

        $data['bahasa'] = ($data['bahasa'] ?? null) ?: 'Bahasa Indonesia';

        if ($request->boolean('hapus_file') && ! $request->hasFile('file_pdf') && ! $request->filled('file_media')) {
            if ($lama?->file_pdf && ! Media::milikPustaka($lama->file_pdf)) {
                Storage::disk('public')->delete($lama->file_pdf);
            }
            $data['file_pdf'] = null;
            $data['file_nama_asli'] = null;
            $data['file_ukuran'] = null;
        } elseif ($request->hasFile('file_pdf')) {
            $file = $request->file('file_pdf');
            $data['file_pdf'] = $file->store('jdih', 'public');
            $data['file_nama_asli'] = $file->getClientOriginalName();
            $data['file_ukuran'] = $file->getSize();
            if ($lama?->file_pdf && ! Media::milikPustaka($lama->file_pdf)) {
                Storage::disk('public')->delete($lama->file_pdf);
            }
        } elseif ($request->filled('file_media')) {
            $media = Media::findOrFail($request->integer('file_media'));
            if ($lama?->file_pdf && $lama->file_pdf !== $media->path && ! Media::milikPustaka($lama->file_pdf)) {
                Storage::disk('public')->delete($lama->file_pdf);
            }
            $data['file_pdf'] = $media->path;
            $data['file_nama_asli'] = $media->nama_file ?: ($media->judul.'.pdf');
            $data['file_ukuran'] = $media->ukuran;
        }

        return $data;
    }
}
