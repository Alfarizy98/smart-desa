@extends('layouts.app')

@section('title', 'Master Jabatan — Smart Desa')

@php
  $sortLink = fn (string $kolom) => request()->fullUrlWithQuery([
      'sort' => $kolom,
      'dir' => request('sort') === $kolom && request('dir') !== 'desc' ? 'desc' : 'asc',
  ]);
  // Link angka pegawai → daftar Pemerintah Desa terfilter (aktif setelah modul itu dibangun)
  $adaPemdes = \Illuminate\Support\Facades\Route::has('pemerintah-desa.index');
  $eksporQ = request()->only(['q', 'status', 'sort', 'dir']);
@endphp

@section('content')
        <div class="page-head">
          <div><h1>Master <span>Jabatan</span></h1><p>Daftar jabatan/aparatur &amp; konfigurasi bagan organisasi desa.</p></div>
          <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-ghost d-inline-flex align-items-center gap-2" type="button" data-print><i class="bi bi-printer"></i> Cetak</button>
            <div class="dropdown"><button class="btn btn-ghost d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown"><i class="bi bi-download"></i> Unduh <i class="bi bi-chevron-down small"></i></button><ul class="dropdown-menu dropdown-menu-end"><li><a class="dropdown-item" href="{{ route('jabatan.ekspor', ['format' => 'excel'] + $eksporQ) }}"><i class="bi bi-file-earmark-excel text-success"></i> Excel</a></li><li><a class="dropdown-item" href="{{ route('jabatan.ekspor', ['format' => 'pdf'] + $eksporQ) }}"><i class="bi bi-file-earmark-pdf text-danger"></i> PDF</a></li></ul></div>
            <a class="btn btn-primary d-inline-flex align-items-center gap-2" href="{{ route('jabatan.create') }}"><i class="bi bi-plus-lg"></i> Tambah Jabatan</a>
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        <div class="row g-3 mb-4">
          <div class="col-6 col-lg-3"><div class="stat-chip"><span class="stat-chip__icon tint-green"><i class="bi bi-diagram-3-fill"></i></span><div><div class="stat-chip__value">{{ $stats['total'] }}</div><div class="stat-chip__label">Total Jabatan</div></div></div></div>
          <div class="col-6 col-lg-3"><div class="stat-chip"><span class="stat-chip__icon tint-blue"><i class="bi bi-check-circle-fill"></i></span><div><div class="stat-chip__value">{{ $stats['aktif'] }}</div><div class="stat-chip__label">Aktif</div></div></div></div>
          <div class="col-6 col-lg-3"><div class="stat-chip"><span class="stat-chip__icon tint-amber"><i class="bi bi-person-check-fill"></i></span><div><div class="stat-chip__value">{{ $stats['terisi'] }}</div><div class="stat-chip__label">Terisi</div></div></div></div>
          <div class="col-6 col-lg-3"><div class="stat-chip"><span class="stat-chip__icon tint-rose"><i class="bi bi-person-dash-fill"></i></span><div><div class="stat-chip__value">{{ $stats['lowong'] }}</div><div class="stat-chip__label">Lowong</div></div></div></div>
        </div>

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('jabatan.index') }}" role="search"><i class="bi bi-search" aria-hidden="true"></i><input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nama atau kode jabatan…" aria-label="Cari jabatan" /></form>
              <div class="d-flex align-items-center gap-2"><span class="text-muted-2 small d-none d-md-inline">{{ $jabatan->total() }} data</span><a class="btn btn-ghost btn-sm d-inline-flex align-items-center gap-1" href="{{ route('jabatan.index') }}"><i class="bi bi-arrow-clockwise"></i> <span class="d-none d-sm-inline">Muat ulang</span></a></div>
            </div>
          </div>
          <div class="table-wrap">
            <table class="table align-middle mb-0" id="jabatanTable">
              <thead><tr>
                <th scope="col">No</th><th scope="col">Aksi</th>
                <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('nama') }}">Nama Jabatan <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('kode') }}">Kode <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                <th scope="col">Atasan</th>
                <th scope="col" class="num-cell"><a class="text-reset text-decoration-none" href="{{ $sortLink('bagan_tingkat') }}">Tingkat <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                <th scope="col">Warna</th><th scope="col" class="num-cell">Pegawai</th><th scope="col">Status</th>
              </tr></thead>
              <tbody id="tableBody">
                @forelse ($jabatan as $j)
                  @php
                    $n = $pegawai[$j->id] ?? 0;
                    $atas = $j->id === $idPertama;
                    $bawah = $j->id === $idTerakhir;
                    $detail = [
                        'nama' => $j->nama, 'kode' => $j->kode ?? '-', 'atasan' => $j->atasan?->nama ?? '— (Puncak)',
                        'bagan_tingkat' => $j->bagan_tingkat ?? '-', 'bagan_offset' => $j->bagan_offset ?? '-',
                        'bagan_layout' => $j->bagan_layout, 'bagan_warna' => $j->bagan_warna, 'pegawai' => $n,
                        'status' => $j->status, 'tupoksi' => $j->tupoksi ?? '-', 'edit' => route('jabatan.edit', $j),
                    ];
                  @endphp
                  <tr>
                    <td class="text-muted-2">{{ $jabatan->firstItem() + $loop->index }}</td>
                    <td><div class="row-actions"><form method="post" action="{{ route('jabatan.urutan', $j) }}" class="d-inline">@csrf @method('PUT')<input type="hidden" name="arah" value="turun" /><button type="submit" class="btn btn-ghost @if($bawah) is-disabled @endif" @if($bawah) tabindex="-1" aria-disabled="true" @endif title="Turunkan urutan" aria-label="Turunkan urutan {{ $j->nama }}"><i class="bi bi-arrow-down text-success"></i></button></form><form method="post" action="{{ route('jabatan.urutan', $j) }}" class="d-inline">@csrf @method('PUT')<input type="hidden" name="arah" value="naik" /><button type="submit" class="btn btn-ghost @if($atas) is-disabled @endif" @if($atas) tabindex="-1" aria-disabled="true" @endif title="Naikkan urutan" aria-label="Naikkan urutan {{ $j->nama }}"><i class="bi bi-arrow-up text-success"></i></button></form><button type="button" class="btn btn-ghost" data-bs-toggle="modal" data-bs-target="#detailModal" data-jabatan="{{ json_encode($detail) }}" title="Rincian" aria-label="Rincian {{ $j->nama }}"><i class="bi bi-eye text-purple"></i></button><a href="{{ route('jabatan.edit', $j) }}" class="btn btn-ghost" title="Edit" aria-label="Edit {{ $j->nama }}"><i class="bi bi-pencil text-warning"></i></a><button type="button" class="btn btn-ghost" data-bs-toggle="modal" data-bs-target="#deleteModal" data-action="{{ route('jabatan.destroy', $j) }}" data-nama="{{ $j->nama }}" title="Hapus" aria-label="Hapus {{ $j->nama }}"><i class="bi bi-trash text-danger"></i></button></div></td>
                    <td class="fw-semibold">{{ $j->nama }}</td>
                    <td class="mono">{{ $j->kode ?? '-' }}</td>
                    <td>@if ($j->atasan){{ $j->atasan->nama }}@else<span class="text-soft">— (Puncak)</span>@endif</td>
                    <td class="num-cell">{{ $j->bagan_tingkat ?? '-' }}</td>
                    <td><span class="color-swatch" style="background:{{ $j->bagan_warna }}" title="{{ $j->bagan_warna }}"></span></td>
                    <td class="num-cell">@if ($adaPemdes)<a class="stat-link" href="{{ route('pemerintah-desa.index', ['jabatan' => $j->nama]) }}">{{ $n }}</a>@else{{ $n }}@endif</td>
                    <td><span class="badge-soft {{ $j->isAktif() ? 'is-active' : 'is-inactive' }}">{{ $j->status }}</span></td>
                  </tr>
                @empty
                  <tr><td colspan="9">
                    <div class="empty-state"><i class="bi bi-diagram-3"></i><p>{{ request('q') ? 'Tidak ada jabatan yang cocok dengan pencarian.' : 'Belum ada jabatan. Klik "Tambah Jabatan" untuk menambahkan.' }}</p></div>
                  </td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('jabatan.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()">
                @foreach ([10, 15, 25, 50] as $pp)
                  <option @selected((int) request('per_page', 15) === $pp)>{{ $pp }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $jabatan->firstItem() ?? 0 }}–{{ $jabatan->lastItem() ?? 0 }} · {{ $jabatan->total() }} data</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $jabatan->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('modals')
  <div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content">
      <div class="modal-header"><h5 class="modal-title d-flex align-items-center gap-2" id="detailLabel"><i class="bi bi-diagram-3 text-success"></i> Rincian Jabatan</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
      <div class="modal-body"><div class="row g-2">
        @foreach (['nama' => 'Nama Jabatan', 'kode' => 'Kode', 'atasan' => 'Atasan', 'bagan_tingkat' => 'Bagan — Tingkat', 'bagan_offset' => 'Bagan — Offset', 'bagan_layout' => 'Bagan — Layout', 'bagan_warna' => 'Bagan — Warna', 'pegawai' => 'Jumlah Pegawai', 'status' => 'Status'] as $f => $label)
          <div class="col-sm-6"><div class="info-row py-2 border-0"><div><div class="info-row__label">{{ $label }}</div><div class="info-row__value {{ $f === 'kode' ? 'mono' : '' }}" data-detail="{{ $f }}">-</div></div></div></div>
        @endforeach
        <div class="col-12"><div class="info-row py-2 border-0"><div><div class="info-row__label">Tupoksi</div><div class="info-row__value" data-detail="tupoksi">-</div></div></div></div>
      </div></div>
      <div class="modal-footer"><button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Tutup</button><a class="btn btn-primary" href="#" id="detailEdit"><i class="bi bi-pencil"></i> Ubah Data</a></div>
    </div></div>
  </div>

  <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
      <div class="modal-body text-center p-4">
        <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-exclamation-triangle"></i></div>
        <h5 class="mb-1" id="deleteLabel">Hapus jabatan ini?</h5>
        <p class="text-muted-2 mb-4">Penghapusan ditolak jika masih ada perangkat yang memakai jabatan ini, atau jabatan ini masih menjadi atasan jabatan lain.</p>
        <form method="post" action="#" id="deleteForm" class="d-flex gap-2 justify-content-center">@csrf @method('DELETE')<button type="button" class="btn btn-ghost px-4" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-danger px-4"><i class="bi bi-trash"></i> Hapus</button></form>
      </div>
    </div></div>
  </div>
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/jabatan.js') }}"></script>
@endpush
