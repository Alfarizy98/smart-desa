<?php

namespace App\Http\Controllers;

use App\Contracts\PengirimPesan;
use App\Models\Pesan;
use App\Models\Scopes\WargaScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

/**
 * Admin: kotak pesan warga dari Layanan Mandiri. Petugas membaca percakapan dan membalasnya;
 * percakapan selalu dimulai warga. Pesan warga ditandai dibaca hanya oleh petugas yang boleh membalas.
 */
class PesanWargaController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $filter = $request->query('filter') === 'semua' ? 'semua' : 'belum';
        $utas = fn ($sub) => $sub->from('pesan as p2')->where(fn ($w) => $w->whereColumn('p2.id', 'pesan.id')->orWhereColumn('p2.utas_id', 'pesan.id'));
        $belum = fn ($sub) => $utas($sub)->where('p2.dari', Pesan::WARGA)->whereNull('p2.dibaca_at');

        $data = Pesan::query()->whereNull('utas_id')
            ->with(['akun' => fn ($a) => $a->with(['penduduk' => fn ($p) => $p->withoutGlobalScope(WargaScope::class)])])
            ->select('pesan.*')
            ->selectSub(fn ($s) => $utas($s)->selectRaw('max(p2.created_at)'), 'terakhir_at')
            ->selectSub(fn ($s) => $utas($s)->select('p2.dari')->orderByDesc('p2.created_at')->orderByDesc('p2.id')->limit(1), 'terakhir_dari')
            ->selectSub(fn ($s) => $utas($s)->select('p2.isi')->orderByDesc('p2.created_at')->orderByDesc('p2.id')->limit(1), 'terakhir_isi')
            ->selectSub(fn ($s) => $belum($s)->selectRaw('count(*)'), 'belum_dibaca')
            ->when($filter === 'belum', fn ($x) => $x->whereExists(fn ($s) => $belum($s)->select(DB::raw(1))))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('subjek', 'like', "%{$q}%")
                ->orWhereHas('akun', fn ($a) => $a->where('nik', 'like', "%{$q}%")->orWhere('nama_pendaftar', 'like', "%{$q}%")
                    ->orWhereHas('penduduk', fn ($p) => $p->withoutGlobalScope(WargaScope::class)->where('nama', 'like', "%{$q}%")))))
            ->orderByDesc('terakhir_at')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('pesan-warga.index', [
            'data' => $data,
            'filter' => $filter,
            'jumlahBelum' => Pesan::whereNull('utas_id')->whereExists(fn ($s) => $belum($s)->select(DB::raw(1)))->count(),
            'activeKey' => 'pesan-warga',
        ]);
    }

    public function show(Request $request, Pesan $pesan): View|RedirectResponse
    {
        if ($pesan->utas_id) {
            return redirect()->route('pesan-warga.show', $pesan->utas_id);
        }
        if ($request->user()->can('pesan_warga.tambah')) {
            Pesan::where(fn ($w) => $w->whereKey($pesan->id)->orWhere('utas_id', $pesan->id))->where('dari', Pesan::WARGA)->whereNull('dibaca_at')->update(['dibaca_at' => now()]);
        }
        $pesan->load(['akun' => fn ($a) => $a->with(['penduduk' => fn ($p) => $p->withoutGlobalScope(WargaScope::class)])]);

        return view('pesan-warga.show', [
            'akar' => $pesan,
            'percakapan' => Pesan::percakapan($pesan->id)->with('petugas:id,name')->get(),
            'activeKey' => 'pesan-warga',
        ]);
    }

    public function balas(Request $request, Pesan $pesan): RedirectResponse
    {
        $akar = $pesan->utas_id ? Pesan::findOrFail($pesan->utas_id) : $pesan;
        $request->merge(['isi' => trim(str_replace("\r\n", "\n", (string) $request->input('isi')))]);
        $d = $request->validate(['isi' => ['required', 'string', 'max:2000']], ['isi.required' => 'Tulis isi balasan.']);

        $p = $this->simpanAman(fn () => Pesan::create([
            'warga_akun_id' => $akar->warga_akun_id, 'utas_id' => $akar->id, 'dari' => Pesan::PETUGAS,
            'user_id' => $request->user()->id, 'subjek' => $akar->subjek, 'isi' => $d['isi'],
        ]), 'balasan pesan');

        $hp = $akar->akun?->no_hp;
        if ($hp) {
            try {
                app(PengirimPesan::class)->kirimNotifikasi($hp, "Ada balasan dari kantor desa untuk pesan \"{$akar->subjek}\". Buka Layanan Mandiri > Pesan.");
            } catch (Throwable $e) {
                report($e);
            }
        }

        return redirect()->to(route('pesan-warga.show', $akar->id).'#pesan-'.$p->id)->with('sukses', 'Balasan terkirim ke warga.');
    }
}
