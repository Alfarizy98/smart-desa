@extends('layouts.app')

@section('title', 'APBDes ' . $apbdes->tahun . ' · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\KeuanganAnggaran;
  use App\Models\KeuanganApbdes;
  $rp = fn ($n) => KeuanganApbdes::rupiah($n);
  $pr = fn ($n) => str_replace('.', ',', (string) $n).'%';
  $form = $errors->any() ? old('_form') : null;
  $ubahRincian = $form === 'ubah-rincian' ? $rincian->firstWhere('id', (int) old('_ubah')) : null;
  $bisaUbah = auth()->user()?->can('keuangan.ubah');

  // Kelompok tampil: pembiayaan terima+keluar digabung satu tab
  $tab = ['' => 'Semua', 'pendapatan' => 'Pendapatan', 'belanja' => 'Belanja', 'pembiayaan_terima' => 'Pembiayaan'];
  $tampil = match ($kelompokAktif) {
      null => array_keys(KeuanganAnggaran::KELOMPOK),
      'pembiayaan_terima', 'pembiayaan_keluar' => ['pembiayaan_terima', 'pembiayaan_keluar'],
      default => [$kelompokAktif],
  };
  $kartu = [
      ['Pendapatan', $ring['pendapatan'], 'bi-arrow-down-left-circle', ''],
      ['Belanja', $ring['belanja'], 'bi-arrow-up-right-circle', 'is-keluar'],
  ];
@endphp

@push('styles')
  <link href="{{ asset('assets/css/keuangan.css') }}?v={{ filemtime(public_path('assets/css/keuangan.css')) }}" rel="stylesheet" />
@endpush

@section('content')
        <div class="page-head">
          <div>
            <h1>APBDes <span>{{ $apbdes->tahun }}</span></h1>
            <p>
              <span class="badge-soft {{ KeuanganApbdes::BADGE_STATUS[$apbdes->status] ?? 'is-inactive' }}">{{ $apbdes->status }}</span>
              @if ($apbdes->nomor_perdes) · Perdes No. {{ $apbdes->nomor_perdes }}@endif
              @if ($apbdes->tanggal_penetapan) tanggal {{ $apbdes->tanggal_penetapan->translatedFormat('d F Y') }}@endif
              · {{ $apbdes->terbit ? 'Terbit di situs publik' : 'Belum dipublikasikan' }}
            </p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('keuangan.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
            <a href="{{ route('keuangan.realisasi.index', $apbdes) }}" class="btn btn-soft d-inline-flex align-items-center gap-2"><i class="bi bi-receipt"></i> Realisasi <span class="badge text-bg-light">{{ $jumlahTransaksi }}</span></a>
            @can('buku_administrasi.lihat')
              <a href="{{ route('buku-administrasi.show', ['buku' => 'apbdes', 'tahun' => $apbdes->tahun]) }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-printer"></i> Buku APBDes</a>
            @endcan
            @if ($apbdes->terbit)
              <a href="{{ route('web.keuangan', ['tahun' => $apbdes->tahun]) }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-box-arrow-up-right"></i> Lihat di Web</a>
            @endif
            @can('keuangan.ubah')
              <button type="button" class="btn btn-ghost d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#ubahModal"><i class="bi bi-pencil"></i> Ubah</button>
              <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#rincianModal"><i class="bi bi-plus-lg"></i> Tambah Rincian</button>
            @endcan
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif
        @if (! $apbdes->bolehRealisasi())
          <div class="alert alert-warning d-flex align-items-center gap-2" role="alert"><i class="bi bi-info-circle-fill"></i> APBDes masih <strong>Rancangan</strong>. Setelah disahkan, ubah status menjadi <strong>Ditetapkan</strong> agar realisasi bisa dicatat.</div>
        @endif

        <div class="ku-ringkas mb-4">
          @foreach ($kartu as [$lbl, $d, $ikon, $kelas])
            <div class="ku-ringkas__item">
              <small><i class="bi {{ $ikon }}"></i> {{ $lbl }}</small>
              <strong>{{ $rp($d['anggaran']) }}</strong>
              <div class="ku-bar {{ $kelas }}"><span style="width: {{ min(100, $d['persen']) }}%"></span></div>
              <div class="ku-sub mt-1">Realisasi {{ $rp($d['realisasi']) }} ({{ $pr($d['persen']) }})</div>
            </div>
          @endforeach
          <div class="ku-ringkas__item {{ $ring['surplus']['anggaran'] < 0 ? 'is-minus' : '' }}">
            <small><i class="bi bi-plus-slash-minus"></i> {{ $ring['surplus']['anggaran'] < 0 ? 'Defisit' : 'Surplus' }}</small>
            <strong>{{ $rp($ring['surplus']['anggaran']) }}</strong>
            <div class="ku-sub">Pendapatan − Belanja. Realisasi {{ $rp($ring['surplus']['realisasi']) }}</div>
          </div>
          <div class="ku-ringkas__item">
            <small><i class="bi bi-arrow-left-right"></i> Pembiayaan Netto</small>
            <strong>{{ $rp($ring['netto']['anggaran']) }}</strong>
            <div class="ku-sub">Penerimaan {{ $rp($ring['pembiayaan_terima']['anggaran']) }} − Pengeluaran {{ $rp($ring['pembiayaan_keluar']['anggaran']) }}</div>
          </div>
          <div class="ku-ringkas__item {{ $ring['silpa']['anggaran'] < 0 ? 'is-minus' : '' }}">
            <small><i class="bi bi-wallet2"></i> SiLPA</small>
            <strong>{{ $rp($ring['silpa']['anggaran']) }}</strong>
            <div class="ku-sub">Sisa kas realisasi {{ $rp($ring['silpa']['realisasi']) }}</div>
          </div>
        </div>
        @if ($ring['silpa']['anggaran'] < 0)
          <div class="alert alert-danger d-flex align-items-center gap-2" role="alert"><i class="bi bi-exclamation-triangle-fill"></i> Anggaran belum seimbang: belanja dan pengeluaran pembiayaan melebihi pendapatan dan penerimaan pembiayaan sebesar {{ $rp(abs($ring['silpa']['anggaran'])) }}.</div>
        @endif

        <ul class="nav nav-pills sd-pill-tabs gap-2 mb-3">
          @foreach ($tab as $k => $lbl)
            @php $aktif = $k === '' ? $kelompokAktif === null : in_array($kelompokAktif, $k === 'pembiayaan_terima' ? ['pembiayaan_terima', 'pembiayaan_keluar'] : [$k], true); @endphp
            <li class="nav-item"><a class="nav-link @if($aktif) active @endif" href="{{ route('keuangan.show', array_filter([$apbdes->id, 'kelompok' => $k ?: null])) }}">{{ $lbl }}</a></li>
          @endforeach
        </ul>

        @foreach ($tampil as $kel)
          @php
            [$labelKel, $ikonKel] = KeuanganAnggaran::KELOMPOK[$kel];
            $baris = $rincian->where('kelompok', $kel);
            $belanja = $kel === 'belanja';
            $grup = match ($kel) {
                'belanja' => $baris->groupBy('rekening')->sortKeys(),
                'pendapatan' => $baris->groupBy(fn ($r) => substr($r->rekening, 0, 3))->sortKeys(),
                default => collect(['' => $baris]),
            };
            $judulGrup = fn ($g) => match ($kel) {
                'belanja' => $g.'. '.(KeuanganAnggaran::REKENING['belanja'][$g] ?? ''),
                'pendapatan' => $g.' '.(KeuanganAnggaran::GOLONGAN_PENDAPATAN[$g] ?? ''),
                default => null,
            };
            $kolom = $belanja ? 8 : 7;
          @endphp
          <div class="card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between gap-2">
              <h2 class="card-title mb-0"><i class="bi {{ $ikonKel }} text-success me-1"></i> {{ $labelKel }} <small class="text-muted-2 fw-normal">({{ $baris->count() }})</small></h2>
              @can('keuangan.ubah')
                <button type="button" class="btn btn-soft btn-sm" data-tambah-rincian="{{ $kel }}"><i class="bi bi-plus-lg"></i> Tambah</button>
              @endcan
            </div>
            @if ($baris->isNotEmpty())
              <div class="table-wrap">
                <table class="table align-middle mb-0">
                  <thead>
                    <tr>
                      <th scope="col">Kode</th>
                      <th scope="col" class="ku-uraian">Uraian</th>
                      @if ($belanja)<th scope="col">Sumber</th>@endif
                      <th scope="col" class="text-end">Anggaran</th>
                      <th scope="col" class="text-end">Realisasi</th>
                      <th scope="col" style="min-width: 110px;">%</th>
                      <th scope="col" class="text-end">{{ in_array($kel, ['belanja', 'pembiayaan_keluar'], true) ? 'Sisa' : 'Selisih' }}</th>
                      @if ($bisaUbah)<th scope="col" class="text-end">Aksi</th>@endif
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($grup as $g => $isi)
                      @if ($judulGrup($g))
                        <tr class="ku-subtotal">
                          <td colspan="{{ $belanja ? 3 : 2 }}">{{ $judulGrup($g) }}</td>
                          <td class="text-end mono text-nowrap">{{ $rp($isi->sum('anggaran')) }}</td>
                          <td class="text-end mono text-nowrap">{{ $rp($isi->sum(fn ($r) => $r->realisasi_total)) }}</td>
                          <td class="ku-persen">{{ $pr(KeuanganApbdes::persen($isi->sum(fn ($r) => $r->realisasi_total), $isi->sum('anggaran'))) }}</td>
                          <td class="text-end mono text-nowrap">{{ $rp($isi->sum('anggaran') - $isi->sum(fn ($r) => $r->realisasi_total)) }}</td>
                          @if ($bisaUbah)<td></td>@endif
                        </tr>
                      @endif
                      @foreach ($isi as $r)
                        <tr>
                          <td class="mono text-nowrap">{{ $r->kode ?: $r->rekening }}</td>
                          <td>
                            <span class="d-block">{{ $r->uraian }}</span>
                            @if (! $belanja)<small class="text-muted-2">{{ $r->rekening }} {{ $r->nama_rekening }}</small>@endif
                            @if ($r->keterangan)<small class="text-muted-2 d-block">{{ $r->keterangan }}</small>@endif
                          </td>
                          @if ($belanja)<td><span class="badge-soft is-info" title="{{ KeuanganAnggaran::SUMBER_DANA[$r->sumber_dana] ?? '' }}">{{ $r->sumber_dana }}</span></td>@endif
                          <td class="text-end mono text-nowrap">{{ $rp($r->anggaran) }}</td>
                          <td class="text-end mono text-nowrap">{{ $rp($r->realisasi_total) }}</td>
                          <td>
                            <div class="ku-bar {{ $r->isPengeluaran() ? 'is-keluar' : ($r->persen > 100 ? 'is-lebih' : '') }}"><span style="width: {{ min(100, $r->persen) }}%"></span></div>
                            <span class="ku-persen">{{ $pr($r->persen) }}</span>
                          </td>
                          <td class="text-end mono text-nowrap {{ $r->sisa < 0 ? 'text-primary' : '' }}">{{ $rp($r->sisa) }}</td>
                          @if ($bisaUbah)
                            <td class="text-end text-nowrap">
                              <div class="row-actions justify-content-end">
                                @if ($apbdes->bolehRealisasi())
                                  <a href="{{ route('keuangan.realisasi.index', [$apbdes, 'catat' => $r->id]) }}" class="btn btn-ghost" title="Catat realisasi" aria-label="Catat realisasi {{ $r->uraian }}"><i class="bi bi-receipt text-success"></i></a>
                                @endif
                                <button type="button" class="btn btn-ghost" title="Ubah" aria-label="Ubah {{ $r->uraian }}"
                                        data-ubah-rincian
                                        data-action="{{ route('keuangan.anggaran.update', [$apbdes, $r]) }}"
                                        data-id="{{ $r->id }}"
                                        data-kelompok="{{ $r->kelompok }}"
                                        data-kelompok-label="{{ $labelKel }}"
                                        data-rekening="{{ $r->rekening }}"
                                        data-kode="{{ $r->kode }}"
                                        data-uraian="{{ $r->uraian }}"
                                        data-sumber="{{ $r->sumber_dana }}"
                                        data-anggaran="{{ number_format($r->anggaran, 0, ',', '.') }}"
                                        data-keterangan="{{ $r->keterangan }}"><i class="bi bi-pencil text-warning"></i></button>
                                <button type="button" class="btn btn-ghost" title="Hapus" aria-label="Hapus {{ $r->uraian }}" data-bs-toggle="modal" data-bs-target="#hapusModal" data-action="{{ route('keuangan.anggaran.destroy', [$apbdes, $r]) }}" data-judul="{{ $r->uraian }}"><i class="bi bi-trash text-danger"></i></button>
                              </div>
                            </td>
                          @endif
                        </tr>
                      @endforeach
                    @endforeach
                    <tr class="ku-total">
                      <td colspan="{{ $belanja ? 3 : 2 }}">JUMLAH {{ strtoupper($labelKel) }}</td>
                      <td class="text-end mono text-nowrap">{{ $rp($ring[$kel]['anggaran']) }}</td>
                      <td class="text-end mono text-nowrap">{{ $rp($ring[$kel]['realisasi']) }}</td>
                      <td class="ku-persen">{{ $pr($ring[$kel]['persen']) }}</td>
                      <td class="text-end mono text-nowrap">{{ $rp($ring[$kel]['anggaran'] - $ring[$kel]['realisasi']) }}</td>
                      @if ($bisaUbah)<td></td>@endif
                    </tr>
                  </tbody>
                </table>
              </div>
            @else
              <div class="card-body"><div class="empty-state py-3"><i class="bi {{ $ikonKel }}"></i><p>Belum ada rincian {{ strtolower($labelKel) }}.</p></div></div>
            @endif
          </div>
        @endforeach
@endsection

@push('modals')
  @can('keuangan.ubah')
    {{-- Tambah rincian --}}
    <div class="modal fade" id="rincianModal" tabindex="-1" aria-labelledby="rincianModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <form class="modal-content" method="post" action="{{ route('keuangan.anggaran.store', $apbdes) }}" novalidate>
          @csrf
          <input type="hidden" name="_form" value="rincian" />
          <div class="modal-header">
            <h5 class="modal-title" id="rincianModalLabel"><i class="bi bi-plus-circle text-success me-1"></i> Tambah Rincian APBDes {{ $apbdes->tahun }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            @include('keuangan._field-rincian', ['px' => 'tr', 'aktif' => $form === 'rincian', 'tetap' => null, 'kelompokAwal' => $kelompokAktif ?? 'pendapatan'])
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Rincian</button>
          </div>
        </form>
      </div>
    </div>

    {{-- Ubah rincian --}}
    <div class="modal fade" id="ubahRincianModal" tabindex="-1" aria-labelledby="ubahRincianModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <form class="modal-content" id="ubahRincianForm" method="post" novalidate
              action="{{ $ubahRincian ? route('keuangan.anggaran.update', [$apbdes, $ubahRincian]) : '#' }}">
          @csrf
          @method('PUT')
          <input type="hidden" name="_form" value="ubah-rincian" />
          <input type="hidden" name="_ubah" value="{{ $ubahRincian?->id }}" data-f="id" />
          <div class="modal-header">
            <h5 class="modal-title" id="ubahRincianModalLabel"><i class="bi bi-pencil text-warning me-1"></i> Ubah Rincian</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            @include('keuangan._field-rincian', ['px' => 'ur', 'aktif' => (bool) $ubahRincian, 'tetap' => $ubahRincian?->kelompok ?? 'pendapatan'])
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Perbarui</button>
          </div>
        </form>
      </div>
    </div>

    {{-- Ubah APBDes --}}
    <div class="modal fade" id="ubahModal" tabindex="-1" aria-labelledby="ubahModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <form class="modal-content" method="post" action="{{ route('keuangan.update', $apbdes) }}" novalidate>
          @csrf
          @method('PUT')
          <input type="hidden" name="_form" value="apbdes" />
          <div class="modal-header">
            <h5 class="modal-title" id="ubahModalLabel"><i class="bi bi-pencil text-warning me-1"></i> Ubah APBDes {{ $apbdes->tahun }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            @include('keuangan._field-apbdes', ['px' => 'ua', 'aktif' => $form === 'apbdes', 'apb' => $apbdes])
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Perbarui</button>
          </div>
        </form>
      </div>
    </div>
  @endcan
  @include('pembangunan._modal-hapus', ['judul' => 'Hapus Rincian?', 'pesan' => 'akan dihapus dari APBDes ini.'])
@endpush

@push('scripts')
  @can('keuangan.ubah')
    <script src="{{ asset('assets/js/pembangunan-form.js') }}?v={{ filemtime(public_path('assets/js/pembangunan-form.js')) }}"></script>
    @include('keuangan._script-apbdes')
    @include('keuangan._script-rincian')
    @if ($form === 'rincian' || $form === 'ubah-rincian' || $form === 'apbdes')
      <script>
        document.addEventListener("DOMContentLoaded", function () {
          bootstrap.Modal.getOrCreateInstance(document.getElementById("{{ ['rincian' => 'rincianModal', 'ubah-rincian' => 'ubahRincianModal', 'apbdes' => 'ubahModal'][$form] }}")).show();
        });
      </script>
    @endif
  @endcan
@endpush
