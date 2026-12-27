@extends('layouts.app')

@section('title', 'Buku Administrasi Desa · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php use App\Support\BukuAdministrasi; @endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Buku Administrasi <span>Desa</span></h1>
            <p>Buku administrasi umum, penduduk, dan pembangunan sesuai Permendagri No. 47 Tahun 2016 — tersusun otomatis dari data yang sudah ada, siap cetak &amp; unduh.</p>
          </div>
          @can('buku_administrasi.tambah')
            <div class="dropdown">
              <button class="btn btn-primary dropdown-toggle d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-plus-lg"></i> Catat Data</button>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('inventaris.create') }}"><i class="bi bi-box-seam text-success"></i> Barang Inventaris</a></li>
                <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('tanah-desa.create') }}"><i class="bi bi-bounding-box text-warning"></i> Bidang Tanah</a></li>
                <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('agenda-surat.create', ['jenis' => 'Masuk']) }}"><i class="bi bi-envelope-arrow-down text-primary"></i> Surat Masuk</a></li>
                <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('agenda-surat.create', ['jenis' => 'Keluar']) }}"><i class="bi bi-envelope-arrow-up text-primary"></i> Surat Keluar</a></li>
              </ul>
            </div>
          @endcan
        </div>

        <div class="row g-3 mb-4">
          @foreach ([
            [$stats['buku'], 'tint-green', 'bi-journals', 'Buku Administrasi'],
            [number_format($stats['inventaris'], 0, ',', '.'), 'tint-blue', 'bi-box-seam', 'Barang Inventaris Aktif'],
            [rtrim(rtrim(number_format($stats['tanah'], 2, ',', '.'), '0'), ',') . ' m²', 'tint-amber', 'bi-bounding-box', 'Luas Tanah Kas Desa'],
            [number_format($stats['agenda'], 0, ',', '.'), 'tint-purple', 'bi-envelope-paper', 'Agenda Surat ' . now()->year],
          ] as [$nilai, $tint, $ikon, $label])
            <div class="col-6 col-lg-3">
              <div class="stat-chip">
                <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                <div><div class="stat-chip__value">{{ $nilai }}</div><div class="stat-chip__label">{{ $label }}</div></div>
              </div>
            </div>
          @endforeach
        </div>

        @foreach (BukuAdministrasi::KATEGORI as $kat => [$labelKat, $ikonKat, $tintKat])
          @continue(! isset($buku[$kat]))
          <section class="card mb-3">
            <div class="card-header">
              <h2 class="card-title mb-0"><i class="bi {{ $ikonKat }} text-success me-1"></i> {{ $labelKat }} <small class="text-muted-2 fw-normal">({{ $buku[$kat]->count() }} buku)</small></h2>
            </div>
            <div class="card-body">
              <div class="ba-grid">
                @foreach ($buku[$kat] as $b)
                  <a class="quick-action text-decoration-none" href="{{ route('buku-administrasi.show', $b['kode']) }}">
                    <span class="quick-action__icon {{ $tintKat }}"><i class="bi bi-journal-bookmark"></i></span>
                    <strong>{{ $b['judul'] }}</strong>
                    <small><i class="bi bi-database"></i> {{ $b['sumber'] }}</small>
                    <small class="text-muted-2">{{ ['tahun' => 'Per tahun', 'bulan' => 'Per bulan / tahun'][$b['periode']] ?? 'Keadaan terkini' }}</small>
                  </a>
                @endforeach
              </div>
            </div>
          </section>
        @endforeach

        <div class="form-hint"><i class="bi bi-info-circle"></i> Buku Administrasi Keuangan belum tersedia karena modul Keuangan/APBDes belum ada. Buku lain bersifat baca-saja: perbaiki isinya lewat modul sumbernya.</div>
@endsection

@push('styles')
  <style>
    .ba-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: .85rem; }
    .ba-grid .quick-action { height: 100%; }
  </style>
@endpush
