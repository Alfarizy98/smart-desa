<?php

namespace App\Http\Controllers;

use App\Models\PengaturanBmkg;
use App\Models\PeringatanWarga;
use App\Services\BmkgService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Cuaca & Peringatan Dini BMKG: pantau data resmi, lalu siarkan ke Layanan Mandiri warga. */
class BmkgController extends Controller
{
    public function index(BmkgService $bmkg): View
    {
        $lokasi = $bmkg->lokasi();
        $kejadian = collect($bmkg->kejadian());
        $pola = '/\bdi\s+'.preg_quote((string) $lokasi['provinsi'], '/').'\s*$/iu';
        $perairan = collect($bmkg->daftarPerairan());

        return view('bmkg.index', [
            'lokasi' => $lokasi,
            'kejadian' => $kejadian,
            'prakiraan' => $bmkg->prakiraan(),
            'provinsiLain' => collect($bmkg->daftarNowcast())->reject(fn ($i) => preg_match($pola, $i['judul']))->values(),
            'siaran' => PeringatanWarga::with('pembuat:id,name')->latest('id')->paginate(10)->withQueryString(),
            'terkirim' => PeringatanWarga::berlaku()->whereNotNull('kunci_sumber')->pluck('id', 'kunci_sumber'),
            'jumlahBerlaku' => PeringatanWarga::berlaku()->count(),
            'atur' => PengaturanBmkg::ambil(),
            // perairan provinsi desa di urutan atas
            'perairan' => $perairan->sortBy(fn ($p) => [mb_strtolower($p['province'] ?? '') === mb_strtolower((string) $lokasi['provinsi']) ? 0 : 1, $p['province'] ?? '', $p['name']])->values(),
            'gagal' => $bmkg->gagal(),
            'activeKey' => 'bmkg',
        ]);
    }

    public function segarkan(BmkgService $bmkg): RedirectResponse
    {
        $bmkg->segarkan();

        return redirect()->route('bmkg.index')->with('sukses', 'Data diambil ulang dari BMKG.');
    }

    public function simpanSiaran(Request $request, BmkgService $bmkg): RedirectResponse
    {
        $data = $this->validasi($request) + ['user_id' => $request->user()->id, 'aktif' => true];

        if ($kunci = $request->string('kunci_sumber')->toString()) {
            if (PeringatanWarga::berlaku()->where('kunci_sumber', $kunci)->exists()) {
                throw ValidationException::withMessages(['judul' => 'Peringatan ini sudah dikirim. Ubah saja yang ada di tab "Dikirim ke Warga".']);
            }
            // Peta warga diambil dari data BMKG di server, bukan dari isian formulir
            $k = $bmkg->cari($kunci);
            $data['kunci_sumber'] = mb_substr($kunci, 0, 120);
            $data['data_sumber'] = $k ? collect($k)->only(['poligon', 'titik', 'tautan', 'gambar'])->all() : null;
        }
        $p = PeringatanWarga::create($data);

        return redirect()->route('bmkg.index')->with('sukses', "Peringatan \"{$p->judul}\" sudah tampil di Layanan Mandiri warga.");
    }

    public function ubahSiaran(Request $request, PeringatanWarga $peringatan): RedirectResponse
    {
        $peringatan->update($this->validasi($request) + ['aktif' => $request->boolean('aktif')]);

        return redirect()->route('bmkg.index')->with('sukses', "Peringatan \"{$peringatan->judul}\" diperbarui.");
    }

    public function hapusSiaran(PeringatanWarga $peringatan): RedirectResponse
    {
        $judul = $peringatan->judul;
        $peringatan->delete();

        return redirect()->route('bmkg.index')->with('sukses', "Peringatan \"{$judul}\" dihapus.");
    }

    public function simpanPengaturan(Request $request): RedirectResponse
    {
        $kode = trim((string) $request->input('kode_wilayah'));
        $request->merge(['kode_wilayah' => $kode === '' ? null : (BmkgService::formatKode($kode) ?? $kode)]);
        $d = $request->validate([
            'kode_wilayah' => ['nullable', 'regex:/^\d{2}\.\d{2}\.\d{2}\.\d{4}$/'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-11.5,6.5'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:94.5,141.5'],
            'perairan' => ['nullable', 'array', 'max:6'],
            'perairan.*' => ['string', 'regex:/^[A-Z](\.[A-Z0-9]+)+$/'],
            'radius_gempa' => ['required', 'integer', 'between:10,2000'],
        ], [
            'kode_wilayah.regex' => 'Kode wilayah harus 10 digit, mis. 32.03.07.2008.',
            'latitude.between' => 'Lintang harus di wilayah Indonesia.',
            'longitude.between' => 'Bujur harus di wilayah Indonesia.',
            'perairan.max' => 'Pilih paling banyak 6 perairan.',
        ]);

        $atur = PengaturanBmkg::first() ?? new PengaturanBmkg;
        $atur->fill(['perairan' => array_values($d['perairan'] ?? [])] + $d)->save();

        return redirect()->route('bmkg.index')->with('sukses', 'Pengaturan BMKG disimpan.');
    }

    private function validasi(Request $request): array
    {
        $d = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(PeringatanWarga::JENIS))],
            'tingkat' => ['required', Rule::in(array_keys(PeringatanWarga::TINGKAT))],
            'judul' => ['required', 'string', 'max:150'],
            'pesan' => ['required', 'string', 'max:3000'],
            'anjuran' => ['nullable', 'string', 'max:2000'],
            'mulai_pada' => ['nullable', 'date'],
            'berakhir_pada' => ['required', 'date', 'after:mulai_pada'],
        ], [
            'berakhir_pada.after' => 'Waktu berakhir harus setelah waktu mulai.',
        ], ['pesan' => 'isi pesan', 'mulai_pada' => 'waktu mulai', 'berakhir_pada' => 'waktu berakhir']);

        $d['mulai_pada'] = empty($d['mulai_pada']) ? now() : Carbon::parse($d['mulai_pada']);
        if (Carbon::parse($d['berakhir_pada'])->isPast() && $request->isMethod('post')) {
            throw ValidationException::withMessages(['berakhir_pada' => 'Waktu berakhir sudah lewat.']);
        }

        return $d;
    }
}
