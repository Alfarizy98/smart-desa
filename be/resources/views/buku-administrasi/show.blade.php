@extends('layouts.app')

@section('title', $info['judul'] . ' · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\Surat;
  $query = array_filter(['tahun' => $info['periode'] ? $tahun : null, 'bulan' => $bulan ?: null]);
  $angka = array_flip($data['angka']);
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Buku <span>{{ \Illuminate\Support\Str::after($info['judul'], 'Buku ') }}</span></h1>
            <p>{{ \App\Support\BukuAdministrasi::KATEGORI[$info['kategori']][0] }} · Sumber data: <strong>{{ $info['sumber'] }}</strong></p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('buku-administrasi.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Semua Buku</a>
            @if ($info['kelola'] && $info['modul'] && auth()->user()?->can($info['modul'] . '.lihat'))
              <a href="{{ route($info['kelola']) }}" class="btn btn-soft d-inline-flex align-items-center gap-2"><i class="bi bi-pencil-square"></i> Kelola Data</a>
            @endif
            <a href="{{ route('buku-administrasi.ekspor', ['buku' => $info['kode'], 'format' => 'pdf'] + $query) }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-printer"></i> Cetak</a>
            <div class="dropdown">
              <button class="btn btn-primary dropdown-toggle d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-download"></i> Ekspor</button>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('buku-administrasi.ekspor', ['buku' => $info['kode'], 'format' => 'excel'] + $query) }}"><i class="bi bi-file-earmark-excel text-success"></i> Unduh Excel (.xlsx)</a></li>
                <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('buku-administrasi.ekspor', ['buku' => $info['kode'], 'format' => 'pdf', 'unduh' => 1] + $query) }}"><i class="bi bi-file-earmark-pdf text-danger"></i> Unduh PDF (.pdf)</a></li>
              </ul>
            </div>
          </div>
        </div>

        @if ($info['periode'])
          <form class="card filter-panel mb-3" method="get" action="{{ route('buku-administrasi.show', $info['kode']) }}">
            <div class="card-body">
              <div class="row g-3 align-items-end">
                <div class="col-6 col-md-3 col-lg-2">
                  <label class="form-label" for="fTahun">Tahun</label>
                  <select class="form-select" id="fTahun" name="tahun" data-search="false">
                    @foreach (range(now()->year + 1, now()->year - 9) as $th)
                      <option value="{{ $th }}" @selected($tahun === $th)>{{ $th }}</option>
                    @endforeach
                  </select>
                </div>
                @if ($info['periode'] === 'bulan')
                  <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label" for="fBulan">Bulan</label>
                    <select class="form-select" id="fBulan" name="bulan" data-search="false">
                      <option value="0" @selected($bulan === 0)>Semua Bulan (Tahunan)</option>
                      @foreach (Surat::BULAN as $no => $namaBulan)
                        <option value="{{ $no }}" @selected($bulan === $no)>{{ $namaBulan }}</option>
                      @endforeach
                    </select>
                  </div>
                @endif
                <div class="col-12 col-md-auto">
                  <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit"><i class="bi bi-funnel"></i> Tampilkan</button>
                </div>
              </div>
            </div>
          </form>
        @endif

        <div class="card">
          <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
              <h2 class="card-title mb-0">{{ $info['judul'] }}</h2>
              <small class="text-muted-2">{{ $periodeLabel }}</small>
            </div>
            <span class="badge-soft is-info">{{ $baris->total() }} baris</span>
          </div>
          <div class="table-wrap">
            <table class="table table-sm align-middle mb-0 ba-tabel">
              <thead>
                <tr>
                  @foreach ($data['kolom'] as $i => $k)
                    <th scope="col" class="{{ isset($angka[$i]) ? 'text-end' : '' }}">{{ $k }}</th>
                  @endforeach
                </tr>
              </thead>
              <tbody>
                @foreach ($baris as $r)
                  <tr class="{{ ($r[0] ?? null) === '' ? 'table-light fw-semibold' : '' }}">
                    @foreach ($r as $i => $sel)
                      <td class="{{ isset($angka[$i]) ? 'text-end mono' : '' }}">{{ $sel }}</td>
                    @endforeach
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
          @if ($baris->isEmpty())
            <div class="empty-state">
              <i class="bi bi-journal-x"></i>
              <p>Belum ada isi untuk {{ strtolower($periodeLabel) }}.
                @if ($info['kelola'] && $info['modul'] && auth()->user()?->can($info['modul'] . '.lihat'))
                  Isi datanya lewat <a href="{{ route($info['kelola']) }}">{{ $info['sumber'] }}</a>.
                @endif
              </p>
            </div>
          @endif
          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('buku-administrasi.show', $info['kode']) }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Baris per halaman" onchange="this.form.submit()" data-native>
                @foreach ([25, 50, 100] as $pp)
                  <option @selected($baris->perPage() === $pp)>{{ $pp }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $baris->firstItem() ?? 0 }}–{{ $baris->lastItem() ?? 0 }} · {{ $baris->total() }} baris</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $baris->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('styles')
  <style>.ba-tabel th { white-space: nowrap; font-size: .72rem; } .ba-tabel td { font-size: .82rem; }</style>
@endpush
