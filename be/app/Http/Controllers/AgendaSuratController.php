<?php

namespace App\Http\Controllers;

use App\Http\Requests\AgendaSuratRequest;
use App\Models\AgendaSurat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AgendaSuratController extends Controller
{
    private const PER_PAGE = [15, 25, 50];

    public function index(Request $request): View
    {
        $jenis = $request->query('jenis') === 'Keluar' ? 'Keluar' : 'Masuk';
        $perPage = in_array((int) $request->query('per_page'), self::PER_PAGE, true) ? (int) $request->query('per_page') : 25;
        $tahun = (int) now()->year;

        return view('agenda-surat.index', [
            'jenis' => $jenis,
            'agenda' => AgendaSurat::where('jenis', $jenis)->filter($request->query())
                ->urut($request->query('sort'), $request->query('dir'))->paginate($perPage)->withQueryString(),
            'tahunList' => AgendaSurat::select('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun')->push($tahun)->unique()->sortDesc()->values(),
            'stats' => [
                'masuk' => AgendaSurat::where('jenis', 'Masuk')->where('tahun', $tahun)->count(),
                'keluar' => AgendaSurat::where('jenis', 'Keluar')->where('tahun', $tahun)->count(),
                'bulan' => AgendaSurat::whereDate('tanggal', '>=', now()->startOfMonth()->toDateString())->whereDate('tanggal', '<=', now()->endOfMonth()->toDateString())->count(),
            ],
            'activeKey' => 'agenda-surat',
        ]);
    }

    public function create(Request $request): View
    {
        $jenis = $request->query('jenis') === 'Keluar' ? 'Keluar' : 'Masuk';

        return view('agenda-surat.form', [
            'agenda' => new AgendaSurat(['jenis' => $jenis, 'tanggal' => today(),
                'nomor_agenda' => AgendaSurat::nomorBerikutnya($jenis, (int) now()->year)]),
            'activeKey' => 'agenda-surat',
        ]);
    }

    public function store(AgendaSuratRequest $request): RedirectResponse
    {
        $a = $this->simpanAman(fn () => DB::transaction(function () use ($request) {
            $data = $request->validated();
            $tahun = (int) Carbon::parse($data['tanggal'])->year;

            return AgendaSurat::create($data + [
                'tahun' => $tahun,
                'nomor_agenda' => AgendaSurat::nomorBerikutnya($data['jenis'], $tahun),
                'user_id' => $request->user()?->id,
            ]);
        }), 'agenda surat');

        return redirect()->route('agenda-surat.index', ['jenis' => $a->jenis])
            ->with('sukses', "Surat {$a->jenis} dicatat dengan nomor agenda {$a->nomor_agenda}/{$a->tahun}.");
    }

    public function edit(AgendaSurat $agenda): View
    {
        return view('agenda-surat.form', ['agenda' => $agenda, 'activeKey' => 'agenda-surat']);
    }

    public function update(AgendaSuratRequest $request, AgendaSurat $agenda): RedirectResponse
    {
        $this->simpanAman(fn () => DB::transaction(function () use ($request, $agenda) {
            $data = $request->validated();
            $tahun = (int) Carbon::parse($data['tanggal'])->year;
            // pindah tahun → nomor agenda baru di tahun tersebut
            if ($tahun !== $agenda->tahun) {
                $data += ['tahun' => $tahun, 'nomor_agenda' => AgendaSurat::nomorBerikutnya($agenda->jenis, $tahun)];
            }
            $agenda->update($data);
        }), 'agenda surat');

        return redirect()->route('agenda-surat.index', ['jenis' => $agenda->jenis])->with('sukses', "Agenda surat nomor {$agenda->nomor_agenda}/{$agenda->tahun} berhasil diperbarui.");
    }

    public function destroy(AgendaSurat $agenda): RedirectResponse
    {
        $jenis = $agenda->jenis;
        $agenda->delete();

        return redirect()->route('agenda-surat.index', ['jenis' => $jenis])->with('sukses', 'Catatan agenda surat dihapus.');
    }
}
