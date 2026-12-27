@extends('layouts.app')

@section('title', 'Tanah Desa · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\TanahDesa;
  $sortLink = fn (string $kolom) => request()->fullUrlWithQuery(['sort' => $kolom, 'dir' => request('sort') === $kolom && request('dir') === 'asc' ? 'desc' : 'asc', 'page' => null]);
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Tanah <span>Desa</span></h1>
            <p>Bidang tanah kas desa dan tanah di wilayah desa — sumber <a href="{{ route('buku-administrasi.show', 'tanah-kas') }}">Buku Tanah Kas Desa</a> dan <a href="{{ route('buku-administrasi.show', 'tanah') }}">Buku Tanah di Desa</a>.</p>
          </div>
          @can('buku_administrasi.tambah')
            <div class="dropdown">
              <button class="btn btn-primary dropdown-toggle d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-plus-lg"></i> Tambah Bidang</button>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('tanah-desa.create', ['kategori' => TanahDesa::KAS_DESA]) }}">Tanah Kas Desa</a></li>
                <li><a class="dropdown-item" href="{{ route('tanah-desa.create', ['kategori' => TanahDesa::DI_DESA]) }}">Tanah di Desa (perorangan/badan hukum)</a></li>
              </ul>
            </div>
          @endcan
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <div class="row g-3 mb-4">
          @foreach ([
            [$stats['kas'], 'tint-green', 'bi-bank', 'Bidang Tanah Kas Desa'],
            [rtrim(rtrim(number_format($stats['luas_kas'], 2, ',', '.'), '0'), ',') . ' m²', 'tint-amber', 'bi-bounding-box', 'Luas Tanah Kas Desa'],
            [$stats['desa'], 'tint-blue', 'bi-houses', 'Bidang Tanah di Desa'],
            [$stats['sertifikat'], 'tint-purple', 'bi-patch-check', 'Sudah Bersertifikat'],
          ] as [$nilai, $tint, $ikon, $label])
            <div class="col-6 col-lg-3">
              <div class="stat-chip">
                <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                <div><div class="stat-chip__value">{{ $nilai }}</div><div class="stat-chip__label">{{ $label }}</div></div>
              </div>
            </div>
          @endforeach
        </div>

        <ul class="nav nav-pills sd-pill-tabs gap-2 mb-3">
          @foreach (['' => 'Semua', TanahDesa::KAS_DESA => 'Tanah Kas Desa', TanahDesa::DI_DESA => 'Tanah di Desa'] as $k => $lbl)
            <li class="nav-item"><a class="nav-link @if((string) request('kategori') === $k) active @endif" href="{{ route('tanah-desa.index', array_filter(['kategori' => $k])) }}">{{ $lbl }}</a></li>
          @endforeach
        </ul>

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('tanah-desa.index') }}" role="search">
                @foreach (request()->only(['kategori', 'per_page']) as $k => $nilai)<input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />@endforeach
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari pemilik, nomor sertifikat, atau lokasi…" aria-label="Cari tanah" />
              </form>
              <span class="text-muted-2 small d-none d-md-inline">{{ $tanah->total() }} bidang</span>
            </div>
          </div>
          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Aksi</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('pemilik') }}">Pemilik <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Status Hak / Sertifikat</th>
                  <th scope="col" class="text-end"><a class="text-reset text-decoration-none" href="{{ $sortLink('luas') }}">Luas <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Penggunaan</th>
                  <th scope="col">Lokasi</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($tanah as $t)
                  <tr>
                    <td class="text-muted-2">{{ $tanah->firstItem() + $loop->index }}</td>
                    <td class="text-nowrap">
                      <div class="row-actions">
                        @can('buku_administrasi.ubah')
                          <a href="{{ route('tanah-desa.edit', $t) }}" class="btn btn-ghost" title="Ubah" aria-label="Ubah bidang tanah {{ $t->pemilik }}"><i class="bi bi-pencil text-warning"></i></a>
                        @endcan
                        @can('buku_administrasi.hapus')
                          <button type="button" class="btn btn-ghost" title="Hapus" aria-label="Hapus bidang tanah {{ $t->pemilik }}" data-bs-toggle="modal" data-bs-target="#hapusModal" data-action="{{ route('tanah-desa.destroy', $t) }}" data-judul="{{ $t->pemilik }} — {{ $t->luas_teks }}"><i class="bi bi-trash text-danger"></i></button>
                        @endcan
                      </div>
                    </td>
                    <td>
                      <span class="fw-semibold d-block">{{ $t->pemilik }}</span>
                      <span class="badge-soft {{ $t->kategori === TanahDesa::KAS_DESA ? 'is-active' : 'is-info' }}">{{ $t->kategori }}</span>
                    </td>
                    <td>{{ $t->status_hak }}<small class="d-block text-muted-2 mono">{{ $t->nomor_sertifikat ?: 'tanpa nomor' }}</small></td>
                    <td class="text-end mono text-nowrap">{{ $t->luas_teks }}</td>
                    <td>{{ $t->penggunaan }}</td>
                    <td><small>{{ $t->lokasi ?: '-' }}</small></td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
          <div class="empty-state @if($tanah->isNotEmpty()) d-none @endif"><i class="bi bi-bounding-box"></i><p>Belum ada data bidang tanah.</p></div>
          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('tanah-desa.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)<input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />@endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()" data-native>
                @foreach ([15, 25, 50] as $pp)<option @selected($tanah->perPage() === $pp)>{{ $pp }}</option>@endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $tanah->firstItem() ?? 0 }}–{{ $tanah->lastItem() ?? 0 }} · {{ $tanah->total() }} bidang</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $tanah->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('modals')
  @include('pembangunan._modal-hapus', ['judul' => 'Hapus Bidang Tanah?', 'pesan' => 'akan dihapus permanen dari buku tanah.'])
@endpush
