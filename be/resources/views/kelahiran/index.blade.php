@extends('layouts.app')

@section('title', 'Smart Desa — Kelahiran')

@php
  $badgeStatus = ['Tercatat' => 'is-active', 'Proses' => 'is-pending'];
  $sortUrl = fn (string $kolom) => request()->fullUrlWithQuery([
      'sort' => $kolom,
      'dir' => request('sort') === $kolom && request('dir', 'asc') === 'asc' ? 'desc' : 'asc',
      'page' => null,
  ]);
@endphp

@section('content')

        <div class="page-head">
          <div>
            <h1>Data <span>Kelahiran</span></h1>
            <p>Catat kelahiran; bayi otomatis terdaftar sebagai penduduk baru.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary d-inline-flex align-items-center gap-2" href="{{ route('kelahiran.create') }}">
              <i class="bi bi-plus-lg"></i> Tambah Kelahiran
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
            <div class="stat-chip"><span class="stat-chip__icon tint-green"><i class="bi bi-balloon-heart"></i></span>
              <div><div class="stat-chip__value">{{ $stats['total'] }}</div><div class="stat-chip__label">Total Kelahiran</div></div></div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip"><span class="stat-chip__icon tint-blue"><i class="bi bi-calendar-event"></i></span>
              <div><div class="stat-chip__value">{{ $stats['tahun_ini'] }}</div><div class="stat-chip__label">Tahun {{ now()->year }}</div></div></div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip"><span class="stat-chip__icon tint-cyan"><i class="bi bi-gender-male"></i></span>
              <div><div class="stat-chip__value">{{ $stats['laki'] }}</div><div class="stat-chip__label">Laki-laki</div></div></div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip"><span class="stat-chip__icon tint-rose"><i class="bi bi-gender-female"></i></span>
              <div><div class="stat-chip__value">{{ $stats['perempuan'] }}</div><div class="stat-chip__label">Perempuan</div></div></div>
          </div>
        </div>

        <!-- ===== FILTER ===== -->
        <form class="card filter-panel mb-3" method="get" action="{{ route('kelahiran.index') }}">
          <div class="card-header"><h2 class="card-title"><i class="bi bi-funnel-fill text-success me-1"></i> Filter Data</h2></div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-6 col-md-4 col-lg-3">
                <label class="form-label" for="fSex">Jenis Kelamin</label>
                <select class="form-select" id="fSex" name="jenis_kelamin">
                  <option value="">Semua</option>
                  <option value="L" @selected(request('jenis_kelamin') === 'L')>Laki-laki</option>
                  <option value="P" @selected(request('jenis_kelamin') === 'P')>Perempuan</option>
                </select>
              </div>
              <div class="col-6 col-md-4 col-lg-3">
                <label class="form-label" for="fDusun">Dusun</label>
                <select class="form-select" id="fDusun" name="dusun">
                  <option value="">Semua</option>
                  @foreach ($dusunList as $d)
                    <option @selected(request('dusun') === $d)>{{ $d }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-4 col-lg-3">
                <label class="form-label" for="fPenolong">Penolong</label>
                <select class="form-select" id="fPenolong" name="penolong">
                  <option value="">Semua</option>
                  @foreach (($penolongList) as $p)
                    <option @selected(request('penolong') === $p)>{{ $p }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-4 col-lg-3">
                <label class="form-label" for="fStatus">Status</label>
                <select class="form-select" id="fStatus" name="status">
                  <option value="">Semua</option>
                  @foreach (['Tercatat', 'Proses'] as $s)
                    <option @selected(request('status') === $s)>{{ $s }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit"><i class="bi bi-search"></i> Terapkan Filter</button>
              <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('kelahiran.index') }}"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
            </div>
          </div>
        </form>

        <!-- ===== TABLE ===== -->
        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('kelahiran.index') }}" role="search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nama anak, NIK, atau No. akta…" aria-label="Cari di tabel" />
              </form>
              <div class="d-flex align-items-center gap-2">
                <span class="text-muted-2 small d-none d-md-inline">{{ $kelahiran->total() }} data</span>
                <a class="btn btn-ghost btn-sm d-inline-flex align-items-center gap-1" href="{{ route('kelahiran.index') }}"><i class="bi bi-arrow-clockwise"></i> <span class="d-none d-sm-inline">Muat ulang</span></a>
              </div>
            </div>
          </div>

          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortUrl('no_akta') }}">No. Akta <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortUrl('nama_anak') }}">Anak <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">L/P</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortUrl('tanggal_lahir') }}">Tempat, Tgl Lahir <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Penolong</th>
                  <th scope="col">Nama Ayah</th>
                  <th scope="col">Nama Ibu</th>
                  <th scope="col">Status</th>
                  <th scope="col" class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($kelahiran as $k)
                  @php
                    $detail = [
                      'no_akta' => $k->no_akta ?: '—', 'nik_anak' => $k->nik_anak ?: '—', 'nama_anak' => $k->nama_anak,
                      'jk' => $k->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan', 'ttl' => trim(($k->tempat_lahir ? $k->tempat_lahir.', ' : '').$k->tanggal_lahir->translatedFormat('d M Y')),
                      'jam' => $k->jam_lahir ? substr($k->jam_lahir, 0, 5) : '—', 'anak_ke' => $k->anak_ke ?: '—',
                      'berat' => $k->berat_kg ? $k->berat_kg.' kg' : '—', 'panjang' => $k->panjang_cm ? $k->panjang_cm.' cm' : '—',
                      'penolong' => $k->penolong ?: '—', 'ayah' => $k->nama_ayah ?: '—', 'ibu' => $k->nama_ibu ?: '—',
                      'dusun' => $k->dusun ?: '—', 'status' => $k->status,
                    ];
                  @endphp
                <tr>
                  <td class="text-muted-2">{{ $kelahiran->firstItem() + $loop->index }}</td>
                  <td class="mono">{{ $k->no_akta ?: '—' }}</td>
                  <td>
                    <div class="person">
                      <img class="person__avatar" src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='80' height='80'><defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='%23198754'/><stop offset='1' stop-color='%2334b877'/></linearGradient></defs><rect width='80' height='80' rx='18' fill='url(%23g)'/><text x='50%' y='54%' font-family='Arial' font-size='30' fill='white' text-anchor='middle' dominant-baseline='middle'>{{ $k->inisial }}</text></svg>" alt="Foto {{ $k->nama_anak }}" />
                      <div>
                        <div class="person__name">{{ $k->nama_anak }}</div>
                        <div class="person__sub mono">{{ $k->nik_anak }}</div>
                      </div>
                    </div>
                  </td>
                  <td><span class="gender-pill {{ strtolower($k->jenis_kelamin) }}">{{ $k->jenis_kelamin }}</span></td>
                  <td class="text-nowrap">{{ $k->tempat_lahir }}, <span class="text-muted-2">{{ $k->tanggal_lahir->translatedFormat('d M Y') }}</span></td>
                  <td>{{ $k->penolong ?: '—' }}</td>
                  <td>{{ $k->nama_ayah ?: '—' }}</td>
                  <td>{{ $k->nama_ibu ?: '—' }}</td>
                  <td><span class="badge-soft {{ $badgeStatus[$k->status] ?? 'is-inactive' }}">{{ $k->status }}</span></td>
                  <td class="text-end">
                    <div class="dropdown">
                      <button class="btn btn-icon btn-ghost border-0" type="button" data-bs-toggle="dropdown" aria-label="Aksi untuk {{ $k->nama_anak }}">
                        <i class="bi bi-three-dots-vertical"></i>
                      </button>
                      <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item js-detail" href="#" data-bs-toggle="modal" data-bs-target="#detailModal" data-detail='@json($detail)'><i class="bi bi-eye"></i> Rincian</a></li>
                        <li><a class="dropdown-item" href="{{ route('kelahiran.edit', $k) }}"><i class="bi bi-pencil"></i> Ubah</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#deleteModal"
                               data-action="{{ route('kelahiran.destroy', $k) }}" data-nama="{{ $k->nama_anak }}"><i class="bi bi-trash"></i> Hapus</a></li>
                      </ul>
                    </div>
                  </td>
                </tr>
                @empty
                <tr><td colspan="10" class="text-center text-muted-2 py-5"><i class="bi bi-inbox d-block fs-2 mb-2"></i> Tidak ada data kelahiran yang cocok.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>

          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('kelahiran.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()">
                @foreach ([10, 15, 25, 50] as $n)
                  <option @selected((int) request('per_page', 15) === $n)>{{ $n }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $kelahiran->firstItem() }}–{{ $kelahiran->lastItem() }} · {{ $kelahiran->total() }} data</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $kelahiran->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('modals')
  <!-- Rincian Kelahiran -->
  <div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title d-flex align-items-center gap-2" id="detailLabel"><i class="bi bi-balloon-heart text-success"></i> Rincian Kelahiran</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="row g-2">
            @php $rows = ['no_akta' => 'No. Akta', 'nik_anak' => 'NIK Anak', 'nama_anak' => 'Nama Anak', 'jk' => 'Jenis Kelamin', 'ttl' => 'Tempat, Tgl Lahir', 'jam' => 'Jam Lahir', 'anak_ke' => 'Anak Ke-', 'berat' => 'Berat', 'panjang' => 'Panjang', 'penolong' => 'Penolong', 'ayah' => 'Nama Ayah', 'ibu' => 'Nama Ibu', 'dusun' => 'Dusun', 'status' => 'Status']; @endphp
            @foreach ($rows as $key => $label)
              <div class="col-sm-6"><div class="info-row py-2 border-0"><div>
                <div class="info-row__label">{{ $label }}</div>
                <div class="info-row__value {{ in_array($key, ['nik_anak', 'no_akta']) ? 'mono' : '' }}" data-field="{{ $key }}">—</div>
              </div></div></div>
            @endforeach
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Tutup</button></div>
      </div>
    </div>
  </div>

  <!-- Hapus Kelahiran -->
  <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-exclamation-triangle"></i></div>
          <h5 class="mb-1">Hapus data kelahiran?</h5>
          <p class="text-muted-2 mb-4" id="deleteNama">Data penduduk bayi yang dibuat dari kelahiran ini ikut terhapus.</p>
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
  <script>
    document.querySelectorAll('.js-detail').forEach(function (a) {
      a.addEventListener('click', function () {
        var d = JSON.parse(a.dataset.detail || '{}');
        Object.keys(d).forEach(function (k) {
          var el = document.querySelector('#detailModal [data-field="' + k + '"]');
          if (el) el.textContent = d[k] || '—';
        });
      });
    });
    document.getElementById('deleteModal')?.addEventListener('show.bs.modal', function (ev) {
      var t = ev.relatedTarget; if (!t) return;
      document.getElementById('deleteForm').action = t.dataset.action || '#';
      document.getElementById('deleteNama').textContent =
        'Kelahiran "' + (t.dataset.nama || '') + '" akan dihapus; data penduduk bayi ikut terhapus.';
    });
  </script>
@endpush
