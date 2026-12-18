@extends('layouts.app')

@section('title', 'Smart Desa — Pengaduan Warga')

@php
  $sortLink = fn (string $kolom, string $awal = 'asc') => request()->fullUrlWithQuery([
      'sort' => $kolom,
      'dir' => request('sort') === $kolom ? (request('dir') === 'desc' ? 'asc' : 'desc') : $awal,
      'page' => null,
  ]);
  $eksporQ = request()->only(['q', 'kategori', 'status', 'dusun', 'tanggal_lapor', 'sort', 'dir']);
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Pengaduan <span>Warga</span></h1>
            <p>Kelola pengaduan yang dikirim warga melalui layanan mandiri.</p>
          </div>
          <div class="dropdown">
            <button class="btn btn-ghost d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-download"></i> Ekspor <i class="bi bi-chevron-down small"></i></button>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="{{ route('pengaduan.ekspor', ['format' => 'excel'] + $eksporQ) }}"><i class="bi bi-file-earmark-excel text-success"></i> Excel</a></li>
              <li><a class="dropdown-item" href="{{ route('pengaduan.ekspor', ['format' => 'pdf'] + $eksporQ) }}"><i class="bi bi-file-earmark-pdf text-danger"></i> PDF</a></li>
            </ul>
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        <div class="row g-3 mb-4">
          @foreach (\App\Models\Pengaduan::STATUS as $status => [$badge, $ikon, $tint])
            <div class="col-6 col-md-3">
              <a class="stat-chip text-reset text-decoration-none" href="{{ route('pengaduan.index', ['status' => $status]) }}" title="Tampilkan pengaduan {{ $status }}">
                <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                <div>
                  <div class="stat-chip__value">{{ $stats[$status] }}</div>
                  <div class="stat-chip__label">{{ $status }}</div>
                </div>
              </a>
            </div>
          @endforeach
        </div>

        <form class="card filter-panel mb-3" method="get" action="{{ route('pengaduan.index') }}">
          <div class="card-header">
            <h2 class="card-title"><i class="bi bi-funnel-fill text-success me-1"></i> Filter Data</h2>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="fKategori">Kategori</label>
                <select class="form-select" id="fKategori" name="kategori">
                  <option value="">Semua Kategori</option>
                  @foreach (array_keys(\App\Models\Pengaduan::KATEGORI) as $k)
                    <option @selected(request('kategori') === $k)>{{ $k }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="fStatus">Status</label>
                <select class="form-select" id="fStatus" name="status">
                  <option value="">Semua Status</option>
                  @foreach (array_keys(\App\Models\Pengaduan::STATUS) as $s)
                    <option @selected(request('status') === $s)>{{ $s }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="fDusun">Dusun</label>
                <select class="form-select" id="fDusun" name="dusun">
                  <option value="">Semua Dusun</option>
                  @foreach ($dusunList as $d)
                    <option @selected(request('dusun') === $d)>{{ $d }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="fTanggal">Tanggal Lapor</label>
                <div class="input-group js-datepicker" id="dp-fTanggal" data-td-target-input="nearest" data-td-target-toggle="nearest">
                  <input type="text" class="form-control" id="fTanggal" name="tanggal_lapor" value="{{ request('tanggal_lapor') }}" data-td-target="#dp-fTanggal" autocomplete="off" placeholder="yyyy-mm-dd" />
                  <span class="input-group-text" data-td-target="#dp-fTanggal" data-td-toggle="datetimepicker" role="button"><i class="bi bi-calendar3"></i></span>
                </div>
              </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit"><i class="bi bi-search"></i> Terapkan Filter</button>
              <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('pengaduan.index') }}"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
            </div>
          </div>
        </form>

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('pengaduan.index') }}" role="search">
                @foreach (request()->only(['kategori', 'status', 'dusun', 'tanggal_lapor', 'per_page']) as $k => $nilai)
                  <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
                @endforeach
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari kode tiket, judul, atau nama pelapor…" aria-label="Cari di tabel" />
              </form>
              <div class="d-flex align-items-center gap-2">
                <span class="text-muted-2 small d-none d-md-inline">{{ $pengaduan->total() }} pengaduan</span>
                <a class="btn btn-ghost btn-sm d-inline-flex align-items-center gap-1" href="{{ route('pengaduan.index') }}"><i class="bi bi-arrow-clockwise"></i> <span class="d-none d-sm-inline">Muat ulang</span></a>
              </div>
            </div>
          </div>

          <div class="table-wrap">
            <table class="table align-middle mb-0" id="pengaduanTable">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Aksi</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('kode_tiket') }}">Kode Tiket <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Pelapor</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('kategori') }}">Kategori <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Judul Pengaduan</th>
                  <th scope="col">Dusun</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('tanggal_lapor', 'desc') }}">Tanggal Lapor <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Status</th>
                </tr>
              </thead>
              <tbody id="pengaduanBody">
                @foreach ($pengaduan as $p)
                  <tr>
                    <td class="text-muted-2">{{ $pengaduan->firstItem() + $loop->index }}</td>
                    <td class="text-nowrap">
                      <div class="row-actions">
                        <a href="{{ route('pengaduan.show', $p) }}" class="btn btn-ghost" title="Lihat &amp; tanggapi" aria-label="Lihat &amp; tanggapi {{ $p->kode_tiket }}"><i class="bi bi-eye text-info"></i></a>
                        <button type="button" class="btn btn-ghost" data-bs-toggle="modal" data-bs-target="#deleteModal" data-kode="{{ $p->kode_tiket }}" data-action="{{ route('pengaduan.destroy', $p) }}" title="Hapus" aria-label="Hapus {{ $p->kode_tiket }}"><i class="bi bi-trash text-danger"></i></button>
                      </div>
                    </td>
                    <td class="mono">{{ $p->kode_tiket }}</td>
                    <td>
                      <div class="person">
                        @if ($p->anonim)
                          <span class="person__avatar d-inline-flex align-items-center justify-content-center bg-body-secondary text-muted-2" style="width:38px;height:38px;border-radius:18px;"><i class="bi bi-incognito"></i></span>
                          <div>
                            <div class="person__name fst-italic text-muted-2">Pelapor Anonim</div>
                            <div class="person__sub">{{ $p->kontak ?: 'Tiket publik' }}</div>
                          </div>
                        @else
                          <img class="person__avatar" src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='80' height='80'><defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='%23198754'/><stop offset='1' stop-color='%2334b877'/></linearGradient></defs><rect width='80' height='80' rx='18' fill='url(%23g)'/><text x='50%' y='54%' font-family='Arial' font-size='30' fill='white' text-anchor='middle' dominant-baseline='middle'>{{ $p->inisial }}</text></svg>" alt="Foto {{ $p->nama_pelapor }}" />
                          <div>
                            <div class="person__name">{{ $p->nama_pelapor }}</div>
                            <div class="person__sub">{{ $p->kontak ?: '-' }}</div>
                          </div>
                        @endif
                      </div>
                    </td>
                    <td><i class="bi {{ $p->ikon_kategori }} text-muted-2 me-1"></i>{{ $p->kategori }}</td>
                    <td>{{ $p->judul }}</td>
                    <td class="text-muted-2">{{ $p->dusun?->nama ?? '-' }}</td>
                    <td class="text-nowrap text-muted-2">{{ $p->tanggal_lapor->translatedFormat('d M Y') }}</td>
                    <td><span class="badge-soft {{ $p->badge }}">{{ $p->status }}</span></td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <div class="empty-state @if($pengaduan->isNotEmpty()) d-none @endif" id="emptyState">
            <i class="bi bi-inbox"></i>
            <p>Tidak ada pengaduan yang cocok dengan filter.</p>
          </div>

          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('pengaduan.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()">
                @foreach ([25, 50] as $pp)
                  <option @selected($pengaduan->perPage() === $pp)>{{ $pp }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $pengaduan->firstItem() ?? 0 }}–{{ $pengaduan->lastItem() ?? 0 }} · {{ $pengaduan->total() }} pengaduan</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $pengaduan->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('modals')
  <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-exclamation-triangle"></i></div>
          <h5 class="mb-1" id="deleteLabel">Hapus Pengaduan?</h5>
          <p class="text-muted-2 mb-4">Tiket <strong id="deleteKode">-</strong> beserta seluruh riwayat tanggapannya akan dihapus permanen.</p>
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
  <script src="{{ asset('assets/js/pengaduan.js') }}"></script>
@endpush
