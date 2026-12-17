@extends('layouts.app')

@section('title', 'Calon Pemilih — Smart Desa')

@php
  $tgl = $tanggal->format('d-m-Y');
  $sortLink = fn (string $kolom) => request()->fullUrlWithQuery([
      'sort' => $kolom,
      'dir' => request('sort') === $kolom && request('dir') !== 'desc' ? 'desc' : 'asc',
      'page' => null,
  ]);
  $eksporQ = ['tanggal_pemilihan' => $tanggal->toDateString()] + request()->only(['q', 'jenis_kelamin', 'dusun', 'status_kawin', 'sort', 'dir']);
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Calon <span>Pemilih</span></h1>
            <p>Daftar penduduk yang memenuhi syarat memilih (umur ≥ 17 tahun pada tanggal pemilihan, atau sudah kawin).</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('calon-pemilih.ekspor', ['format' => 'pdf', 'stream' => 1] + $eksporQ) }}" target="_blank" rel="noopener"><i class="bi bi-list-check"></i> Daftar Pemilihan</a>
            <div class="dropdown">
              <button class="btn btn-ghost d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown"><i class="bi bi-download"></i> Cetak/Unduh <i class="bi bi-chevron-down small"></i></button>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('calon-pemilih.ekspor', ['format' => 'excel'] + $eksporQ) }}"><i class="bi bi-file-earmark-excel text-success"></i> Excel (.xlsx)</a></li>
                <li><a class="dropdown-item" href="{{ route('calon-pemilih.ekspor', ['format' => 'pdf'] + $eksporQ) }}"><i class="bi bi-file-earmark-pdf text-danger"></i> PDF</a></li>
                <li><a class="dropdown-item" href="#" data-print><i class="bi bi-printer"></i> Cetak</a></li>
              </ul>
            </div>
          </div>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-6 col-lg-3">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-green"><i class="bi bi-person-check-fill"></i></span>
              <div><div class="stat-chip__value">{{ $stats['total'] }}</div><div class="stat-chip__label">Total Calon Pemilih</div></div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-cyan"><i class="bi bi-gender-male"></i></span>
              <div><div class="stat-chip__value">{{ $stats['l'] }}</div><div class="stat-chip__label">Laki-laki</div></div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-rose"><i class="bi bi-gender-female"></i></span>
              <div><div class="stat-chip__value">{{ $stats['p'] }}</div><div class="stat-chip__label">Perempuan</div></div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-amber"><i class="bi bi-heart-fill"></i></span>
              <div><div class="stat-chip__value">{{ $stats['kawin'] }}</div><div class="stat-chip__label">Sudah/Pernah Kawin</div></div>
            </div>
          </div>
        </div>

        <form class="card filter-panel mb-3" method="get" action="{{ route('calon-pemilih.index') }}">
          <div class="card-header"><h2 class="card-title"><i class="bi bi-funnel-fill text-success me-1"></i> Tanggal Pemilihan &amp; Filter</h2></div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-6 col-md-4 col-lg-3">
                <label class="form-label" for="fTanggal">Tanggal Pemilihan</label>
                <x-datepicker id="fTanggal" name="tanggal_pemilihan" :value="$tanggal->toDateString()" />
              </div>
              <div class="col-6 col-md-4 col-lg-3">
                <label class="form-label" for="fSex">Jenis Kelamin</label>
                <select class="form-select" id="fSex" name="jenis_kelamin"><option value="">Semua</option><option value="L" @selected(request('jenis_kelamin') === 'L')>Laki-laki</option><option value="P" @selected(request('jenis_kelamin') === 'P')>Perempuan</option></select>
              </div>
              <div class="col-6 col-md-4 col-lg-3">
                <label class="form-label" for="fDusun">Dusun</label>
                <select class="form-select" id="fDusun" name="dusun"><option value="">Semua</option>@foreach ($dusunList as $d)<option @selected(request('dusun') === $d)>{{ $d }}</option>@endforeach</select>
              </div>
              <div class="col-6 col-md-4 col-lg-3">
                <label class="form-label" for="fKawin">Status Kawin</label>
                <select class="form-select" id="fKawin" name="status_kawin"><option value="">Semua</option>@foreach ($kawinList as $k)<option @selected(request('status_kawin') === $k)>{{ $k }}</option>@endforeach</select>
              </div>
            </div>
            @if (request('q'))<input type="hidden" name="q" value="{{ request('q') }}" />@endif
            <div class="d-flex flex-wrap gap-2 mt-3">
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit"><i class="bi bi-search"></i> Terapkan</button>
              <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('calon-pemilih.index') }}"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
            </div>
          </div>
        </form>

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <h2 class="card-title text-uppercase w-100 text-center mb-2">Daftar Calon Pemilih untuk Tanggal Pemilihan {{ $tgl }}</h2>
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('calon-pemilih.index') }}" role="search">
                <i class="bi bi-search" aria-hidden="true"></i>
                @foreach (['tanggal_pemilihan' => $tanggal->toDateString()] + request()->only(['jenis_kelamin', 'dusun', 'status_kawin']) as $k => $nilai)<input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />@endforeach
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nama, NIK, atau No. KK…" aria-label="Cari di tabel" />
              </form>
              <div class="d-flex align-items-center gap-2">
                <span class="text-muted-2 small d-none d-md-inline">{{ $calon->total() }} data</span>
                <a class="btn btn-ghost btn-sm d-inline-flex align-items-center gap-1" href="{{ route('calon-pemilih.index') }}"><i class="bi bi-arrow-clockwise"></i> <span class="d-none d-sm-inline">Muat ulang</span></a>
              </div>
            </div>
          </div>

          <div class="table-wrap">
            <table class="table align-middle mb-0" id="dataTable">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('nik') }}">NIK <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Tag ID Card</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('nama') }}">Nama <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">L/P</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('no_kk') }}">No. KK <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Alamat</th>
                  <th scope="col">Dusun</th>
                  <th scope="col">RW</th>
                  <th scope="col">RT</th>
                  <th scope="col">Pendidikan dalam KK</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('umur') }}">Umur pada {{ $tgl }} <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Pekerjaan</th>
                  <th scope="col">Kawin</th>
                </tr>
              </thead>
              <tbody id="tableBody">
                @foreach ($calon as $p)
                  <tr>
                    <td class="text-muted-2">{{ $calon->firstItem() + $loop->index }}</td>
                    <td class="mono"><a class="text-decoration-none" href="{{ route('penduduk.index', ['q' => $p->nik]) }}">{{ $p->nik }}</a></td>
                    <td class="mono">{{ $p->tag_id_card ?? '-' }}</td>
                    <td><span class="fw-semibold">{{ $p->nama }}</span></td>
                    <td><span class="gender-pill {{ strtolower((string) $p->jenis_kelamin) }}">{{ $p->jenis_kelamin ?? '-' }}</span></td>
                    <td class="mono">@if ($p->no_kk)<a class="text-decoration-none" href="{{ route('kartu-keluarga.index', ['q' => $p->no_kk]) }}">{{ $p->no_kk }}</a>@else - @endif</td>
                    <td class="text-nowrap">{{ $p->alamat ?? '-' }}</td>
                    <td class="text-nowrap">{{ $p->dusun ?? '-' }}</td>
                    <td class="mono">{{ $p->rw ?? '-' }}</td>
                    <td class="mono">{{ $p->rt ?? '-' }}</td>
                    <td>{{ $p->pendidikan_kk ?? '-' }}</td>
                    <td class="text-center">{{ $p->umurPada($tanggal) ?? '-' }}</td>
                    <td>{{ $p->pekerjaan ?? '-' }}</td>
                    <td>{{ $p->status_kawin ?? '-' }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <div class="empty-state @if ($calon->total()) d-none @endif" id="emptyState"><i class="bi bi-inbox"></i><p>Tidak ada calon pemilih yang cocok dengan filter.</p></div>

          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('calon-pemilih.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()">
                @foreach ([10, 15, 25, 50] as $pp)
                  <option @selected((int) request('per_page', 25) === $pp)>{{ $pp }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $calon->firstItem() ?? 0 }}–{{ $calon->lastItem() ?? 0 }} · {{ $calon->total() }} data</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $calon->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection
