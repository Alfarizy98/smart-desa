@extends('layouts.app')

@section('title', 'Laporan & Rekap — ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Http\Controllers\LaporanController;
  use App\Models\Surat;
  $queryEkspor = array_filter([
      'tab' => $tab,
      'tahun' => $tahun,
      'bulan' => $bulan ?: null,
      'kelompok' => $tab === 'demografi' ? $kelompok : null,
  ], fn ($v) => $v !== null);
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Laporan &amp; <span>Rekap</span></h1>
            <p>Rekap berkala kependudukan, demografi, layanan surat, dan pengaduan {{ $desa->sebutan_desa }} <strong>{{ $desa->nama_desa }}</strong> siap cetak &amp; unduh.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('laporan.ekspor', array_merge(['format' => 'pdf', 'stream' => 1], $queryEkspor)) }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2">
              <i class="bi bi-printer"></i> Pratinjau Cetak
            </a>
            <div class="dropdown">
              <button class="btn btn-primary dropdown-toggle d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-download"></i> Ekspor
              </button>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('laporan.ekspor', array_merge(['format' => 'excel'], $queryEkspor)) }}"><i class="bi bi-file-earmark-excel text-success"></i> Unduh Excel (.xlsx)</a></li>
                <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('laporan.ekspor', array_merge(['format' => 'pdf'], $queryEkspor)) }}"><i class="bi bi-file-earmark-pdf text-danger"></i> Unduh PDF (.pdf)</a></li>
              </ul>
            </div>
          </div>
        </div>

        {{-- Navigasi Tab Jenis Laporan --}}
        <ul class="nav nav-pills sd-pill-tabs gap-2 mb-3" role="tablist">
          @foreach (LaporanController::TABS as $kunci => [$label, $ikon])
            <li class="nav-item" role="presentation">
              <a class="nav-link d-inline-flex align-items-center gap-2 @if($tab === $kunci) active @endif"
                 href="{{ route('laporan.index', ['tab' => $kunci, 'tahun' => $tahun, 'bulan' => $bulan]) }}">
                <i class="bi {{ $ikon }}" aria-hidden="true"></i> {{ $label }}
              </a>
            </li>
          @endforeach
        </ul>

        {{-- Filter Periode / Kelompok --}}
        <form class="card filter-panel mb-3" method="get" action="{{ route('laporan.index') }}">
          <input type="hidden" name="tab" value="{{ $tab }}" />
          <div class="card-body">
            <div class="row g-3 align-items-end">
              @if ($tab === 'demografi')
                <div class="col-12 col-md-5 col-lg-4">
                  <label class="form-label" for="fKelompok">Kelompokkan Berdasarkan</label>
                  <select class="form-select" id="fKelompok" name="kelompok" onchange="this.form.submit()">
                    @foreach (LaporanController::KELOMPOK_DEMOGRAFI as $k => $lbl)
                      <option value="{{ $k }}" @selected($kelompok === $k)>{{ $lbl }}</option>
                    @endforeach
                  </select>
                </div>
              @else
                <div class="col-6 col-md-3 col-lg-2">
                  <label class="form-label" for="fTahun">Tahun</label>
                  <select class="form-select" id="fTahun" name="tahun">
                    @foreach ($daftarTahun as $th)
                      <option value="{{ $th }}" @selected($tahun === $th)>{{ $th }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                  <label class="form-label" for="fBulan">Bulan</label>
                  <select class="form-select" id="fBulan" name="bulan">
                    <option value="0" @selected($bulan === 0)>Semua Bulan (Tahunan)</option>
                    @foreach (Surat::BULAN as $no => $namaBulan)
                      <option value="{{ $no }}" @selected($bulan === $no)>{{ $namaBulan }}</option>
                    @endforeach
                  </select>
                </div>
              @endif
              <div class="col-12 col-md-auto">
                <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit">
                  <i class="bi bi-funnel"></i> Tampilkan
                </button>
                <a class="btn btn-ghost d-inline-flex align-items-center gap-2 ms-1" href="{{ route('laporan.index', ['tab' => $tab]) }}">
                  <i class="bi bi-arrow-counterclockwise"></i> Reset
                </a>
              </div>
            </div>
          </div>
        </form>

        {{-- Kartu Ringkas --}}
        <div class="row g-3 mb-4">
          @foreach ($stats as $s)
            <div class="col-6 col-lg-3">
              <div class="stat-chip">
                <span class="stat-chip__icon {{ $s['tint'] }}"><i class="bi {{ $s['ikon'] }}"></i></span>
                <div>
                  <div class="stat-chip__value">{{ number_format($s['nilai'], 0, ',', '.') }}</div>
                  <div class="stat-chip__label">{{ $s['label'] }}</div>
                  <small class="text-muted-2">{{ $s['sub'] }}</small>
                </div>
              </div>
            </div>
          @endforeach
        </div>

        {{-- Tabel Laporan --}}
        <div class="card">
          <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
              <h2 class="card-title mb-0">{{ $judulLaporan }}</h2>
              <small class="text-muted-2">
                @if ($tab === 'demografi')
                  Basis data: seluruh penduduk hidup aktif per {{ now()->translatedFormat('d M Y') }}
                @else
                  Periode: <strong>{{ $periodeLabel }}</strong>
                @endif
              </small>
            </div>
            <span class="badge-soft is-info">{{ count($barisEkspor) }} baris</span>
          </div>

          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  @foreach ($headings as $idx => $h)
                    @php
                      $angka = $idx === 0 || in_array($h, ['Laki-laki', 'Perempuan', 'Jumlah', 'Persentase', 'Selesai', 'Diproses/Menunggu', 'Diproses', 'Baru', 'Ditolak', 'Total'], true);
                    @endphp
                    <th scope="col" class="{{ $angka ? 'text-end' : '' }}">{{ $h }}</th>
                  @endforeach
                </tr>
              </thead>
              <tbody>
                @forelse ($barisEkspor as $row)
                  @php
                    $isTotal = ($row[0] === '' || str_starts_with((string) ($row[1] ?? ''), 'Pertumbuhan Bersih') || str_starts_with((string) ($row[1] ?? ''), 'Penduduk Hidup Aktif'));
                  @endphp
                  <tr class="{{ $isTotal ? 'table-light fw-semibold' : '' }}">
                    @foreach ($row as $idx => $sel)
                      @php
                        $h = $headings[$idx] ?? '';
                        $angka = $idx === 0 || in_array($h, ['Laki-laki', 'Perempuan', 'Jumlah', 'Persentase', 'Selesai', 'Diproses/Menunggu', 'Diproses', 'Baru', 'Ditolak', 'Total'], true);
                      @endphp
                      <td class="{{ $angka ? 'text-end mono' : '' }}">{{ is_int($sel) ? number_format($sel, 0, ',', '.') : $sel }}</td>
                    @endforeach
                  </tr>
                @empty
                  <tr>
                    <td colspan="{{ count($headings) }}" class="text-center text-muted-2 py-4">
                      <i class="bi bi-inbox fs-4 d-block mb-1"></i>
                      Tidak ada data untuk periode yang dipilih.
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
@endsection
