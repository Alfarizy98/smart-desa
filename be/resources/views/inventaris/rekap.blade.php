@extends('layouts.app')

@section('title', 'Rekap Inventaris ' . $tahun . ' · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\InventarisDesa;
  $rp = fn ($n) => InventarisDesa::rupiah($n);
  $angka = fn ($n) => number_format((int) $n, 0, ',', '.');
@endphp

@push('styles')
  <link href="{{ asset('assets/css/inventaris.css') }}?v={{ filemtime(public_path('assets/css/inventaris.css')) }}" rel="stylesheet" />
@endpush

@section('content')
        <div class="page-head">
          <div>
            <h1>Rekap <span>Buku Inventaris Desa</span></h1>
            <p>Rekapitulasi kekayaan desa per golongan, posisi 31 Desember {{ $tahun }}: nilai awal tahun + penambahan − penghapusan = nilai akhir tahun.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('inventaris.rekap.pdf', ['tahun' => $tahun]) }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-printer"></i> Cetak</a>
            <a href="{{ route('inventaris.rekap.pdf', ['tahun' => $tahun, 'unduh' => 1]) }}" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-file-earmark-pdf"></i> Unduh PDF</a>
          </div>
        </div>

        @include('inventaris._tabs', ['tab' => 'rekap'])

        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3">
          <form method="get" action="{{ route('inventaris.rekap') }}" class="d-flex align-items-end gap-2">
            <div>
              <label class="form-label mb-1" for="fTahun">Tahun Anggaran</label>
              <select class="form-select" id="fTahun" name="tahun" onchange="this.form.submit()" data-native style="min-width: 140px;">
                @foreach ($daftarTahun as $th)<option @selected($th === $tahun)>{{ $th }}</option>@endforeach
              </select>
            </div>
          </form>
        </div>

        <div class="row g-3 mb-4">
          @foreach ([
            [$rp($total['nilai_awal']), 'tint-gray', 'bi-hourglass-top', 'Nilai Awal Tahun'],
            ['+ ' . $rp($total['tambah']), 'tint-green', 'bi-plus-circle', 'Penambahan ' . $tahun . ' (' . $tambah->count() . ' aset)'],
            ['− ' . $rp($total['kurang']), 'tint-rose', 'bi-dash-circle', 'Penghapusan ' . $tahun . ' (' . $kurang->count() . ' aset)'],
            [$rp($total['nilai_akhir']), 'tint-blue', 'bi-safe', 'Nilai Akhir Tahun (' . $total['item'] . ' aset)'],
          ] as [$nilai, $tint, $ikon, $label])
            <div class="col-sm-6 col-xl-3">
              <div class="stat-chip">
                <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                <div><div class="stat-chip__value">{{ $nilai }}</div><div class="stat-chip__label">{{ $label }}</div></div>
              </div>
            </div>
          @endforeach
        </div>

        <div class="card mb-3">
          <div class="card-header"><h2 class="card-title"><i class="bi bi-diagram-3 text-success me-1"></i> Rekapitulasi per Golongan</h2></div>
          <div class="table-wrap">
            <table class="table align-middle mb-0 inv-rekap">
              <thead>
                <tr>
                  <th scope="col" rowspan="2">Golongan</th>
                  <th scope="col" rowspan="2" class="text-center">Jumlah</th>
                  <th scope="col" colspan="4" class="text-center">Nilai Perolehan (Rp)</th>
                  <th scope="col" colspan="3" class="text-center">Kondisi</th>
                </tr>
                <tr>
                  <th scope="col" class="text-end">Awal Tahun</th>
                  <th scope="col" class="text-end">Penambahan</th>
                  <th scope="col" class="text-end">Penghapusan</th>
                  <th scope="col" class="text-end">Akhir Tahun</th>
                  <th scope="col" class="text-center">Baik</th>
                  <th scope="col" class="text-center">R. Ringan</th>
                  <th scope="col" class="text-center">R. Berat</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($golongan as $g)
                  <tr>
                    <td>
                      <a class="inv-gol-cell text-reset text-decoration-none" href="{{ route('inventaris.index', ['golongan' => $g['golongan'], 'status' => 'aktif']) }}">
                        <span class="ikon {{ $g['tint'] }}"><i class="bi {{ $g['ikon'] }}"></i></span>
                        <span><strong class="d-block">{{ $g['golongan'] }}</strong><small class="text-muted-2">KIB {{ $g['kib'] }}</small></span>
                      </a>
                    </td>
                    <td class="text-center mono">
                      {{ $angka($g['item']) }} {{ $g['tanah'] ? 'bidang' : 'jenis' }}
                      <small class="d-block text-muted-2">{{ $g['tanah'] ? InventarisDesa::luas($g['luas']) : $angka($g['unit']) . ' unit' }}</small>
                    </td>
                    <td class="text-end mono">{{ $angka($g['nilai_awal']) }}</td>
                    <td class="text-end mono {{ $g['tambah'] ? 'inv-plus' : 'text-muted-2' }}">{{ $g['tambah'] ? '+' . $angka($g['tambah']) : '-' }}</td>
                    <td class="text-end mono {{ $g['kurang'] ? 'inv-minus' : 'text-muted-2' }}">{{ $g['kurang'] ? '−' . $angka($g['kurang']) : '-' }}</td>
                    <td class="text-end mono fw-semibold">{{ $angka($g['nilai_akhir']) }}</td>
                    @if ($g['tanah'])
                      <td colspan="3" class="text-center text-muted-2" title="Kondisi fisik tidak dicatat untuk tanah">—</td>
                    @else
                      <td class="text-center mono">{{ $g['baik'] }}</td>
                      <td class="text-center mono">{{ $g['rusak_ringan'] }}</td>
                      <td class="text-center mono">{{ $g['rusak_berat'] }}</td>
                    @endif
                  </tr>
                @endforeach
              </tbody>
              <tfoot>
                <tr>
                  <td>JUMLAH</td>
                  <td class="text-center mono">{{ $angka($total['item']) }} aset</td>
                  <td class="text-end mono">{{ $angka($total['nilai_awal']) }}</td>
                  <td class="text-end mono">{{ $total['tambah'] ? '+' . $angka($total['tambah']) : '-' }}</td>
                  <td class="text-end mono">{{ $total['kurang'] ? '−' . $angka($total['kurang']) : '-' }}</td>
                  <td class="text-end mono">{{ $angka($total['nilai_akhir']) }}</td>
                  <td class="text-center mono">{{ $total['baik'] }}</td>
                  <td class="text-center mono">{{ $total['rusak_ringan'] }}</td>
                  <td class="text-center mono">{{ $total['rusak_berat'] }}</td>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>

        <div class="row g-3">
          <div class="col-lg-5">
            <div class="card h-100">
              <div class="card-header"><h2 class="card-title"><i class="bi bi-pie-chart text-success me-1"></i> Menurut Asal Perolehan</h2></div>
              <div class="card-body">
                @forelse ($asal as $a)
                  <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1"><span>{{ $a['asal'] }} <span class="text-muted-2">· {{ $a['item'] }} aset</span></span><span class="mono">{{ $a['persen'] }}%</span></div>
                    <div class="inv-bar" role="img" aria-label="{{ $a['asal'] }} {{ $a['persen'] }} persen"><span style="width: {{ min(100, $a['persen']) }}%"></span></div>
                    <small class="text-muted-2 mono">{{ $rp($a['nilai']) }}</small>
                  </div>
                @empty
                  <p class="text-muted-2 small mb-0">Belum ada aset pada tahun ini.</p>
                @endforelse
              </div>
            </div>
          </div>
          <div class="col-lg-7">
            <div class="card h-100">
              <div class="card-header"><h2 class="card-title"><i class="bi bi-arrow-left-right text-success me-1"></i> Mutasi Tahun {{ $tahun }}</h2></div>
              <div class="table-wrap">
                <table class="table align-middle mb-0">
                  <thead><tr><th scope="col">Aset</th><th scope="col">Mutasi</th><th scope="col" class="text-end">Nilai</th></tr></thead>
                  <tbody>
                    @foreach ($tambah as $i)
                      <tr>
                        <td><a href="{{ route('inventaris.show', $i) }}" class="fw-semibold text-reset text-decoration-none">{{ $i->nama_barang }}</a><small class="d-block text-muted-2 mono">{{ $i->kode_barang }} · {{ $i->golongan }}</small></td>
                        <td><span class="badge-soft is-active">Penambahan · {{ $i->asal }}</span></td>
                        <td class="text-end mono inv-plus">+{{ $angka($i->harga) }}</td>
                      </tr>
                    @endforeach
                    @foreach ($kurang as $i)
                      <tr>
                        <td><a href="{{ route('inventaris.show', $i) }}" class="fw-semibold text-reset text-decoration-none">{{ $i->nama_barang }}</a><small class="d-block text-muted-2 mono">{{ $i->kode_barang }} · {{ $i->golongan }}</small></td>
                        <td><span class="badge-soft is-dead">Penghapusan · {{ $i->alasan_hapus }}</span><small class="d-block text-muted-2">{{ $i->tanggal_hapus->translatedFormat('d M Y') }}</small></td>
                        <td class="text-end mono inv-minus">−{{ $angka($i->harga) }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
              @if ($tambah->isEmpty() && $kurang->isEmpty())
                <div class="empty-state"><i class="bi bi-arrow-left-right"></i><p>Tidak ada penambahan atau penghapusan aset pada tahun {{ $tahun }}.</p></div>
              @endif
            </div>
          </div>
        </div>
@endsection
