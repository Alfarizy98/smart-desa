@extends('layouts.app')

@section('title', 'Perpustakaan Digital · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@use('App\Models\PerpustakaanBuku', 'Buku')

@php
  $sortLink = fn (string $kolom, string $awal = 'asc') => request()->fullUrlWithQuery([
      'sort' => $kolom,
      'dir' => request('sort') === $kolom ? (request('dir') === 'asc' ? 'desc' : 'asc') : $awal,
      'page' => null,
  ]);
@endphp

@push('styles')
  <link href="{{ asset('assets/css/perpustakaan.css') }}?v={{ filemtime(public_path('assets/css/perpustakaan.css')) }}" rel="stylesheet" />
@endpush

@section('content')
        <div class="page-head">
          <div>
            <h1>Perpustakaan <span>Digital</span></h1>
            <p>Koleksi buku PDF yang bisa dibaca dan diunduh warga lewat situs desa.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('web.perpustakaan') }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-box-arrow-up-right"></i> Lihat di Web</a>
            @can('perpustakaan.tambah')
              <a href="{{ route('perpustakaan.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-plus-lg"></i> Tambah Buku</a>
            @endcan
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <div class="row g-3 mb-4">
          @foreach ([
            ['total', 'tint-green', 'bi-book-fill', 'Judul Buku'],
            ['terbit', 'tint-blue', 'bi-globe2', 'Terbit'],
            ['dibaca', 'tint-amber', 'bi-eye-fill', 'Kali Dibaca'],
            ['diunduh', 'tint-purple', 'bi-download', 'Kali Diunduh'],
          ] as [$k, $tint, $ikon, $label])
            <div class="col-6 col-lg-3">
              <div class="stat-chip">
                <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                <div><div class="stat-chip__value">{{ number_format($stats[$k], 0, ',', '.') }}</div><div class="stat-chip__label">{{ $label }}</div></div>
              </div>
            </div>
          @endforeach
        </div>

        <form class="card filter-panel mb-3" method="get" action="{{ route('perpustakaan.index') }}" role="search">
          <div class="card-body">
            <div class="row g-3 align-items-end">
              <div class="col-lg-4">
                <label class="form-label" for="fCari">Cari</label>
                <input type="search" class="form-control" id="fCari" name="q" value="{{ request('q') }}" placeholder="Judul, penulis, atau ISBN…" />
              </div>
              <div class="col-sm-6 col-lg-3">
                <label class="form-label" for="fKategori">Kategori</label>
                <select class="form-select" id="fKategori" name="kategori">
                  <option value="">Semua Kategori</option>
                  @foreach (Buku::KATEGORI as $k)<option @selected(request('kategori') === $k)>{{ $k }}</option>@endforeach
                </select>
              </div>
              <div class="col-sm-6 col-lg-2">
                <label class="form-label" for="fStatus">Status</label>
                <select class="form-select" id="fStatus" name="status">
                  <option value="">Semua</option>
                  @foreach (Buku::STATUS as $st)<option @selected(request('status') === $st)>{{ $st }}</option>@endforeach
                </select>
              </div>
              <div class="col-lg-3 d-flex gap-2">
                <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit"><i class="bi bi-search"></i> Terapkan</button>
                <a class="btn btn-ghost" href="{{ route('perpustakaan.index') }}">Reset</a>
              </div>
            </div>
          </div>
        </form>

        <div class="card">
          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Aksi</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('judul') }}">Buku <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('kategori') }}">Kategori <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Berkas</th>
                  <th scope="col" class="text-center"><a class="text-reset text-decoration-none" href="{{ $sortLink('dibaca', 'desc') }}">Dibaca <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col" class="text-center"><a class="text-reset text-decoration-none" href="{{ $sortLink('diunduh', 'desc') }}">Diunduh <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Status</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($buku as $b)
                  <tr>
                    <td class="text-muted-2">{{ $buku->firstItem() + $loop->index }}</td>
                    <td class="text-nowrap">
                      <div class="row-actions">
                        <a href="{{ route('perpustakaan.berkas', $b) }}" target="_blank" rel="noopener" class="btn btn-ghost" title="Buka PDF" aria-label="Buka PDF {{ $b->judul }}"><i class="bi bi-eye text-primary"></i></a>
                        @can('perpustakaan.ubah')
                          <a href="{{ route('perpustakaan.edit', $b) }}" class="btn btn-ghost" title="Ubah" aria-label="Ubah {{ $b->judul }}"><i class="bi bi-pencil text-warning"></i></a>
                        @endcan
                        @can('perpustakaan.hapus')
                          <button type="button" class="btn btn-ghost" title="Hapus" aria-label="Hapus {{ $b->judul }}" data-bs-toggle="modal" data-bs-target="#hapusModal" data-action="{{ route('perpustakaan.destroy', $b) }}" data-judul="{{ $b->judul }}"><i class="bi bi-trash text-danger"></i></button>
                        @endcan
                      </div>
                    </td>
                    <td>
                      <div class="d-flex align-items-center gap-2">
                        @include('perpustakaan._sampul', ['b' => $b, 'kelas' => 'pp-sampul--kecil'])
                        <div>
                          <span class="fw-semibold d-block">{{ $b->judul }}</span>
                          <small class="text-muted-2">{{ collect([$b->penulis, $b->tahun])->filter()->join(' · ') ?: '-' }}</small>
                        </div>
                      </div>
                    </td>
                    <td class="small">{{ $b->kategori }}</td>
                    <td class="mono small text-nowrap">{{ $b->ukuran_label }}</td>
                    <td class="text-center mono">{{ $b->dibaca }}</td>
                    <td class="text-center mono">{{ $b->diunduh }}</td>
                    <td><span class="badge-soft {{ $b->status === 'Terbit' ? 'is-active' : 'is-inactive' }}">{{ $b->status }}</span></td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <div class="empty-state @if($buku->isNotEmpty()) d-none @endif">
            <i class="bi bi-book"></i>
            <p>Belum ada buku yang cocok.</p>
          </div>

          <div class="table-foot">
            <span class="small text-muted-2">{{ $buku->firstItem() ?? 0 }}–{{ $buku->lastItem() ?? 0 }} dari {{ $buku->total() }} buku</span>
            <nav aria-label="Navigasi halaman">{{ $buku->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('modals')
  @include('pembangunan._modal-hapus', ['judul' => 'Hapus Buku?', 'pesan' => 'akan dihapus dari perpustakaan. Berkas PDF-nya tetap ada di Media & Library.'])
@endpush
