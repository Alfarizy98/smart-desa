@extends('layouts.app')

@section('title', 'Inventaris Desa · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\InventarisDesa;
  $sortLink = fn (string $kolom) => request()->fullUrlWithQuery(['sort' => $kolom, 'dir' => request('sort') === $kolom && request('dir') === 'asc' ? 'desc' : 'asc', 'page' => null]);
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Inventaris <span>Desa</span></h1>
            <p>Barang dan bangunan milik desa — sumber <a href="{{ route('buku-administrasi.show', 'inventaris') }}">Buku Inventaris dan Kekayaan Desa</a>. Tanah dicatat di menu <a href="{{ route('tanah-desa.index') }}">Tanah Desa</a>.</p>
          </div>
          @can('buku_administrasi.tambah')
            <a href="{{ route('inventaris.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-plus-lg"></i> Tambah Barang</a>
          @endcan
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <div class="row g-3 mb-4">
          @foreach ([
            [number_format($stats['aktif'], 0, ',', '.'), 'tint-green', 'bi-box-seam', 'Barang Aktif'],
            ['Rp ' . number_format($stats['nilai'], 0, ',', '.'), 'tint-blue', 'bi-cash-stack', 'Nilai Perolehan'],
            [number_format($stats['rusak'], 0, ',', '.'), 'tint-amber', 'bi-tools', 'Kondisi Rusak'],
            [number_format($stats['dihapus'], 0, ',', '.'), 'tint-purple', 'bi-archive', 'Sudah Dihapuskan'],
          ] as [$nilai, $tint, $ikon, $label])
            <div class="col-6 col-lg-3">
              <div class="stat-chip">
                <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                <div><div class="stat-chip__value">{{ $nilai }}</div><div class="stat-chip__label">{{ $label }}</div></div>
              </div>
            </div>
          @endforeach
        </div>

        <form class="card filter-panel mb-3" method="get" action="{{ route('inventaris.index') }}">
          <div class="card-header"><h2 class="card-title"><i class="bi bi-funnel-fill text-success me-1"></i> Filter Inventaris</h2></div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-md-6 col-lg-3">
                <label class="form-label" for="fGol">Golongan</label>
                <select class="form-select" id="fGol" name="golongan" data-search="false">
                  <option value="">Semua Golongan</option>
                  @foreach (InventarisDesa::GOLONGAN as $g)<option @selected(request('golongan') === $g)>{{ $g }}</option>@endforeach
                </select>
              </div>
              <div class="col-md-6 col-lg-3">
                <label class="form-label" for="fAsal">Asal Barang</label>
                <select class="form-select" id="fAsal" name="asal" data-search="false">
                  <option value="">Semua Asal</option>
                  @foreach (InventarisDesa::ASAL as $a)<option @selected(request('asal') === $a)>{{ $a }}</option>@endforeach
                </select>
              </div>
              <div class="col-md-6 col-lg-3">
                <label class="form-label" for="fKondisi">Kondisi</label>
                <select class="form-select" id="fKondisi" name="kondisi" data-search="false">
                  <option value="">Semua Kondisi</option>
                  @foreach (InventarisDesa::KONDISI as $k)<option @selected(request('kondisi') === $k)>{{ $k }}</option>@endforeach
                </select>
              </div>
              <div class="col-md-6 col-lg-3">
                <label class="form-label" for="fStatus">Status</label>
                <select class="form-select" id="fStatus" name="status" data-search="false">
                  <option value="">Semua</option>
                  <option value="aktif" @selected(request('status') === 'aktif')>Masih dimiliki</option>
                  <option value="dihapus" @selected(request('status') === 'dihapus')>Sudah dihapuskan</option>
                </select>
              </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit"><i class="bi bi-search"></i> Terapkan Filter</button>
              <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('inventaris.index') }}"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
            </div>
          </div>
        </form>

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('inventaris.index') }}" role="search">
                @foreach (request()->only(['golongan', 'asal', 'kondisi', 'status', 'per_page']) as $k => $nilai)<input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />@endforeach
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nama, kode, merk, atau lokasi…" aria-label="Cari barang" />
              </form>
              <span class="text-muted-2 small d-none d-md-inline">{{ $inventaris->total() }} barang</span>
            </div>
          </div>
          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Aksi</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('kode_barang') }}">Kode <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('nama_barang') }}">Nama Barang <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col" class="text-center">Jumlah</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('tahun_perolehan') }}">Tahun <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Asal</th>
                  <th scope="col" class="text-end"><a class="text-reset text-decoration-none" href="{{ $sortLink('harga') }}">Nilai <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Kondisi</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($inventaris as $i)
                  <tr>
                    <td class="text-muted-2">{{ $inventaris->firstItem() + $loop->index }}</td>
                    <td class="text-nowrap">
                      <div class="row-actions">
                        @can('buku_administrasi.ubah')
                          <a href="{{ route('inventaris.edit', $i) }}" class="btn btn-ghost" title="Ubah" aria-label="Ubah {{ $i->nama_barang }}"><i class="bi bi-pencil text-warning"></i></a>
                        @endcan
                        @can('buku_administrasi.hapus')
                          <button type="button" class="btn btn-ghost" title="Hapus" aria-label="Hapus {{ $i->nama_barang }}" data-bs-toggle="modal" data-bs-target="#hapusModal" data-action="{{ route('inventaris.destroy', $i) }}" data-judul="{{ $i->nama_barang }} ({{ $i->kode_barang }})"><i class="bi bi-trash text-danger"></i></button>
                        @endcan
                      </div>
                    </td>
                    <td class="mono text-nowrap">{{ $i->kode_barang }}</td>
                    <td>
                      <span class="fw-semibold d-block">{{ $i->nama_barang }}</span>
                      <small class="text-muted-2">{{ $i->golongan }}@if($i->merk_tipe) · {{ $i->merk_tipe }}@endif @if($i->lokasi) · <i class="bi bi-geo-alt"></i> {{ $i->lokasi }}@endif</small>
                    </td>
                    <td class="text-center mono text-nowrap">{{ $i->jumlah }} {{ $i->satuan }}</td>
                    <td class="mono">{{ $i->tahun_perolehan }}</td>
                    <td><small>{{ $i->asal }}</small></td>
                    <td class="text-end mono text-nowrap">{{ $i->harga_teks }}</td>
                    <td>
                      <span class="badge-soft {{ $i->badge_kondisi }}">{{ $i->dihapus ? 'Dihapus (' . $i->alasan_hapus . ')' : $i->kondisi }}</span>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
          <div class="empty-state @if($inventaris->isNotEmpty()) d-none @endif"><i class="bi bi-box-seam"></i><p>Belum ada barang inventaris yang cocok.</p></div>
          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('inventaris.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)<input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />@endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()" data-native>
                @foreach ([15, 25, 50] as $pp)<option @selected($inventaris->perPage() === $pp)>{{ $pp }}</option>@endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $inventaris->firstItem() ?? 0 }}–{{ $inventaris->lastItem() ?? 0 }} · {{ $inventaris->total() }} barang</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $inventaris->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('modals')
  @include('pembangunan._modal-hapus', ['judul' => 'Hapus Data Barang?', 'pesan' => 'akan dihapus permanen dari buku inventaris. Untuk barang yang rusak/dijual/disumbangkan, sebaiknya isi Penghapusan di form ubah agar riwayatnya tetap tercatat.'])
@endpush
