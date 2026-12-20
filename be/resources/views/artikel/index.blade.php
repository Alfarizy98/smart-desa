@extends('layouts.app')

@section('title', 'Artikel Web Desa — Smart Desa')

@php
  $sortLink = fn (string $kolom, string $awal = 'desc') => request()->fullUrlWithQuery([
      'sort' => $kolom,
      'dir' => request('sort') === $kolom ? (request('dir') === 'desc' ? 'asc' : 'desc') : $awal,
      'page' => null,
  ]);
  $bolehUbah = auth()->user()?->can('artikel.ubah');
  $bolehHapus = auth()->user()?->can('artikel.hapus');
  $namaDesa = \App\Models\IdentitasDesa::ambil()->nama_desa;
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Artikel <span>Web Desa</span></h1>
            <p>Kelola berita, pengumuman, dan artikel yang tampil di web publik{{ $namaDesa ? ' Desa '.$namaDesa : '' }}.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('web.berita') }}" target="_blank" rel="noopener">
              <i class="bi bi-box-arrow-up-right"></i> Lihat Web
            </a>
            @can('artikel.tambah')
              <a class="btn btn-primary d-inline-flex align-items-center gap-2" href="{{ route('artikel.create') }}">
                <i class="bi bi-plus-lg"></i> Tulis Artikel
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
              ['total', 'tint-green', 'bi-newspaper', 'Total Artikel', null],
              ['terbit', 'tint-blue', 'bi-globe2', 'Terbit', 'Terbit'],
              ['draf', 'tint-amber', 'bi-pencil-square', 'Draf', 'Draf'],
              ['dilihat', 'tint-purple', 'bi-eye', 'Total Dilihat', null],
          ] as [$k, $tint, $ikon, $label, $status])
            <div class="col-6 col-lg-3">
              @if ($status)<a class="stat-chip text-reset text-decoration-none" href="{{ route('artikel.index', ['status' => $status]) }}" title="Tampilkan artikel {{ $status }}">@else<div class="stat-chip">@endif
                <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                <div>
                  <div class="stat-chip__value">{{ number_format($stats[$k], 0, ',', '.') }}</div>
                  <div class="stat-chip__label">{{ $label }}</div>
                </div>
              @if ($status)</a>@else</div>@endif
            </div>
          @endforeach
        </div>

        <form class="card filter-panel mb-3" method="get" action="{{ route('artikel.index') }}">
          <div class="card-header">
            <h2 class="card-title"><i class="bi bi-funnel-fill text-success me-1"></i> Filter Data</h2>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="fKategori">Kategori</label>
                <select class="form-select" id="fKategori" name="kategori">
                  <option value="">Semua Kategori</option>
                  @foreach ($kategori as $k)
                    <option @selected(request('kategori') === $k->nama)>{{ $k->nama }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-4 col-lg-3">
                <label class="form-label" for="fStatus">Status</label>
                <select class="form-select" id="fStatus" name="status">
                  <option value="">Semua</option>
                  @foreach (\App\Models\Artikel::STATUS as $s)
                    <option @selected(request('status') === $s)>{{ $s }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-4 col-lg-3">
                <label class="form-label" for="fPenulis">Penulis</label>
                <select class="form-select" id="fPenulis" name="penulis">
                  <option value="">Semua</option>
                  @foreach ($penulis as $p)
                    <option @selected(request('penulis') === $p)>{{ $p }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            @if (request('q'))<input type="hidden" name="q" value="{{ request('q') }}" />@endif
            <div class="d-flex flex-wrap gap-2 mt-3">
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit"><i class="bi bi-search"></i> Terapkan Filter</button>
              <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('artikel.index') }}"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
            </div>
          </div>
        </form>

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('artikel.index') }}" role="search">
                @foreach (request()->only(['kategori', 'status', 'penulis', 'sort', 'dir', 'per_page']) as $k => $v)
                  <input type="hidden" name="{{ $k }}" value="{{ $v }}" />
                @endforeach
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari judul artikel…" aria-label="Cari di tabel" />
              </form>
              <div class="d-flex align-items-center gap-2">
                <span class="text-muted-2 small d-none d-md-inline">{{ $artikel->total() }} artikel</span>
                <a class="btn btn-ghost btn-sm d-inline-flex align-items-center gap-1" href="{{ request()->fullUrl() }}">
                  <i class="bi bi-arrow-clockwise"></i> <span class="d-none d-sm-inline">Muat ulang</span>
                </a>
              </div>
            </div>
          </div>

          @if ($bolehUbah || $bolehHapus)
            <div class="bulk-bar" id="bulkBar">
              <span class="bulk-bar__count"><span id="bulkCount">0</span> artikel dipilih</span>
              <div class="d-flex flex-wrap gap-2">
                @if ($bolehUbah)
                  <button class="btn btn-soft btn-sm d-inline-flex align-items-center gap-1" type="button" data-bulk="terbit">
                    <i class="bi bi-globe2"></i> Terbitkan Terpilih
                  </button>
                @endif
                @if ($bolehHapus)
                  <button class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1" type="button" data-bulk="hapus">
                    <i class="bi bi-trash"></i> Hapus Terpilih
                  </button>
                @endif
              </div>
            </div>
          @endif

          <div class="table-wrap">
            <table class="table align-middle mb-0" id="artikelTable">
              <thead>
                <tr>
                  @if ($bolehUbah || $bolehHapus)
                    <th class="col-check"><input class="form-check-input" type="checkbox" id="checkAll" aria-label="Pilih semua" /></th>
                  @endif
                  <th scope="col">No</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('judul', 'asc') }}">Judul <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Kategori</th>
                  <th scope="col">Penulis</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('tanggal_terbit') }}">Tgl Terbit <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('dilihat') }}">Dilihat <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Status</th>
                  <th scope="col" class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody id="tableBody">
                @forelse ($artikel as $a)
                  <tr>
                    @if ($bolehUbah || $bolehHapus)
                      <td class="col-check"><input class="form-check-input" type="checkbox" value="{{ $a->id }}" aria-label="Pilih artikel {{ $a->judul }}" /></td>
                    @endif
                    <td class="text-muted-2">{{ $artikel->firstItem() + $loop->index }}</td>
                    <td>
                      <div class="person">
                        <img class="person__avatar article-thumb" src="{{ $a->sampul_url }}" alt="Sampul artikel" loading="lazy" />
                        <div>
                          <div class="person__name">{{ $a->judul }}@if ($a->utama) <span class="badge-soft is-pending" title="Artikel utama" style="padding:.1rem .4rem"><i class="bi bi-star-fill"></i> Utama</span>@endif</div>
                          <div class="person__sub">/artikel/{{ $a->slug }}</div>
                        </div>
                      </div>
                    </td>
                    <td><span class="badge-soft" style="{{ $a->kategori?->gaya_badge }}">{{ $a->kategori?->nama ?? '-' }}</span></td>
                    <td class="text-nowrap">{{ $a->penulis ?? '-' }}</td>
                    <td class="text-nowrap text-muted-2">
                      {{ $a->tanggal_terbit?->translatedFormat('d M Y') ?? '—' }}
                      @if ($a->isTerbit() && $a->tanggal_terbit?->isFuture())<div class="small text-warning"><i class="bi bi-clock"></i> Terjadwal</div>@endif
                    </td>
                    <td class="mono">{{ number_format($a->dilihat, 0, ',', '.') }}</td>
                    <td><span class="badge-soft {{ $a->isTerbit() ? 'is-active' : 'is-inactive' }}">{{ $a->status }}</span></td>
                    <td class="text-end">
                      <div class="dropdown">
                        <button class="btn btn-icon btn-ghost border-0" type="button" data-bs-toggle="dropdown" aria-label="Aksi untuk artikel {{ $a->judul }}">
                          <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                          @if ($a->isTayang())
                            <li><a class="dropdown-item" href="{{ $a->url }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Lihat di Web</a></li>
                          @else
                            <li><span class="dropdown-item disabled" title="Belum tampil di web (draf, terjadwal, atau kategori nonaktif)"><i class="bi bi-eye-slash"></i> Belum tampil di web</span></li>
                          @endif
                          @if ($bolehUbah)
                            <li><a class="dropdown-item" href="{{ route('artikel.edit', $a) }}"><i class="bi bi-pencil"></i> Ubah</a></li>
                          @endif
                          @if ($bolehHapus)
                            <li><hr class="dropdown-divider"></li>
                            <li><button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" data-action="{{ route('artikel.destroy', $a) }}" data-nama="{{ $a->judul }}"><i class="bi bi-trash"></i> Hapus</button></li>
                          @endif
                        </ul>
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="9">
                    <div class="empty-state"><i class="bi bi-inbox"></i><p>{{ request()->hasAny(['q', 'kategori', 'status', 'penulis']) ? 'Tidak ada artikel yang cocok dengan filter.' : 'Belum ada artikel. Klik "Tulis Artikel" untuk mulai menulis.' }}</p></div>
                  </td></tr>
                @endforelse
              </tbody>
            </table>
          </div>

          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('artikel.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()">
                @foreach ([10, 25, 50] as $pp)
                  <option @selected((int) request('per_page', 10) === $pp)>{{ $pp }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $artikel->firstItem() ?? 0 }}–{{ $artikel->lastItem() ?? 0 }} · {{ $artikel->total() }} artikel</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $artikel->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>

        {{-- Form aksi massal: id terpilih disalin oleh artikel.js sebelum submit --}}
        <form id="bulkTerbitForm" method="post" action="{{ route('artikel.terbit-terpilih') }}" class="d-none">@csrf @method('PUT')</form>
        <form id="bulkHapusForm" method="post" action="{{ route('artikel.destroy-terpilih') }}" class="d-none">@csrf @method('DELETE')</form>
@endsection

@push('modals')
  <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-exclamation-triangle"></i></div>
          <h5 class="mb-1" id="deleteLabel">Hapus Artikel?</h5>
          <p class="text-muted-2 mb-1"><strong id="deleteNama">-</strong></p>
          <p class="text-muted-2 mb-4">Artikel akan dihapus dari web publik dan tidak dapat dikembalikan.</p>
          <form method="post" action="#" id="deleteForm" class="d-flex gap-2 justify-content-center">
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
  <script src="{{ asset('assets/js/list-ux.js') }}"></script>
  <script src="{{ asset('assets/js/artikel.js') }}"></script>
@endpush
