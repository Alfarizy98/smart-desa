@extends('layouts.app')

@section('title', 'Pembangunan Desa · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\Pembangunan;
  $sortLink = fn (string $kolom, string $awal = 'desc') => request()->fullUrlWithQuery([
      'sort' => $kolom,
      'dir' => request('sort') === $kolom ? (request('dir') === 'asc' ? 'desc' : 'asc') : $awal,
      'page' => null,
  ]);
  $rp = fn (int $n) => 'Rp '.number_format($n, 0, ',', '.');
@endphp

@push('styles')
  <link href="{{ asset('assets/css/peta.css') }}?v={{ filemtime(public_path('assets/css/peta.css')) }}" rel="stylesheet" />
@endpush

@section('content')
        <div class="page-head">
          <div>
            <h1>Pembangunan <span>Desa</span></h1>
            <p>Kegiatan pembangunan beserta anggaran, lokasi, dan dokumentasi progresnya. Kegiatan terbit tampil di situs publik.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('web.pembangunan') }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-box-arrow-up-right"></i> Lihat di Web</a>
            @can('pembangunan.tambah')
              <a href="{{ route('pembangunan.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-plus-lg"></i> Tambah Kegiatan</a>
            @endcan
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <div class="row g-3 mb-4">
          @foreach ([
            ['total', 'tint-green', 'bi-cone-striped', 'Kegiatan'.(request('tahun') ? ' '.request('tahun') : '')],
            ['berjalan', 'tint-amber', 'bi-hourglass-split', 'Sedang Berjalan'],
            ['selesai', 'tint-blue', 'bi-check-circle-fill', 'Selesai'],
            ['anggaran', 'tint-purple', 'bi-cash-stack', 'Total Anggaran'],
          ] as [$k, $tint, $ikon, $label])
            <div class="col-6 col-lg-3">
              <div class="stat-chip">
                <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                <div>
                  <div class="stat-chip__value">{{ $k === 'anggaran' ? $rp($stats[$k]) : $stats[$k] }}</div>
                  <div class="stat-chip__label">{{ $label }}</div>
                </div>
              </div>
            </div>
          @endforeach
        </div>

        <form class="card filter-panel mb-3" method="get" action="{{ route('pembangunan.index') }}">
          <div class="card-header"><h2 class="card-title"><i class="bi bi-funnel-fill text-success me-1"></i> Filter Kegiatan</h2></div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-6 col-md-4 col-lg-2">
                <label class="form-label" for="fTahun">Tahun Anggaran</label>
                <select class="form-select" id="fTahun" name="tahun">
                  <option value="">Semua</option>
                  @foreach ($daftarTahun as $th)
                    <option value="{{ $th }}" @selected((string) request('tahun') === (string) $th)>{{ $th }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-4 col-lg-3">
                <label class="form-label" for="fSumber">Sumber Dana</label>
                <select class="form-select" id="fSumber" name="sumber_dana">
                  <option value="">Semua Sumber</option>
                  @foreach (Pembangunan::SUMBER_DANA as $s)
                    <option @selected(request('sumber_dana') === $s)>{{ $s }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-4 col-lg-2">
                <label class="form-label" for="fStatus">Status</label>
                <select class="form-select" id="fStatus" name="status">
                  <option value="">Semua</option>
                  @foreach (array_keys(Pembangunan::STATUS) as $st)
                    <option @selected(request('status') === $st)>{{ $st }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-4 col-lg-3">
                <label class="form-label" for="fDusun">Dusun</label>
                <select class="form-select" id="fDusun" name="wilayah_id">
                  <option value="">Semua Dusun</option>
                  @foreach ($dusun as $w)
                    <option value="{{ $w->id }}" @selected((string) request('wilayah_id') === (string) $w->id)>{{ $w->nama }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-4 col-lg-2">
                <label class="form-label" for="fPub">Publikasi</label>
                <select class="form-select" id="fPub" name="status_publikasi">
                  <option value="">Semua</option>
                  @foreach (Pembangunan::STATUS_PUBLIKASI as $pub)
                    <option @selected(request('status_publikasi') === $pub)>{{ $pub }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit"><i class="bi bi-search"></i> Terapkan Filter</button>
              <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('pembangunan.index') }}"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
            </div>
          </div>
        </form>

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('pembangunan.index') }}" role="search">
                @foreach (request()->only(['tahun', 'sumber_dana', 'status', 'wilayah_id', 'status_publikasi', 'per_page']) as $k => $nilai)
                  <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
                @endforeach
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nama kegiatan, pelaksana, atau lokasi…" aria-label="Cari kegiatan pembangunan" />
              </form>
              <span class="text-muted-2 small d-none d-md-inline">{{ $kegiatan->total() }} kegiatan</span>
            </div>
          </div>

          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Aksi</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('judul', 'asc') }}">Kegiatan <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('tahun_anggaran') }}">Tahun <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Sumber Dana</th>
                  <th scope="col" class="text-end"><a class="text-reset text-decoration-none" href="{{ $sortLink('anggaran') }}">Anggaran <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Lokasi</th>
                  <th scope="col" style="min-width:150px"><a class="text-reset text-decoration-none" href="{{ $sortLink('progres') }}">Progres <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                </tr>
              </thead>
              <tbody>
                @foreach ($kegiatan as $k)
                  <tr>
                    <td class="text-muted-2">{{ $kegiatan->firstItem() + $loop->index }}</td>
                    <td class="text-nowrap">
                      <div class="row-actions">
                        <a href="{{ route('pembangunan.show', $k) }}" class="btn btn-ghost" title="Rincian & dokumentasi" aria-label="Lihat rincian {{ $k->judul }}"><i class="bi bi-eye text-primary"></i></a>
                        @can('pembangunan.ubah')
                          <a href="{{ route('pembangunan.edit', $k) }}" class="btn btn-ghost" title="Ubah" aria-label="Ubah {{ $k->judul }}"><i class="bi bi-pencil text-warning"></i></a>
                        @endcan
                        @can('pembangunan.hapus')
                          <button type="button" class="btn btn-ghost" title="Hapus" aria-label="Hapus {{ $k->judul }}" data-bs-toggle="modal" data-bs-target="#hapusModal" data-action="{{ route('pembangunan.destroy', $k) }}" data-judul="{{ $k->judul }}"><i class="bi bi-trash text-danger"></i></button>
                        @endcan
                      </div>
                    </td>
                    <td>
                      <a href="{{ route('pembangunan.show', $k) }}" class="fw-semibold text-reset text-decoration-none d-block">{{ $k->judul }}</a>
                      <small class="text-muted-2">{{ $k->volume ?: $k->sifat_proyek }}@if($k->status_publikasi === 'Draf') · <span class="badge-soft is-pending">Draf</span>@endif @if($k->punya_koordinat)<i class="bi bi-geo-alt-fill text-success ms-1" title="Punya titik peta"></i>@endif</small>
                    </td>
                    <td class="mono">{{ $k->tahun_anggaran }}</td>
                    <td class="text-muted-2 small">{{ $k->sumber_dana }}</td>
                    <td class="text-end text-nowrap mono">{{ $k->anggaran_teks }}</td>
                    <td class="text-muted-2 small">{{ $k->lokasi_teks }}</td>
                    <td>
                      <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                        <span class="badge-soft {{ $k->badge_status }}">{{ $k->status }}</span>
                        <small class="mono fw-semibold">{{ $k->progres }}%</small>
                      </div>
                      <div class="pb-progres pb-progres--kecil" role="progressbar" aria-label="Progres {{ $k->judul }}" aria-valuenow="{{ $k->progres }}" aria-valuemin="0" aria-valuemax="100"><div class="pb-progres__isi" style="width: {{ $k->progres }}%"></div></div>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <div class="empty-state @if($kegiatan->isNotEmpty()) d-none @endif">
            <i class="bi bi-cone-striped"></i>
            <p>Belum ada kegiatan pembangunan yang cocok dengan filter.</p>
          </div>

          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('pembangunan.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()">
                @foreach ([15, 25, 50] as $pp)
                  <option @selected($kegiatan->perPage() === $pp)>{{ $pp }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $kegiatan->firstItem() ?? 0 }}–{{ $kegiatan->lastItem() ?? 0 }} · {{ $kegiatan->total() }} kegiatan</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $kegiatan->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('modals')
  @include('pembangunan._modal-hapus', ['judul' => 'Hapus Kegiatan?', 'pesan' => 'beserta seluruh dokumentasi progresnya akan dihapus permanen.'])
@endpush
