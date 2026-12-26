@extends('layouts.app')

@section('title', 'Peta Desa · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\PetaKategori;
  use App\Models\PetaObjek;
  $sortLink = fn (string $kolom, string $awal = 'asc') => request()->fullUrlWithQuery([
      'sort' => $kolom,
      'dir' => request('sort') === $kolom ? (request('dir') === 'asc' ? 'desc' : 'asc') : $awal,
      'page' => null,
  ]);
@endphp

@push('styles')
  <link href="{{ asset('assets/css/peta.css') }}?v={{ filemtime(public_path('assets/css/peta.css')) }}" rel="stylesheet" />
@endpush

@section('content')
        <div class="page-head">
          <div>
            <h1>Peta <span>Desa</span></h1>
            <p>Lokasi fasilitas (titik), area seperti batas dusun atau lahan, dan jalur seperti jalan atau irigasi. Objek aktif tampil di peta situs publik.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('web.peta') }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-box-arrow-up-right"></i> Lihat di Web</a>
            <a href="{{ route('peta-kategori.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-tags"></i> Kategori</a>
            @can('peta.tambah')
              <div class="dropdown">
                <button class="btn btn-primary dropdown-toggle d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-plus-lg"></i> Tambah Objek</button>
                <ul class="dropdown-menu dropdown-menu-end">
                  @foreach (PetaKategori::JENIS as $j => [$label, $ikon])
                    @php $kat = $kategori->firstWhere('jenis', $j); @endphp
                    @if ($kat)
                      <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('peta.create', ['kategori' => $kat->id]) }}"><i class="bi {{ $ikon }}"></i> {{ $label }}</a></li>
                    @endif
                  @endforeach
                </ul>
              </div>
            @endcan
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <div class="row g-3 mb-4">
          @foreach ([
            ['titik', 'tint-green', 'bi-geo-alt-fill', 'Titik Lokasi'],
            ['area', 'tint-amber', 'bi-bounding-box', 'Area'],
            ['garis', 'tint-blue', 'bi-bezier2', 'Garis / Jalur'],
            ['nonaktif', 'tint-rose', 'bi-eye-slash-fill', 'Disembunyikan'],
          ] as [$k, $tint, $ikon, $label])
            <div class="col-6 col-lg-3">
              <div class="stat-chip">
                <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                <div><div class="stat-chip__value">{{ $stats[$k] }}</div><div class="stat-chip__label">{{ $label }}</div></div>
              </div>
            </div>
          @endforeach
        </div>

        <div class="card mb-3">
          <div class="card-header"><h2 class="card-title mb-0"><i class="bi bi-map text-success me-1"></i> Ringkasan Peta <small class="text-muted-2 fw-normal">(termasuk objek disembunyikan &amp; pembangunan draf)</small></h2></div>
          <div class="card-body">
            <div class="pd-wadah" data-pd-wadah>
              <div class="pd-peta" data-peta-desa data-sumber="#petaDesaData" data-judul="Desa" role="region" aria-label="Peta ringkasan objek desa"></div>
              @include('peta._legenda', ['lapisan' => $peta['lapisan']])
            </div>
          </div>
        </div>
        <script type="application/json" id="petaDesaData">@json($peta)</script>

        <form class="card filter-panel mb-3" method="get" action="{{ route('peta.index') }}">
          <div class="card-header"><h2 class="card-title"><i class="bi bi-funnel-fill text-success me-1"></i> Filter Objek</h2></div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-6 col-md-3">
                <label class="form-label" for="fJenis">Jenis</label>
                <select class="form-select" id="fJenis" name="jenis">
                  <option value="">Semua Jenis</option>
                  @foreach (PetaKategori::JENIS as $j => [$label])
                    <option value="{{ $j }}" @selected(request('jenis') === $j)>{{ $label }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-3">
                <label class="form-label" for="fKategori">Kategori</label>
                <select class="form-select" id="fKategori" name="kategori">
                  <option value="">Semua Kategori</option>
                  @foreach ($kategori as $k)
                    <option value="{{ $k->id }}" @selected((string) request('kategori') === (string) $k->id)>{{ $k->nama }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-3">
                <label class="form-label" for="fDusun">Dusun</label>
                <select class="form-select" id="fDusun" name="wilayah_id">
                  <option value="">Semua Dusun</option>
                  @foreach ($dusun as $w)
                    <option value="{{ $w->id }}" @selected((string) request('wilayah_id') === (string) $w->id)>{{ $w->nama }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-3">
                <label class="form-label" for="fStatus">Status</label>
                <select class="form-select" id="fStatus" name="status">
                  <option value="">Semua</option>
                  @foreach (PetaObjek::STATUS as $st)
                    <option @selected(request('status') === $st)>{{ $st }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit"><i class="bi bi-search"></i> Terapkan Filter</button>
              <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('peta.index') }}"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
            </div>
          </div>
        </form>

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('peta.index') }}" role="search">
                @foreach (request()->only(['jenis', 'kategori', 'wilayah_id', 'status', 'per_page']) as $k => $nilai)
                  <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
                @endforeach
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nama atau alamat objek…" aria-label="Cari objek peta" />
              </form>
              <span class="text-muted-2 small d-none d-md-inline">{{ $objek->total() }} objek</span>
            </div>
          </div>

          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Aksi</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('nama') }}">Nama Objek <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Kategori</th>
                  <th scope="col">Dusun</th>
                  <th scope="col">Ukuran</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('status') }}">Status <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                </tr>
              </thead>
              <tbody>
                @foreach ($objek as $o)
                  <tr>
                    <td class="text-muted-2">{{ $objek->firstItem() + $loop->index }}</td>
                    <td class="text-nowrap">
                      <div class="row-actions">
                        <a href="https://www.openstreetmap.org/?mlat={{ $o->latitude }}&mlon={{ $o->longitude }}#map=18/{{ $o->latitude }}/{{ $o->longitude }}" target="_blank" rel="noopener" class="btn btn-ghost" title="Buka di OpenStreetMap" aria-label="Buka {{ $o->nama }} di OpenStreetMap"><i class="bi bi-map text-primary"></i></a>
                        @can('peta.ubah')
                          <a href="{{ route('peta.edit', $o) }}" class="btn btn-ghost" title="Ubah" aria-label="Ubah {{ $o->nama }}"><i class="bi bi-pencil text-warning"></i></a>
                        @endcan
                        @can('peta.hapus')
                          <button type="button" class="btn btn-ghost" title="Hapus" aria-label="Hapus {{ $o->nama }}" data-bs-toggle="modal" data-bs-target="#hapusModal" data-action="{{ route('peta.destroy', $o) }}" data-judul="{{ $o->nama }}"><i class="bi bi-trash text-danger"></i></button>
                        @endcan
                      </div>
                    </td>
                    <td>
                      <span class="fw-semibold d-block">{{ $o->nama }}</span>
                      @if ($o->alamat)<small class="text-muted-2">{{ $o->alamat }}</small>@endif
                    </td>
                    <td class="text-nowrap">
                      <span class="pd-legenda__simbol {{ $o->kategori->jenis === 'titik' ? '' : 'pd-legenda__simbol--'.$o->kategori->jenis }} d-inline-grid align-middle me-1" style="--pd-warna: {{ $o->kategori->warna }}; width:22px; height:22px; font-size:.7rem">@if ($o->kategori->jenis === 'titik')<i class="bi bi-{{ $o->kategori->ikon }}" aria-hidden="true"></i>@endif</span>
                      {{ $o->kategori->nama }}
                    </td>
                    <td class="text-muted-2 small">{{ $o->wilayah?->nama ?: '-' }}</td>
                    <td class="text-muted-2 small mono">{{ $o->ukuran_teks ?: '-' }}</td>
                    <td><span class="badge-soft {{ $o->status === 'Aktif' ? 'is-active' : 'is-inactive' }}">{{ $o->status === 'Aktif' ? 'Tampil' : 'Disembunyikan' }}</span></td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <div class="empty-state @if($objek->isNotEmpty()) d-none @endif">
            <i class="bi bi-map"></i>
            <p>Belum ada objek peta yang cocok dengan filter.</p>
          </div>

          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('peta.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()">
                @foreach ([15, 25, 50] as $pp)
                  <option @selected($objek->perPage() === $pp)>{{ $pp }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $objek->firstItem() ?? 0 }}–{{ $objek->lastItem() ?? 0 }} · {{ $objek->total() }} objek</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $objek->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('modals')
  @include('pembangunan._modal-hapus', ['judul' => 'Hapus Objek Peta?', 'pesan' => 'akan dihapus dari peta desa.'])
@endpush

@push('scripts')
  <script type="module" src="{{ asset('assets/js/peta-desa.js') }}?v={{ filemtime(public_path('assets/js/peta-desa.js')) }}"></script>
@endpush
