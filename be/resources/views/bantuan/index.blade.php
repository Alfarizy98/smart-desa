@extends('layouts.app')

@section('title', 'Bantuan Sosial · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\BantuanProgram;
  $sortLink = fn (string $kolom, string $awal = 'asc') => request()->fullUrlWithQuery([
      'sort' => $kolom,
      'dir' => request('sort') === $kolom ? (request('dir') === 'asc' ? 'desc' : 'asc') : $awal,
      'page' => null,
  ]);
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Bantuan <span>Sosial</span></h1>
            <p>Program bantuan (PKH, BPNT, BLT Dana Desa, dll.) dan penerimanya, dengan pengecekan penerima yang terdaftar di lebih dari satu program.</p>
          </div>
          @can('bantuan.tambah')
            <a href="{{ route('bantuan.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-plus-lg"></i> Tambah Program</a>
          @endcan
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <div class="row g-3 mb-4">
          @foreach ([
            ['aktif', 'tint-green', 'bi-box2-heart-fill', 'Program Aktif'],
            ['penerima', 'tint-blue', 'bi-people-fill', 'Penerima (program aktif)'],
            ['kk_ganda', 'tint-amber', 'bi-layers-fill', 'KK di >1 Program'],
            ['masalah', 'tint-rose', 'bi-exclamation-triangle-fill', 'Data Perlu Dicek'],
          ] as [$k, $tint, $ikon, $label])
            <div class="col-6 col-lg-3">
              <div class="stat-chip">
                <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                <div><div class="stat-chip__value">{{ number_format($stats[$k], 0, ',', '.') }}</div><div class="stat-chip__label">{{ $label }}</div></div>
              </div>
            </div>
          @endforeach
        </div>

        <form class="card filter-panel mb-3" method="get" action="{{ route('bantuan.index') }}">
          <div class="card-header"><h2 class="card-title"><i class="bi bi-funnel-fill text-success me-1"></i> Filter Program</h2></div>
          <div class="card-body">
            <div class="row g-3">
              @foreach ([['sasaran', 'Sasaran', BantuanProgram::SASARAN], ['asal_dana', 'Asal Dana', BantuanProgram::ASAL_DANA], ['status', 'Status', BantuanProgram::STATUS]] as [$nama, $label, $opsi])
                <div class="col-md-4">
                  <label class="form-label" for="f{{ $nama }}">{{ $label }}</label>
                  <select class="form-select" id="f{{ $nama }}" name="{{ $nama }}" data-search="false">
                    <option value="">Semua</option>
                    @foreach ($opsi as $o)<option @selected(request($nama) === $o)>{{ $o }}</option>@endforeach
                  </select>
                </div>
              @endforeach
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit"><i class="bi bi-search"></i> Terapkan Filter</button>
              <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('bantuan.index') }}"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
            </div>
          </div>
        </form>

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('bantuan.index') }}" role="search">
                @foreach (request()->only(['sasaran', 'asal_dana', 'status', 'per_page']) as $k => $nilai)
                  <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
                @endforeach
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nama program…" aria-label="Cari program" />
              </form>
              <span class="text-muted-2 small d-none d-md-inline">{{ $program->total() }} program</span>
            </div>
          </div>

          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Aksi</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('nama') }}">Program <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Sasaran</th>
                  <th scope="col">Asal Dana / Bentuk</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('tanggal_mulai', 'desc') }}">Periode <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col" class="text-center"><a class="text-reset text-decoration-none" href="{{ $sortLink('penerima_count', 'desc') }}">Penerima <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Status</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($program as $p)
                  <tr>
                    <td class="text-muted-2">{{ $program->firstItem() + $loop->index }}</td>
                    <td class="text-nowrap">
                      <div class="row-actions">
                        <a href="{{ route('bantuan.show', $p) }}" class="btn btn-ghost" title="Penerima" aria-label="Lihat {{ $p->nama }}"><i class="bi bi-eye text-primary"></i></a>
                        @can('bantuan.ubah')
                          <a href="{{ route('bantuan.edit', $p) }}" class="btn btn-ghost" title="Ubah" aria-label="Ubah {{ $p->nama }}"><i class="bi bi-pencil text-warning"></i></a>
                        @endcan
                        @can('bantuan.hapus')
                          <button type="button" class="btn btn-ghost" title="Hapus" aria-label="Hapus {{ $p->nama }}" data-bs-toggle="modal" data-bs-target="#hapusModal" data-action="{{ route('bantuan.destroy', $p) }}" data-judul="{{ $p->nama }}"><i class="bi bi-trash text-danger"></i></button>
                        @endcan
                      </div>
                    </td>
                    <td>
                      <a href="{{ route('bantuan.show', $p) }}" class="fw-semibold text-reset text-decoration-none d-block">{{ $p->nama }}</a>
                      @if ($p->nilai)<small class="text-muted-2">Rp {{ number_format($p->nilai, 0, ',', '.') }} / penerima</small>@endif
                    </td>
                    <td><span class="badge-soft {{ $p->isKeluarga() ? 'is-purple' : 'is-info' }}"><i class="bi {{ $p->isKeluarga() ? 'bi-house-heart' : 'bi-person' }}"></i> {{ $p->sasaran }}</span></td>
                    <td><span class="d-block">{{ $p->asal_dana }}</span><small class="text-muted-2">{{ $p->bentuk }}</small></td>
                    <td class="text-nowrap small">{{ $p->periode }}</td>
                    <td class="text-center mono">{{ number_format($p->penerima_count, 0, ',', '.') }}</td>
                    <td><span class="badge-soft {{ $p->status === 'Aktif' ? 'is-active' : 'is-inactive' }}">{{ $p->status }}</span></td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <div class="empty-state @if($program->isNotEmpty()) d-none @endif">
            <i class="bi bi-box2-heart"></i>
            <p>Belum ada program bantuan{{ request()->hasAny(['q', 'sasaran', 'asal_dana', 'status']) ? ' yang cocok dengan filter' : '' }}.</p>
          </div>

          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('bantuan.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()">
                @foreach ([15, 25, 50] as $pp)
                  <option @selected($program->perPage() === $pp)>{{ $pp }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $program->firstItem() ?? 0 }}–{{ $program->lastItem() ?? 0 }} · {{ $program->total() }} program</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $program->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('modals')
  @include('pembangunan._modal-hapus', ['judul' => 'Hapus Program?', 'pesan' => 'beserta seluruh daftar penerimanya akan dihapus permanen. Data penduduk tidak ikut terhapus.'])
@endpush
