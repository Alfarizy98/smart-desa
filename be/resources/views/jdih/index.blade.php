@extends('layouts.app')

@section('title', 'JDIH — Produk Hukum Desa · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\JdihDokumen;
  $sortLink = fn (string $kolom, string $awal = 'desc') => request()->fullUrlWithQuery([
      'sort' => $kolom,
      'dir' => request('sort') === $kolom ? (request('dir') === 'asc' ? 'desc' : 'asc') : $awal,
      'page' => null,
  ]);
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>JDIH <span>Produk Hukum</span></h1>
            <p>Jaringan Dokumentasi dan Informasi Hukum Desa — standar metadata Permenkumham No. 8 Tahun 2019.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            @can('jdih.tambah')
              <a href="{{ route('jdih.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2">
                <i class="bi bi-plus-lg"></i> Tambah Dokumen JDIH
              </a>
            @endcan
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        <div class="row g-3 mb-4">
          @foreach ([
            ['total', 'tint-green', 'bi-bank2', 'Total Produk Hukum'],
            ['berlaku', 'tint-blue', 'bi-check-circle-fill', 'Status Berlaku'],
            ['terbit', 'tint-purple', 'bi-globe2', 'Terbit'],
            ['berkas', 'tint-amber', 'bi-file-earmark-pdf-fill', 'Memiliki PDF'],
          ] as [$k, $tint, $ikon, $label])
            <div class="col-6 col-lg-3">
              <div class="stat-chip">
                <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                <div>
                  <div class="stat-chip__value">{{ $stats[$k] }}</div>
                  <div class="stat-chip__label">{{ $label }}</div>
                </div>
              </div>
            </div>
          @endforeach
        </div>

        <form class="card filter-panel mb-3" method="get" action="{{ route('jdih.index') }}">
          <div class="card-header">
            <h2 class="card-title"><i class="bi bi-funnel-fill text-success me-1"></i> Filter Produk Hukum</h2>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="fJenis">Jenis Peraturan</label>
                <select class="form-select" id="fJenis" name="jenis">
                  <option value="">Semua Jenis</option>
                  @foreach (JdihDokumen::JENIS as $j)
                    <option @selected(request('jenis') === $j)>{{ $j }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-4 col-lg-2">
                <label class="form-label" for="fTahun">Tahun</label>
                <select class="form-select" id="fTahun" name="tahun">
                  <option value="">Semua</option>
                  @foreach ($daftarTahun as $th)
                    <option value="{{ $th }}" @selected((string) request('tahun') === (string) $th)>{{ $th }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-4 col-lg-3">
                <label class="form-label" for="fBidang">Bidang Hukum</label>
                <select class="form-select" id="fBidang" name="bidang_hukum">
                  <option value="">Semua Bidang</option>
                  @foreach (JdihDokumen::BIDANG_HUKUM as $b)
                    <option @selected(request('bidang_hukum') === $b)>{{ $b }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-4 col-lg-2">
                <label class="form-label" for="fStatus">Status Hukum</label>
                <select class="form-select" id="fStatus" name="status_hukum">
                  <option value="">Semua</option>
                  @foreach (array_keys(JdihDokumen::STATUS_HUKUM) as $st)
                    <option @selected(request('status_hukum') === $st)>{{ $st }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-4 col-lg-2">
                <label class="form-label" for="fPub">Publikasi</label>
                <select class="form-select" id="fPub" name="status_publikasi">
                  <option value="">Semua</option>
                  @foreach (JdihDokumen::STATUS_PUBLIKASI as $pub)
                    <option @selected(request('status_publikasi') === $pub)>{{ $pub }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit"><i class="bi bi-search"></i> Terapkan Filter</button>
              <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('jdih.index') }}"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
            </div>
          </div>
        </form>

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('jdih.index') }}" role="search">
                @foreach (request()->only(['jenis', 'tahun', 'bidang_hukum', 'status_hukum', 'status_publikasi', 'per_page']) as $k => $nilai)
                  <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
                @endforeach
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari judul, nomor, subjek, atau abstrak…" aria-label="Cari dokumen JDIH" />
              </form>
              <div class="d-flex align-items-center gap-2">
                <span class="text-muted-2 small d-none d-md-inline">{{ $dokumen->total() }} dokumen</span>
                <a class="btn btn-ghost btn-sm d-inline-flex align-items-center gap-1" href="{{ route('jdih.index') }}"><i class="bi bi-arrow-clockwise"></i> <span class="d-none d-sm-inline">Muat ulang</span></a>
              </div>
            </div>
          </div>

          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Aksi</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('judul', 'asc') }}">Judul &amp; Jenis <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('nomor', 'asc') }}">Nomor <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('tahun') }}">Tahun <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Bidang Hukum</th>
                  <th scope="col">Status Hukum</th>
                  <th scope="col">Berkas</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($dokumen as $d)
                  <tr>
                    <td class="text-muted-2">{{ $dokumen->firstItem() + $loop->index }}</td>
                    <td class="text-nowrap">
                      <div class="row-actions">
                        <a href="{{ route('jdih.show', $d) }}" class="btn btn-ghost" title="Rincian" aria-label="Lihat rincian {{ $d->judul }}"><i class="bi bi-eye text-primary"></i></a>
                        @can('jdih.ubah')
                          <a href="{{ route('jdih.edit', $d) }}" class="btn btn-ghost" title="Ubah" aria-label="Ubah {{ $d->judul }}"><i class="bi bi-pencil text-warning"></i></a>
                        @endcan
                        @can('jdih.hapus')
                          <button type="button" class="btn btn-ghost" title="Hapus" aria-label="Hapus {{ $d->judul }}" data-bs-toggle="modal" data-bs-target="#deleteJdihModal" data-action="{{ route('jdih.destroy', $d) }}" data-judul="{{ $d->judul }}"><i class="bi bi-trash text-danger"></i></button>
                        @endcan
                      </div>
                    </td>
                    <td>
                      <a href="{{ route('jdih.show', $d) }}" class="fw-semibold text-reset text-decoration-none d-block">{{ $d->judul }}</a>
                      <small class="text-muted-2">{{ $d->jenis }} @if($d->status_publikasi === 'Draf') · <span class="badge-soft is-pending">Draf</span>@endif</small>
                    </td>
                    <td class="text-nowrap mono">{{ $d->nomor }}</td>
                    <td class="text-nowrap mono">{{ $d->tahun }}</td>
                    <td class="text-muted-2">{{ $d->bidang_hukum ?: '-' }}</td>
                    <td class="text-nowrap"><span class="badge-soft {{ $d->badge_status_hukum }}">{{ $d->status_hukum }}</span></td>
                    <td class="text-nowrap">
                      @if ($d->file_pdf)
                        <a href="{{ route('jdih.unduh', $d) }}" class="btn btn-soft btn-sm d-inline-flex align-items-center gap-1" title="Unduh PDF">
                          <i class="bi bi-file-earmark-pdf text-danger"></i> PDF
                        </a>
                      @else
                        <span class="text-soft small">Belum ada</span>
                      @endif
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <div class="empty-state @if($dokumen->isNotEmpty()) d-none @endif">
            <i class="bi bi-bank2"></i>
            <p>Belum ada dokumen JDIH yang cocok dengan filter.</p>
          </div>

          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('jdih.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()">
                @foreach ([15, 25, 50] as $pp)
                  <option @selected($dokumen->perPage() === $pp)>{{ $pp }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $dokumen->firstItem() ?? 0 }}–{{ $dokumen->lastItem() ?? 0 }} · {{ $dokumen->total() }} dokumen</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $dokumen->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('modals')
  <div class="modal fade" id="deleteJdihModal" tabindex="-1" aria-labelledby="deleteJdihLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-exclamation-triangle"></i></div>
          <h5 class="mb-1" id="deleteJdihLabel">Hapus Dokumen JDIH?</h5>
          <p class="text-muted-2 mb-4">Dokumen <strong id="deleteJdihJudul">-</strong> beserta lampiran PDF-nya akan dihapus permanen.</p>
          <form method="post" action="#" id="deleteJdihForm" class="d-flex gap-2 justify-content-center">
            @csrf @method('DELETE')
            <button type="button" class="btn btn-ghost px-4" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-danger px-4"><i class="bi bi-trash"></i> Hapus</button>
          </form>
        </div>
      </div>
    </div>
  </div>
@endpush

@push('scripts')
  <script>
    document.addEventListener("DOMContentLoaded", function () {
      var del = document.getElementById("deleteJdihModal");
      if (!del) return;
      del.addEventListener("show.bs.modal", function (ev) {
        var t = ev.relatedTarget;
        if (!t) return;
        document.getElementById("deleteJdihForm").action = t.dataset.action;
        document.getElementById("deleteJdihJudul").textContent = t.dataset.judul || "-";
      });
    });
  </script>
@endpush
