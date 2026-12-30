@extends('layouts.app')

@section('title', 'Lembaga Desa · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\Lembaga;
  $sortLink = fn (string $kolom, string $awal = 'asc') => request()->fullUrlWithQuery([
      'sort' => $kolom,
      'dir' => request('sort') === $kolom ? (request('dir') === 'asc' ? 'desc' : 'asc') : $awal,
      'page' => null,
  ]);
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Lembaga <span>Desa</span></h1>
            <p>Lembaga kemasyarakatan dan kelompok warga (BPD, LPM, PKK, Karang Taruna, dll.) beserta pengurus dan anggotanya.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('web.lembaga') }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-box-arrow-up-right"></i> Lihat di Web</a>
            @can('lembaga.tambah')
              <a href="{{ route('lembaga.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-plus-lg"></i> Tambah Lembaga</a>
            @endcan
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <div class="row g-3 mb-4">
          @foreach ([
            ['total', 'tint-green', 'bi-diagram-3-fill', 'Lembaga'],
            ['aktif', 'tint-blue', 'bi-check-circle-fill', 'Lembaga Aktif'],
            ['anggota', 'tint-amber', 'bi-people-fill', 'Total Keanggotaan'],
            ['warga', 'tint-purple', 'bi-person-check-fill', 'Warga Terlibat'],
          ] as [$k, $tint, $ikon, $label])
            <div class="col-6 col-lg-3">
              <div class="stat-chip">
                <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                <div><div class="stat-chip__value">{{ $stats[$k] }}</div><div class="stat-chip__label">{{ $label }}</div></div>
              </div>
            </div>
          @endforeach
        </div>

        <form class="card filter-panel mb-3" method="get" action="{{ route('lembaga.index') }}">
          <div class="card-header"><h2 class="card-title"><i class="bi bi-funnel-fill text-success me-1"></i> Filter Lembaga</h2></div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-md-6 col-lg-4">
                <label class="form-label" for="fKategori">Kategori</label>
                <select class="form-select" id="fKategori" name="kategori">
                  <option value="">Semua Kategori</option>
                  @foreach (Lembaga::KATEGORI as $k)
                    <option @selected(request('kategori') === $k)>{{ $k }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6 col-lg-3">
                <label class="form-label" for="fStatus">Status</label>
                <select class="form-select" id="fStatus" name="status">
                  <option value="">Semua</option>
                  @foreach (Lembaga::STATUS as $st)
                    <option @selected(request('status') === $st)>{{ $st }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit"><i class="bi bi-search"></i> Terapkan Filter</button>
              <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('lembaga.index') }}"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
            </div>
          </div>
        </form>

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('lembaga.index') }}" role="search">
                @foreach (request()->only(['kategori', 'status', 'per_page']) as $k => $nilai)
                  <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
                @endforeach
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nama, kode, atau nomor SK…" aria-label="Cari lembaga" />
              </form>
              <span class="text-muted-2 small d-none d-md-inline">{{ $lembaga->total() }} lembaga</span>
            </div>
          </div>

          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Aksi</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('kode') }}">Kode <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('nama') }}">Nama Lembaga <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Ketua</th>
                  <th scope="col" class="text-center"><a class="text-reset text-decoration-none" href="{{ $sortLink('anggota_count', 'desc') }}">Anggota <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Status</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($lembaga as $l)
                  <tr>
                    <td class="text-muted-2">{{ $lembaga->firstItem() + $loop->index }}</td>
                    <td class="text-nowrap">
                      <div class="row-actions">
                        <a href="{{ route('lembaga.show', $l) }}" class="btn btn-ghost" title="Rincian & anggota" aria-label="Lihat {{ $l->nama }}"><i class="bi bi-eye text-primary"></i></a>
                        <a href="{{ route('lembaga.struktur', $l) }}" class="btn btn-ghost" title="Struktur organisasi" aria-label="Struktur organisasi {{ $l->nama }}"><i class="bi bi-diagram-3 text-success"></i></a>
                        @can('lembaga.ubah')
                          <a href="{{ route('lembaga.edit', $l) }}" class="btn btn-ghost" title="Ubah" aria-label="Ubah {{ $l->nama }}"><i class="bi bi-pencil text-warning"></i></a>
                        @endcan
                        @can('lembaga.hapus')
                          <button type="button" class="btn btn-ghost" title="Hapus" aria-label="Hapus {{ $l->nama }}" data-bs-toggle="modal" data-bs-target="#hapusModal" data-action="{{ route('lembaga.destroy', $l) }}" data-judul="{{ $l->nama }}"><i class="bi bi-trash text-danger"></i></button>
                        @endcan
                      </div>
                    </td>
                    <td class="mono text-nowrap">{{ $l->kode }}</td>
                    <td>
                      <a href="{{ route('lembaga.show', $l) }}" class="fw-semibold text-reset text-decoration-none d-block">{{ $l->nama }}</a>
                      <small class="text-muted-2">{{ $l->kategori }}</small>
                    </td>
                    <td>{{ $l->ketua?->penduduk?->nama ?? '-' }}</td>
                    <td class="text-center mono">{{ $l->anggota_count }}</td>
                    <td><span class="badge-soft {{ $l->status === 'Aktif' ? 'is-active' : 'is-inactive' }}">{{ $l->status }}</span></td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <div class="empty-state @if($lembaga->isNotEmpty()) d-none @endif">
            <i class="bi bi-diagram-3"></i>
            <p>Belum ada lembaga yang cocok dengan filter.</p>
          </div>

          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('lembaga.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()">
                @foreach ([15, 25, 50] as $pp)
                  <option @selected($lembaga->perPage() === $pp)>{{ $pp }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $lembaga->firstItem() ?? 0 }}–{{ $lembaga->lastItem() ?? 0 }} · {{ $lembaga->total() }} lembaga</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $lembaga->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('modals')
  @include('pembangunan._modal-hapus', ['judul' => 'Hapus Lembaga?', 'pesan' => 'beserta seluruh data anggotanya akan dihapus permanen. Data penduduk tidak ikut terhapus.'])
@endpush
