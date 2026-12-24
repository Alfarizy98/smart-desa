<?php

namespace App\Support;

use App\Contracts\PengirimPesan;
use App\Models\Pengaduan;
use App\Models\PengajuanData;
use App\Models\PermohonanSurat;
use App\Models\Pesan;
use App\Models\User;
use App\Models\WargaAkun;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * Notifikasi topbar = pekerjaan yang menunggu tindakan operator, diturunkan
 * langsung dari data (tanpa tabel notifikasi):
 *  - permohonan surat "Sedang Diperiksa" (perlu diproses) & "Menunggu Tandatangan";
 *  - pengaduan warga berstatus "Baru";
 *  - akun Layanan Mandiri yang menunggu kode OTP atau verifikasi petugas;
 *  - pesan warga (Layanan Mandiri) yang belum dibaca petugas.
 * Hanya modul yang boleh dilihat pengguna yang ikut. Begitu statusnya berubah,
 * notifikasi hilang sendiri. "Belum dibaca" = masuk setelah users.notifikasi_dibaca_at.
 */
class Notifikasi
{
    /** Batas per sumber agar query tetap ringan bila antrean menumpuk. */
    private const BATAS_SUMBER = 100;

    /**
     * @return Collection<int, array{jenis:string, ikon:string, tint:string, teks:HtmlString, waktu:Carbon, url:string, baru:bool}>
     */
    public static function untuk(User $user): Collection
    {
        $dibaca = $user->notifikasi_dibaca_at;
        $item = collect();

        if ($user->boleh('surat_permohonan')) {
            PermohonanSurat::query()
                ->whereIn('status', [PermohonanSurat::DIPERIKSA, PermohonanSurat::MENUNGGU_TTD])
                ->latest('updated_at')->limit(self::BATAS_SUMBER)
                ->get(['id', 'no_antrean', 'nama_surat', 'nama_pemohon', 'status', 'tanggal_kirim', 'updated_at'])
                ->each(function (PermohonanSurat $p) use ($item, $dibaca) {
                    $ttd = $p->status === PermohonanSurat::MENUNGGU_TTD;
                    $item->push([
                        'jenis' => 'Permohonan Surat',
                        'ikon' => $ttd ? 'bi-vector-pen' : 'bi-envelope-paper-fill',
                        'tint' => $ttd ? 'tint-purple' : 'tint-amber',
                        'teks' => new HtmlString($ttd
                            ? 'Surat <b>'.e($p->nama_surat).'</b> a.n. '.e($p->nama_pemohon).' menunggu tanda tangan'
                            : 'Permohonan <b>'.e($p->nama_surat).'</b> dari '.e($p->nama_pemohon).' perlu diperiksa'),
                        // Waktu tampil = kapan butuh tindakan; perubahan status memperbarui updated_at.
                        'waktu' => $ttd ? $p->updated_at : $p->tanggal_kirim,
                        'url' => route('permohonan-surat.index', ['q' => $p->no_antrean ?: $p->nama_pemohon]),
                        'baru' => ! $dibaca || $p->updated_at?->gt($dibaca),
                    ]);
                });
        }

        if ($user->boleh('surat_permohonan')) {
            // Warga melampirkan dokumen setelah permohonannya ditandai Belum Lengkap
            PermohonanSurat::query()->where('status', PermohonanSurat::BELUM_LENGKAP)
                ->whereExists(fn ($q) => $q->from('permohonan_lampiran')->whereColumn('permohonan_lampiran.permohonan_surat_id', 'permohonan_surat.id')
                    ->whereColumn('permohonan_lampiran.created_at', '>', 'permohonan_surat.updated_at'))
                ->addSelect(['lampiran_at' => fn ($q) => $q->from('permohonan_lampiran')->whereColumn('permohonan_surat_id', 'permohonan_surat.id')->selectRaw('max(created_at)')])
                ->latest('updated_at')->limit(self::BATAS_SUMBER)
                ->get(['id', 'no_antrean', 'nama_surat', 'nama_pemohon'])
                ->each(function (PermohonanSurat $p) use ($item, $dibaca) {
                    $waktu = Carbon::parse($p->lampiran_at);
                    $item->push([
                        'jenis' => 'Permohonan Surat',
                        'ikon' => 'bi-paperclip',
                        'tint' => 'tint-amber',
                        'teks' => new HtmlString(e($p->nama_pemohon).' melampirkan dokumen untuk <b>'.e($p->nama_surat).'</b>'),
                        'waktu' => $waktu,
                        'url' => route('permohonan-surat.index', ['q' => $p->no_antrean ?: $p->nama_pemohon]),
                        'baru' => ! $dibaca || $waktu->gt($dibaca),
                    ]);
                });
        }

        if ($user->boleh('pengaduan')) {
            Pengaduan::query()->where('status', 'Baru')
                ->latest('created_at')->limit(self::BATAS_SUMBER)
                ->get(['id', 'kode_tiket', 'judul', 'created_at'])
                ->each(fn (Pengaduan $p) => $item->push([
                    'jenis' => 'Pengaduan Warga',
                    'ikon' => 'bi-megaphone-fill',
                    'tint' => 'tint-cyan',
                    'teks' => new HtmlString('Pengaduan baru <b>'.e($p->kode_tiket).'</b>: '.e($p->judul)),
                    'waktu' => $p->created_at,
                    'url' => route('pengaduan.show', $p),
                    'baru' => ! $dibaca || $p->created_at?->gt($dibaca),
                ]));
        }

        if ($user->boleh('warga_akun')) {
            WargaAkun::with('penduduk')
                ->where(fn ($q) => $q->perluDiperiksa()->when(app(PengirimPesan::class)->lewatPetugas(), fn ($q) => $q->orWhere(fn ($q) => $q->perluKode())))
                ->latest('diminta_at')->limit(self::BATAS_SUMBER)->get()
                ->each(fn (WargaAkun $a) => $item->push([
                    'jenis' => 'Layanan Mandiri',
                    'ikon' => 'bi-person-badge-fill',
                    'tint' => 'tint-green',
                    'teks' => new HtmlString('<b>'.e($a->nama).'</b> '.($a->otp ? 'meminta kode OTP Layanan Mandiri' : 'menunggu verifikasi akun Layanan Mandiri')),
                    'waktu' => $w = $a->otp ? $a->diminta_at : ($a->verifikasi_diajukan_at ?? $a->diminta_at),
                    'url' => route('warga-akun.index', ['q' => $a->nik]),
                    'baru' => ! $dibaca || $w->gt($dibaca),
                ]));
        }

        if ($user->boleh('warga_akun')) {
            PengajuanData::whereNull('selesai_at')->latest()->limit(self::BATAS_SUMBER)->get()
                ->each(fn (PengajuanData $p) => $item->push([
                    'jenis' => 'Layanan Mandiri',
                    'ikon' => 'bi-card-image',
                    'tint' => 'tint-green',
                    'teks' => new HtmlString('<b>'.e($p->nama).'</b> mengirim foto KK untuk diinput'),
                    'waktu' => $p->created_at,
                    'url' => route('warga-akun.index'),
                    'baru' => ! $dibaca || $p->created_at->gt($dibaca),
                ]));
        }

        if ($user->boleh('pesan_warga')) {
            Pesan::with('akun.penduduk')->where('dari', Pesan::WARGA)->whereNull('dibaca_at')
                ->latest()->limit(self::BATAS_SUMBER)->get()
                ->each(fn (Pesan $m) => $item->push([
                    'jenis' => 'Pesan Warga',
                    'ikon' => 'bi-chat-dots-fill',
                    'tint' => 'tint-green',
                    'teks' => new HtmlString('Pesan dari <b>'.e($m->akun?->nama ?? 'warga').'</b>: '.e($m->subjek)),
                    'waktu' => $m->created_at,
                    'url' => route('pesan-warga.show', $m->akar_id).'#pesan-'.$m->id,
                    'baru' => ! $dibaca || $m->created_at->gt($dibaca),
                ]));
        }

        return $item->sortByDesc(fn ($n) => $n['waktu']?->getTimestamp() ?? 0)->values();
    }

    public static function relatif(?Carbon $waktu): string
    {
        return $waktu ? $waktu->locale('id')->diffForHumans() : '-';
    }
}
