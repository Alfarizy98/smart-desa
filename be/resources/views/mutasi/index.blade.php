@extends('layouts.app')

@section('title', 'Smart Desa — Mutasi Penduduk')

@php
  // Badge jenis: Masuk → is-active (hijau), Keluar → is-moved
  $badgeJenis = ['Pindah Masuk' => 'is-active', 'Pindah Keluar' => 'is-moved'];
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
            <h1>Mutasi <span>Penduduk</span></h1>
            <p>Catat perpindahan penduduk (pindah masuk / keluar) Desa Sukamaju.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary d-inline-flex align-items-center gap-2" href="{{ route('mutasi.create') }}">
              <i class="bi bi-plus-lg"></i> Tambah Mutasi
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
              <span class="stat-chip__icon tint-green"><i class="bi bi-arrow-left-right"></i></span>
              <div><div class="stat-chip__value">{{ $stats['total'] }}</div><div class="stat-chip__label">Total Mutasi</div></div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-cyan"><i class="bi bi-box-arrow-in-down-right"></i></span>
              <div><div class="stat-chip__value">{{ $stats['masuk'] }}</div><div class="stat-chip__label">Pindah Masuk</div></div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-amber"><i class="bi bi-box-arrow-up-right"></i></span>
              <div><div class="stat-chip__value">{{ $stats['keluar'] }}</div><div class="stat-chip__label">Pindah Keluar</div></div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-blue"><i class="bi bi-calendar-event"></i></span>
              <div><div class="stat-chip__value">{{ $stats['tahun_ini'] }}</div><div class="stat-chip__label">Tahun {{ now()->year }}</div></div>
            </div>
          </div>
        </div>

        <!-- ===== FILTER ===== -->
        <form class="card filter-panel mb-3" method="get" action="{{ route('mutasi.index') }}">
          <div class="card-header"><h2 class="card-title"><i class="bi bi-funnel-fill text-success me-1"></i> Filter Data</h2></div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-6 col-md-4 col-lg-3">
                <label class="form-label" for="fJenis">Jenis Mutasi</label>
                <select class="form-select" id="fJenis" name="jenis_mutasi">
                  <option value="">Semua</option>
                  @foreach (['Pindah Masuk', 'Pindah Keluar'] as $j)
                    <option @selected(request('jenis_mutasi') === $j)>{{ $j }}</option>
                  @endforeach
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
                <label class="form-label" for="fTglDari">Tanggal (dari)</label>
                <div class="input-group js-datepicker" id="dp-fTglDari" data-td-target-input="nearest" data-td-target-toggle="nearest">
                  <input type="text" class="form-control" id="fTglDari" name="tanggal_dari" value="{{ request('tanggal_dari') }}" data-td-target="#dp-fTglDari" autocomplete="off" placeholder="yyyy-mm-dd" />
                  <span class="input-group-text" data-td-target="#dp-fTglDari" data-td-toggle="datetimepicker" role="button"><i class="bi bi-calendar3"></i></span>
                </div>
              </div>
              <div class="col-6 col-md-4 col-lg-3">
                <label class="form-label" for="fTglSampai">Tanggal (sampai)</label>
                <div class="input-group js-datepicker" id="dp-fTglSampai" data-td-target-input="nearest" data-td-target-toggle="nearest">
                  <input type="text" class="form-control" id="fTglSampai" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}" data-td-target="#dp-fTglSampai" autocomplete="off" placeholder="yyyy-mm-dd" />
                  <span class="input-group-text" data-td-target="#dp-fTglSampai" data-td-toggle="datetimepicker" role="button"><i class="bi bi-calendar3"></i></span>
                </div>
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
              <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('mutasi.index') }}"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
            </div>
          </div>
        </form>

        <!-- ===== TABLE ===== -->
        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('mutasi.index') }}" role="search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nama, No. surat, atau NIK…" aria-label="Cari di tabel" />
              </form>
              <div class="d-flex align-items-center gap-2">
                <span class="text-muted-2 small d-none d-md-inline">{{ $mutasi->total() }} data</span>
                <a class="btn btn-ghost btn-sm d-inline-flex align-items-center gap-1" href="{{ route('mutasi.index') }}"><i class="bi bi-arrow-clockwise"></i> <span class="d-none d-sm-inline">Muat ulang</span></a>
              </div>
            </div>
          </div>

          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortUrl('nama') }}">Penduduk <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">L/P</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortUrl('jenis_mutasi') }}">Jenis Mutasi <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortUrl('tanggal') }}">Tanggal <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Asal</th>
                  <th scope="col">Tujuan</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortUrl('no_surat') }}">No. Surat <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Status</th>
                  <th scope="col" class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($mutasi as $m)
                  @php
                    $detail = [
                      'jenis_mutasi' => $m->jenis_mutasi,
                      'tanggal' => $m->tanggal->translatedFormat('d M Y'),
                      'nik' => $m->nik,
                      'nama' => $m->nama,
                      'jk' => $m->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan',
                      'dusun' => $m->dusun,
                      'asal' => $m->asal ?: '—',
                      'tujuan' => $m->tujuan ?: '—',
                      'alasan' => $m->alasan ?: '—',
                      'no_surat' => $m->no_surat ?: '—',
                      'keterangan' => $m->keterangan ?: '—',
                      'status' => $m->status,
                    ];
                  @endphp
                <tr>
                  <td class="text-muted-2">{{ $mutasi->firstItem() + $loop->index }}</td>
                  <td>
                    <div class="person">
                      <img class="person__avatar" src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='80' height='80'><defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='%23198754'/><stop offset='1' stop-color='%2334b877'/></linearGradient></defs><rect width='80' height='80' rx='18' fill='url(%23g)'/><text x='50%' y='54%' font-family='Arial' font-size='30' fill='white' text-anchor='middle' dominant-baseline='middle'>{{ $m->inisial }}</text></svg>" alt="Foto {{ $m->nama }}" />
                      <div>
                        <div class="person__name">{{ $m->nama }}</div>
                        <div class="person__sub mono">{{ $m->nik }}</div>
                      </div>
                    </div>
                  </td>
                  <td><span class="gender-pill {{ strtolower($m->jenis_kelamin) }}">{{ $m->jenis_kelamin }}</span></td>
                  <td><span class="badge-soft {{ $badgeJenis[$m->jenis_mutasi] ?? 'is-inactive' }}">{{ $m->jenis_mutasi }}</span></td>
                  <td class="text-nowrap">{{ $m->tanggal->translatedFormat('d M Y') }}</td>
                  <td>{{ $m->asal ?: '—' }}</td>
                  <td>{{ $m->tujuan ?: $m->dusun ?: '—' }}</td>
                  <td class="mono">{{ $m->no_surat ?: '—' }}</td>
                  <td><span class="badge-soft {{ $badgeStatus[$m->status] ?? 'is-inactive' }}">{{ $m->status }}</span></td>
                  <td class="text-end">
                    <div class="dropdown">
                      <button class="btn btn-icon btn-ghost border-0" type="button" data-bs-toggle="dropdown" aria-label="Aksi untuk {{ $m->nama }}">
                        <i class="bi bi-three-dots-vertical"></i>
                      </button>
                      <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item js-detail" href="#" data-bs-toggle="modal" data-bs-target="#detailModal"
                               data-mutasi='@json($detail)'><i class="bi bi-eye"></i> Rincian</a></li>
                        <li><a class="dropdown-item" href="{{ route('mutasi.edit', $m) }}"><i class="bi bi-pencil"></i> Ubah</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#deleteModal"
                               data-action="{{ route('mutasi.destroy', $m) }}" data-nama="{{ $m->nama }}"><i class="bi bi-trash"></i> Hapus</a></li>
                      </ul>
                    </div>
                  </td>
                </tr>
                @empty
                <tr><td colspan="10" class="text-center text-muted-2 py-5"><i class="bi bi-inbox d-block fs-2 mb-2"></i> Tidak ada data mutasi yang cocok.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>

          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('mutasi.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()">
                @foreach ([10, 15, 25, 50] as $n)
                  <option @selected((int) request('per_page', 15) === $n)>{{ $n }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $mutasi->firstItem() }}–{{ $mutasi->lastItem() }} · {{ $mutasi->total() }} data</span>
            </form>
            <nav aria-label="Navigasi halaman">
              {{ $mutasi->onEachSide(1)->links('pagination::bootstrap-5') }}
            </nav>
          </div>
        </div>
@endsection

@push('modals')
  <!-- Rincian Mutasi -->
  <div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title d-flex align-items-center gap-2" id="detailLabel"><i class="bi bi-arrow-left-right text-success"></i> Rincian Mutasi Penduduk</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="row g-2">
            @php $rows = ['jenis_mutasi' => 'Jenis Mutasi', 'tanggal' => 'Tanggal', 'nik' => 'NIK', 'nama' => 'Nama', 'jk' => 'Jenis Kelamin', 'dusun' => 'Dusun', 'asal' => 'Asal', 'tujuan' => 'Tujuan', 'alasan' => 'Alasan', 'no_surat' => 'No. Surat', 'keterangan' => 'Keterangan', 'status' => 'Status']; @endphp
            @foreach ($rows as $key => $label)
              <div class="col-sm-6"><div class="info-row py-2 border-0"><div>
                <div class="info-row__label">{{ $label }}</div>
                <div class="info-row__value {{ in_array($key, ['nik', 'no_surat']) ? 'mono' : '' }}" data-field="{{ $key }}">—</div>
              </div></div></div>
            @endforeach
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Hapus Mutasi -->
  <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-exclamation-triangle"></i></div>
          <h5 class="mb-1">Hapus data mutasi?</h5>
          <p class="text-muted-2 mb-4" id="deleteNama">Status penduduk akan dikembalikan bila mutasi ini dihapus.</p>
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
    // Isi modal Rincian dari data-mutasi baris yang diklik
    document.querySelectorAll('.js-detail').forEach(function (a) {
      a.addEventListener('click', function () {
        var d = JSON.parse(a.dataset.mutasi || '{}');
        Object.keys(d).forEach(function (k) {
          var el = document.querySelector('#detailModal [data-field="' + k + '"]');
          if (el) el.textContent = d[k] || '—';
        });
      });
    });
    // Arahkan form hapus ke route baris
    document.getElementById('deleteModal')?.addEventListener('show.bs.modal', function (ev) {
      var t = ev.relatedTarget; if (!t) return;
      document.getElementById('deleteForm').action = t.dataset.action || '#';
      document.getElementById('deleteNama').textContent =
        'Mutasi atas nama "' + (t.dataset.nama || '') + '" akan dihapus; status penduduk dikembalikan.';
    });
  </script>
@endpush
