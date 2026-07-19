@extends('layouts.app')

@section('title', 'Smart Desa — Kartu Keluarga')

@php
  $badgeKelas = ['Prasejahtera' => 'is-dead', 'Sejahtera I' => 'is-pending', 'Sejahtera II' => 'is-moved', 'Mampu' => 'is-active'];
  $sortUrl = fn (string $kolom) => request()->fullUrlWithQuery([
      'sort' => $kolom,
      'dir' => request('sort') === $kolom && request('dir', 'asc') === 'asc' ? 'desc' : 'asc',
      'page' => null,
  ]);
@endphp

@section('content')

        <div class="page-head">
          <div>
            <h1>Kartu <span>Keluarga</span></h1>
            <p>Kelola data Kartu Keluarga Desa Sukamaju — cari, saring, dan cetak.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary d-inline-flex align-items-center gap-2" href="{{ route('kartu-keluarga.create') }}">
              <i class="bi bi-plus-lg"></i> Tambah KK
            </a>
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        <!-- ===== MINI STATS ===== -->
        <div class="row g-3 mb-4">
          <div class="col-6 col-lg-3">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-amber"><i class="bi bi-house-heart-fill"></i></span>
              <div>
                <div class="stat-chip__value">{{ $stats['total'] }}</div>
                <div class="stat-chip__label">Total Kartu Keluarga</div>
              </div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-green"><i class="bi bi-people-fill"></i></span>
              <div>
                <div class="stat-chip__value">{{ $stats['jiwa'] }}</div>
                <div class="stat-chip__label">Total Jiwa</div>
              </div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-rose"><i class="bi bi-gender-female"></i></span>
              <div>
                <div class="stat-chip__value">{{ $stats['kepala_perempuan'] }}</div>
                <div class="stat-chip__label">Kepala Perempuan</div>
              </div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-blue"><i class="bi bi-hand-thumbs-down-fill"></i></span>
              <div>
                <div class="stat-chip__value">{{ $stats['prasejahtera'] }}</div>
                <div class="stat-chip__label">KK Prasejahtera</div>
              </div>
            </div>
          </div>
        </div>

        <!-- ===== FILTER PANEL ===== -->
        <form class="card filter-panel mb-3" method="get" action="{{ route('kartu-keluarga.index') }}">
          <div class="card-header">
            <h2 class="card-title"><i class="bi bi-funnel-fill text-success me-1"></i> Filter Data</h2>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-12 col-md-6 col-lg-3">
                <label class="form-label" for="fDusun">Dusun</label>
                <select class="form-select" id="fDusun" name="dusun">
                  <option value="">Semua Dusun</option>
                  @foreach ($dusunList as $d)
                    <option @selected(request('dusun') === $d)>{{ $d }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label" for="fRw">RW</label>
                <select class="form-select" id="fRw" name="rw">
                  <option value="">Semua</option>
                  @foreach (['001', '002', '003', '004'] as $rw)
                    <option @selected(request('rw') === $rw)>{{ $rw }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label" for="fRt">RT</label>
                <select class="form-select" id="fRt" name="rt">
                  <option value="">Semua</option>
                  @foreach (['001', '002', '003', '004', '005', '006'] as $rt)
                    <option @selected(request('rt') === $rt)>{{ $rt }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-6 col-lg-3">
                <label class="form-label" for="fKelas">Kelas Sosial</label>
                <select class="form-select" id="fKelas" name="kelas_sosial">
                  <option value="">Semua</option>
                  @foreach (['Prasejahtera', 'Sejahtera I', 'Sejahtera II', 'Mampu'] as $k)
                    <option @selected(request('kelas_sosial') === $k)>{{ $k }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-6 col-lg-2">
                <label class="form-label" for="fStatus">Status</label>
                <select class="form-select" id="fStatus" name="status">
                  <option value="">Semua</option>
                  @foreach (['Aktif', 'Arsip'] as $s)
                    <option @selected(request('status') === $s)>{{ $s }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit">
                <i class="bi bi-search"></i> Terapkan Filter
              </button>
              <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('kartu-keluarga.index') }}">
                <i class="bi bi-arrow-counterclockwise"></i> Reset
              </a>
            </div>
          </div>
        </form>

        <!-- ===== TABLE CARD ===== -->
        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('kartu-keluarga.index') }}" role="search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}"
                       placeholder="Cari No. KK atau nama kepala keluarga…" aria-label="Cari di tabel" />
              </form>
              <div class="d-flex align-items-center gap-2">
                <span class="text-muted-2 small d-none d-md-inline">{{ $keluarga->total() }} KK</span>
                <a class="btn btn-ghost btn-sm d-inline-flex align-items-center gap-1" href="{{ route('kartu-keluarga.index') }}">
                  <i class="bi bi-arrow-clockwise"></i> <span class="d-none d-sm-inline">Muat ulang</span>
                </a>
              </div>
            </div>
          </div>

          <!-- Table -->
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortUrl('no_kk') }}">No. KK <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortUrl('kepala_keluarga') }}">Kepala Keluarga <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">L/P</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortUrl('jumlah_anggota') }}">Anggota <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Alamat</th>
                  <th scope="col">Kelas Sosial</th>
                  <th scope="col">Tgl Terbit</th>
                  <th scope="col">Status</th>
                  <th scope="col" class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody id="kkBody">
                @forelse ($keluarga as $kk)
                  @php $kepala = $kk->kepala; @endphp
                <tr>
                  <td class="text-muted-2">{{ $keluarga->firstItem() + $loop->index }}</td>
                  <td class="mono">{{ $kk->no_kk }}</td>
                  <td>
                    <div class="person">
                      <img class="person__avatar" src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='80' height='80'><defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='%23198754'/><stop offset='1' stop-color='%2334b877'/></linearGradient></defs><rect width='80' height='80' rx='18' fill='url(%23g)'/><text x='50%' y='54%' font-family='Arial' font-size='30' fill='white' text-anchor='middle' dominant-baseline='middle'>{{ $kepala?->inisial ?? '?' }}</text></svg>" alt="Foto {{ $kepala?->nama }}" />
                      <div>
                        <div class="person__name">{{ $kepala?->nama ?? '—' }}</div>
                        <div class="person__sub mono">{{ $kepala?->nik }}</div>
                      </div>
                    </div>
                  </td>
                  <td>@if ($kepala)<span class="gender-pill {{ strtolower($kepala->jenis_kelamin) }}">{{ $kepala->jenis_kelamin }}</span>@endif</td>
                  <td><span class="badge-soft is-active" style="padding:.2rem .55rem">{{ $kk->anggota_count }} jiwa</span></td>
                  <td class="text-nowrap">{{ $kk->dusun }} · RT {{ $kk->rt }}/RW {{ $kk->rw }}</td>
                  <td><span class="badge-soft {{ $badgeKelas[$kk->kelas_sosial] ?? 'is-inactive' }}">{{ $kk->kelas_sosial }}</span></td>
                  <td class="text-nowrap text-muted-2">{{ $kk->tanggal_terbit?->translatedFormat('d M Y') }}</td>
                  <td><span class="badge-soft {{ $kk->status === 'Aktif' ? 'is-active' : 'is-inactive' }}">{{ $kk->status }}</span></td>
                  <td class="text-end">
                    <div class="dropdown">
                      <button class="btn btn-icon btn-ghost border-0" type="button" data-bs-toggle="dropdown" aria-label="Aksi untuk KK {{ $kepala?->nama }}">
                        <i class="bi bi-three-dots-vertical"></i>
                      </button>
                      <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('kartu-keluarga.show', $kk) }}"><i class="bi bi-eye"></i> Rincian</a></li>
                        <li><a class="dropdown-item" href="{{ route('kartu-keluarga.edit', $kk) }}"><i class="bi bi-pencil"></i> Ubah</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="{{ route('kartu-keluarga.show', $kk) }}"><i class="bi bi-printer"></i> Cetak KK</a></li>
                        <li><a class="dropdown-item" href="{{ route('kartu-keluarga.show', $kk) }}#tambah-anggota"><i class="bi bi-person-plus"></i> Tambah Anggota</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#deleteModal"
                               data-action="{{ route('kartu-keluarga.destroy', $kk) }}" data-nama="{{ $kk->no_kk }}"><i class="bi bi-trash"></i> Hapus</a></li>
                      </ul>
                    </div>
                  </td>
                </tr>
                @empty
                <tr>
                  <td colspan="10" class="text-center text-muted-2 py-5">
                    <i class="bi bi-inbox d-block fs-2 mb-2"></i>
                    Tidak ada Kartu Keluarga yang cocok dengan filter.
                  </td>
                </tr>
                @endforelse
              </tbody>
            </table>
          </div>

          <!-- Pagination footer -->
          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('kartu-keluarga.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()">
                @foreach ([10, 15, 25, 50] as $n)
                  <option @selected((int) request('per_page', 15) === $n)>{{ $n }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $keluarga->firstItem() }}–{{ $keluarga->lastItem() }} · {{ $keluarga->total() }} data</span>
            </form>
            <nav aria-label="Navigasi halaman">
              {{ $keluarga->onEachSide(1)->links('pagination::bootstrap-5') }}
            </nav>
          </div>
        </div>
@endsection

@push('modals')
  <!-- MODAL — Konfirmasi Hapus KK -->
  <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;">
            <i class="bi bi-exclamation-triangle"></i>
          </div>
          <h5 class="mb-1" id="deleteLabel">Hapus Kartu Keluarga?</h5>
          <p class="text-muted-2 mb-4" id="deleteNama">Anggota akan dilepas; data penduduk tetap ada.</p>
          <form method="post" action="#" id="deleteForm" class="d-flex gap-2 justify-content-center">
            @csrf
            @method('DELETE')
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
    document.getElementById('deleteModal')?.addEventListener('show.bs.modal', function (ev) {
      var t = ev.relatedTarget;
      if (!t) return;
      document.getElementById('deleteForm').action = t.dataset.action || '#';
      document.getElementById('deleteNama').textContent =
        'KK "' + (t.dataset.nama || '') + '" akan dihapus. Anggota dilepas; data penduduk tetap ada.';
    });
  </script>
@endpush
