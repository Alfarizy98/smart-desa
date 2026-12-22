@extends('layouts.app')

@section('title', 'Smart Desa — Data Penduduk')

@php
  // Kelas badge status dasar (selaras FE)
  $badgeStatus = ['hidup' => 'is-active', 'mati' => 'is-dead', 'pindah' => 'is-moved', 'hilang' => 'is-inactive'];
  // Link sortir: toggle arah bila kolom sama
  $sortUrl = fn (string $kolom) => request()->fullUrlWithQuery([
      'sort' => $kolom,
      'dir' => request('sort') === $kolom && request('dir', 'asc') === 'asc' ? 'desc' : 'asc',
      'page' => null,
  ]);
@endphp

@section('content')

        <!-- Header -->
        <div class="page-head">
          <div>
            <h1>Data <span>Penduduk</span></h1>
            <p>Kelola data kependudukan Desa Sukamaju — cari, saring, dan cetak.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-ghost d-inline-flex align-items-center gap-2" type="button">
              <i class="bi bi-upload"></i> Impor
            </button>
            <div class="dropdown">
              <button class="btn btn-ghost d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                <i class="bi bi-download"></i> Ekspor <i class="bi bi-chevron-down small"></i>
              </button>
              <ul class="dropdown-menu dropdown-menu-end">
                {{-- Mengikuti filter yang sedang aktif (query string diteruskan) --}}
                <li><a class="dropdown-item" href="{{ route('penduduk.ekspor.excel', request()->except('page')) }}"><i class="bi bi-file-earmark-excel text-success"></i> Excel (.xlsx)</a></li>
                <li><a class="dropdown-item" href="{{ route('penduduk.ekspor.pdf', request()->except('page')) }}"><i class="bi bi-file-earmark-pdf text-danger"></i> PDF</a></li>
                <li><a class="dropdown-item" href="{{ route('penduduk.ekspor.pdf', array_merge(request()->except('page'), ['stream' => 1])) }}" target="_blank" rel="noopener"><i class="bi bi-printer"></i> Cetak</a></li>
              </ul>
            </div>
            <a class="btn btn-primary d-inline-flex align-items-center gap-2" href="{{ route('penduduk.create') }}">
              <i class="bi bi-plus-lg"></i> Tambah Penduduk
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
          <div class="col-6 col-lg">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-green"><i class="bi bi-people-fill"></i></span>
              <div>
                <div class="stat-chip__value" id="statTotal">{{ $stats['total'] }}</div>
                <div class="stat-chip__label">Total Penduduk</div>
              </div>
            </div>
          </div>
          <div class="col-6 col-lg">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-cyan"><i class="bi bi-gender-male"></i></span>
              <div>
                <div class="stat-chip__value" id="statMale">{{ $stats['laki'] }}</div>
                <div class="stat-chip__label">Laki-laki</div>
              </div>
            </div>
          </div>
          <div class="col-6 col-lg">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-rose"><i class="bi bi-gender-female"></i></span>
              <div>
                <div class="stat-chip__value" id="statFemale">{{ $stats['perempuan'] }}</div>
                <div class="stat-chip__label">Perempuan</div>
              </div>
            </div>
          </div>
          <div class="col-6 col-lg">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-amber"><i class="bi bi-house-heart-fill"></i></span>
              <div>
                <div class="stat-chip__value" id="statKK">{{ $stats['kepala_keluarga'] }}</div>
                <div class="stat-chip__label">Kepala Keluarga</div>
              </div>
            </div>
          </div>
          <div class="col-6 col-lg">
            <a class="stat-chip text-reset text-decoration-none" href="{{ route('penduduk.index', ['status_warga' => 'non_warga']) }}"
               title="Orang luar desa (mis. pemohon surat) — tidak dihitung di statistik">
              <span class="stat-chip__icon tint-purple"><i class="bi bi-person-walking"></i></span>
              <div>
                <div class="stat-chip__value" id="statNonWarga">{{ $stats['non_warga'] }}</div>
                <div class="stat-chip__label">Non-warga</div>
              </div>
            </a>
          </div>
        </div>

        <!-- ===== FILTER PANEL ===== -->
        <form class="card filter-panel mb-3" method="get" action="{{ route('penduduk.index') }}">
          <div class="card-header">
            <h2 class="card-title"><i class="bi bi-funnel-fill text-success me-1"></i> Filter Data</h2>
            <button class="btn btn-ghost btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#advFilter"
                    aria-expanded="false" aria-controls="advFilter">
              <i class="bi bi-sliders"></i> Filter Lanjutan
            </button>
          </div>
          <div class="card-body">
            <!-- Primary filters -->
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
              <div class="col-6 col-md-6 col-lg-2">
                <label class="form-label" for="fSex">Jenis Kelamin</label>
                <select class="form-select" id="fSex" name="jenis_kelamin">
                  <option value="">Semua</option>
                  <option value="L" @selected(request('jenis_kelamin') === 'L')>Laki-laki</option>
                  <option value="P" @selected(request('jenis_kelamin') === 'P')>Perempuan</option>
                </select>
              </div>
              <div class="col-6 col-md-6 col-lg-3">
                <label class="form-label" for="fStatusDasar">Status Dasar</label>
                <select class="form-select" id="fStatusDasar" name="status_dasar">
                  <option value="">Semua</option>
                  @foreach ($referensi['status_dasar'] ?? [] as $sd)
                    <option value="{{ $sd }}" @selected(request('status_dasar') === $sd)>{{ ucfirst($sd) }}</option>
                  @endforeach
                </select>
              </div>
            </div>

            <!-- Advanced filters (collapsible) -->
            <div class="collapse @if(request()->hasAny(['status_warga','agama','pendidikan','pekerjaan','status_kawin','status_penduduk','golongan_darah','kelompok_umur','kewarganegaraan'])) show @endif" id="advFilter">
              <hr class="my-3" />
              <div class="row g-3">
                <div class="col-12 col-md-6 col-lg-3">
                  <label class="form-label" for="fStatusWarga">Jenis Penduduk</label>
                  <select class="form-select" id="fStatusWarga" name="status_warga">
                    <option value="">Semua</option>
                    <option value="warga" @selected(request('status_warga') === 'warga')>Warga Desa</option>
                    <option value="non_warga" @selected(request('status_warga') === 'non_warga')>Non-warga</option>
                  </select>
                </div>
                <div class="col-12 col-md-6 col-lg-3">
                  <label class="form-label" for="fAgama">Agama</label>
                  <select class="form-select" id="fAgama" name="agama">
                    <option value="">Semua</option>
                    @foreach ($referensi['agama'] ?? [] as $v)
                      <option @selected(request('agama') === $v)>{{ $v }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-12 col-md-6 col-lg-3">
                  <label class="form-label" for="fPendidikan">Pendidikan</label>
                  <select class="form-select" id="fPendidikan" name="pendidikan">
                    <option value="">Semua</option>
                    @foreach ($referensi['pendidikan'] ?? [] as $v)
                      <option @selected(request('pendidikan') === $v)>{{ $v }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-12 col-md-6 col-lg-3">
                  <label class="form-label" for="fPekerjaan">Pekerjaan</label>
                  <select class="form-select" id="fPekerjaan" name="pekerjaan">
                    <option value="">Semua</option>
                    @foreach ($referensi['pekerjaan'] ?? [] as $v)
                      <option @selected(request('pekerjaan') === $v)>{{ $v }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-12 col-md-6 col-lg-3">
                  <label class="form-label" for="fKawin">Status Perkawinan</label>
                  <select class="form-select" id="fKawin" name="status_kawin">
                    <option value="">Semua</option>
                    @foreach ($referensi['status_kawin'] ?? [] as $v)
                      <option @selected(request('status_kawin') === $v)>{{ $v }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-12 col-md-6 col-lg-3">
                  <label class="form-label" for="fStatusPend">Status Penduduk</label>
                  <select class="form-select" id="fStatusPend" name="status_penduduk">
                    <option value="">Semua</option>
                    @foreach ($referensi['status_penduduk'] ?? [] as $v)
                      <option @selected(request('status_penduduk') === $v)>{{ $v }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-12 col-md-6 col-lg-3">
                  <label class="form-label" for="fGoldar">Golongan Darah</label>
                  <select class="form-select" id="fGoldar" name="golongan_darah">
                    <option value="">Semua</option>
                    @foreach ($referensi['golongan_darah'] ?? [] as $v)
                      <option @selected(request('golongan_darah') === $v)>{{ $v }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-12 col-md-6 col-lg-3">
                  <label class="form-label" for="fUmur">Kelompok Umur</label>
                  <select class="form-select" id="fUmur" name="kelompok_umur">
                    <option value="">Semua</option>
                    <option value="0-4" @selected(request('kelompok_umur') === '0-4')>Balita (0-4)</option>
                    <option value="5-17" @selected(request('kelompok_umur') === '5-17')>Anak (5-17)</option>
                    <option value="18-59" @selected(request('kelompok_umur') === '18-59')>Dewasa (18-59)</option>
                    <option value="60-200" @selected(request('kelompok_umur') === '60-200')>Lansia (60+)</option>
                  </select>
                </div>
                <div class="col-12 col-md-6 col-lg-3">
                  <label class="form-label" for="fWarga">Kewarganegaraan</label>
                  <select class="form-select" id="fWarga" name="kewarganegaraan">
                    <option value="">Semua</option>
                    @foreach ($referensi['kewarganegaraan'] ?? [] as $v)
                      <option @selected(request('kewarganegaraan') === $v)>{{ $v }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
            </div>

            <!-- Filter actions -->
            <div class="d-flex flex-wrap gap-2 mt-3">
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit">
                <i class="bi bi-search"></i> Terapkan Filter
              </button>
              <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('penduduk.index') }}">
                <i class="bi bi-arrow-counterclockwise"></i> Reset
              </a>
            </div>
          </div>
        </form>

        <!-- ===== TABLE CARD ===== -->
        <div class="card">
          <!-- Toolbar -->
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('penduduk.index') }}" role="search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}"
                       placeholder="Cari nama, NIK, atau No. KK…" aria-label="Cari di tabel" />
              </form>
              <div class="d-flex align-items-center gap-2">
                <span class="text-muted-2 small d-none d-md-inline" id="resultCount">{{ $penduduk->total() }} data</span>
                <a class="btn btn-ghost btn-sm d-inline-flex align-items-center gap-1" href="{{ route('penduduk.index') }}">
                  <i class="bi bi-arrow-clockwise"></i> <span class="d-none d-sm-inline">Muat ulang</span>
                </a>
              </div>
            </div>
          </div>

          <!-- Bulk action bar -->
          <div class="bulk-bar" id="bulkBar">
            <span class="bulk-bar__count"><span id="bulkCount">0</span> penduduk dipilih</span>
            <div class="d-flex gap-2">
              <button class="btn btn-soft btn-sm" type="button" id="bulkExportBtn"><i class="bi bi-download"></i> Ekspor Terpilih</button>
              <button class="btn btn-sm btn-outline-danger" type="button"
                      data-bs-toggle="modal" data-bs-target="#bulkDeleteModal">
                <i class="bi bi-trash"></i> Hapus Terpilih
              </button>
            </div>
          </div>

          <!-- Table -->
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th class="col-check">
                    <input class="form-check-input" type="checkbox" id="checkAll" aria-label="Pilih semua" />
                  </th>
                  <th scope="col">No</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortUrl('nik') }}">NIK <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortUrl('nama') }}">Nama <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">L/P</th>
                  <th scope="col">Tempat, Tgl Lahir</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortUrl('umur') }}">Umur <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Agama</th>
                  <th scope="col">Pendidikan</th>
                  <th scope="col">Pekerjaan</th>
                  <th scope="col">Status Kawin</th>
                  <th scope="col">Alamat</th>
                  <th scope="col">Status</th>
                  <th scope="col" class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody id="pendudukBody">
                @forelse ($penduduk as $p)
                <tr>
                  <td class="col-check"><input class="form-check-input" type="checkbox" name="pilih[]" value="{{ $p->id }}" aria-label="Pilih {{ $p->nama }}" /></td>
                  <td class="text-muted-2">{{ $penduduk->firstItem() + $loop->index }}</td>
                  <td class="mono"><a class="nik-link" href="{{ route('penduduk.show', $p) }}" title="Lihat biodata & e-KTP">{{ $p->nik }}</a></td>
                  <td>
                    <div class="person">
                      @if ($p->foto)
                        <img class="person__avatar" src="{{ asset('storage/'.$p->foto) }}" alt="Foto {{ $p->nama }}" />
                      @else
                        <img class="person__avatar" src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='80' height='80'><defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='%23198754'/><stop offset='1' stop-color='%2334b877'/></linearGradient></defs><rect width='80' height='80' rx='18' fill='url(%23g)'/><text x='50%' y='54%' font-family='Arial' font-size='30' fill='white' text-anchor='middle' dominant-baseline='middle'>{{ $p->inisial }}</text></svg>" alt="Foto {{ $p->nama }}" />
                      @endif
                      <div>
                        <div class="person__name">{{ $p->nama }} @if ($p->shdk === 'Kepala Keluarga' && ! $p->isNonWarga())<span class="badge-soft is-active" title="Kepala Keluarga" style="padding:.1rem .4rem">KK</span>@endif @if ($p->isNonWarga())<span class="badge-soft is-inactive" title="Non-warga (luar desa)" style="padding:.1rem .4rem">Non-warga</span>@endif</div>
                        <div class="person__sub mono">{{ $p->no_kk }}</div>
                      </div>
                    </div>
                  </td>
                  <td>@if ($p->jenis_kelamin)<span class="gender-pill {{ strtolower($p->jenis_kelamin) }}">{{ $p->jenis_kelamin }}</span>@else<span class="text-muted-2">-</span>@endif</td>
                  <td class="text-nowrap">{{ collect([$p->tempat_lahir, $p->tanggal_lahir?->translatedFormat('d M Y')])->filter()->join(', ') ?: '-' }}</td>
                  <td>{{ $p->umur !== null ? $p->umur.' th' : '-' }}</td>
                  <td>{{ $p->agama }}</td>
                  <td>{{ $p->pendidikan_kk }}</td>
                  <td>{{ $p->pekerjaan }}</td>
                  <td>{{ $p->status_kawin }}</td>
                  <td class="text-nowrap">@if ($p->isNonWarga() || ! $p->rt){{ $p->dusun ?? '-' }}@else{{ $p->dusun }} · RT {{ $p->rt }}/RW {{ $p->rw }}@endif</td>
                  <td><span class="badge-soft {{ $badgeStatus[$p->status_dasar] ?? 'is-inactive' }}">{{ ucfirst($p->status_dasar) }}</span></td>
                  <td class="text-end">
                    <div class="dropdown">
                      <button class="btn btn-icon btn-ghost border-0" type="button" data-bs-toggle="dropdown" aria-label="Aksi untuk {{ $p->nama }}">
                        <i class="bi bi-three-dots-vertical"></i>
                      </button>
                      <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('penduduk.show', $p) }}"><i class="bi bi-eye"></i> Rincian</a></li>
                        <li><a class="dropdown-item" href="{{ route('penduduk.edit', $p) }}"><i class="bi bi-pencil"></i> Ubah</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="{{ route('penduduk.show', $p) }}"><i class="bi bi-person-vcard"></i> Cetak Biodata</a></li>
                        @if ($p->keluarga_id)
                        <li><a class="dropdown-item" href="{{ route('kartu-keluarga.show', $p->keluarga_id) }}"><i class="bi bi-house-heart"></i> Kartu Keluarga</a></li>
                        @endif
                        @if (auth()->user()->boleh('surat_cetak', 'tambah'))
                        <li><a class="dropdown-item" href="{{ route('cetak-surat.index', ['penduduk' => $p->id]) }}"><i class="bi bi-envelope-paper"></i> Buat Surat</a></li>
                        @endif
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#deleteModal"
                               data-action="{{ route('penduduk.destroy', $p) }}" data-nama="{{ $p->nama }}"><i class="bi bi-trash"></i> Hapus</a></li>
                      </ul>
                    </div>
                  </td>
                </tr>
                @empty
                <tr>
                  <td colspan="14" class="text-center text-muted-2 py-5">
                    <i class="bi bi-inbox d-block fs-2 mb-2"></i>
                    Tidak ada data yang cocok dengan filter.
                  </td>
                </tr>
                @endforelse
              </tbody>
            </table>
          </div>

          <!-- Pagination footer -->
          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('penduduk.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()">
                @foreach ([10, 15, 25, 50] as $n)
                  <option @selected((int) request('per_page', 15) === $n)>{{ $n }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $penduduk->firstItem() }}–{{ $penduduk->lastItem() }} · {{ $penduduk->total() }} data</span>
            </form>
            <nav aria-label="Navigasi halaman">
              {{ $penduduk->onEachSide(1)->links('pagination::bootstrap-5') }}
            </nav>
          </div>
        </div>

@endsection

@push('modals')
  <!-- MODAL — Konfirmasi Hapus (level body, di luar .app — lihat catatan di layout) -->
  <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;">
            <i class="bi bi-exclamation-triangle"></i>
          </div>
          <h5 class="mb-1" id="deleteLabel">Hapus data penduduk?</h5>
          <p class="text-muted-2 mb-4" id="deleteNama">Data yang dihapus tidak dapat dikembalikan.</p>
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
  <!-- MODAL — Konfirmasi Hapus Massal (terpilih) -->
  <div class="modal fade" id="bulkDeleteModal" tabindex="-1" aria-labelledby="bulkDeleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;">
            <i class="bi bi-exclamation-triangle"></i>
          </div>
          <h5 class="mb-1" id="bulkDeleteLabel">Hapus <span id="bulkDeleteCount">0</span> penduduk terpilih?</h5>
          <p class="text-muted-2 mb-4">Seluruh data yang dipilih akan dihapus dan tidak dapat dikembalikan.</p>
          <form method="post" action="{{ route('penduduk.destroy-terpilih') }}" id="bulkDeleteForm"
                class="d-flex gap-2 justify-content-center">
            @csrf
            @method('DELETE')
            <span id="bulkDeleteIds" hidden></span>
            <button type="button" class="btn btn-ghost px-4" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-danger px-4"><i class="bi bi-trash"></i> Hapus Semua</button>
          </form>
        </div>
      </div>
    </div>
  </div>
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/penduduk.js') }}"></script>
  <script>
    // Arahkan form modal hapus ke route destroy baris yang dipilih
    document.getElementById('deleteModal')?.addEventListener('show.bs.modal', function (ev) {
      var t = ev.relatedTarget;
      if (!t) return;
      document.getElementById('deleteForm').action = t.dataset.action || '#';
      document.getElementById('deleteNama').textContent =
        'Data "' + (t.dataset.nama || '') + '" yang dihapus tidak dapat dikembalikan.';
    });

    // Ekspor Terpilih → unduh Excel berisi baris yang dicentang saja
    document.getElementById('bulkExportBtn')?.addEventListener('click', function () {
      var ids = Array.from(document.querySelectorAll('#pendudukBody input[name="pilih[]"]:checked'))
        .map(function (c) { return c.value; });
      if (!ids.length) return;
      window.location.href = '{{ route('penduduk.ekspor.excel') }}?ids=' + ids.join(',');
    });

    // Hapus massal: kumpulkan id baris tercentang ke form modal saat modal dibuka
    document.getElementById('bulkDeleteModal')?.addEventListener('show.bs.modal', function () {
      var dipilih = document.querySelectorAll('#pendudukBody input[name="pilih[]"]:checked');
      var wadah = document.getElementById('bulkDeleteIds');
      wadah.innerHTML = '';
      dipilih.forEach(function (c) {
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'ids[]';
        input.value = c.value;
        wadah.appendChild(input);
      });
      document.getElementById('bulkDeleteCount').textContent = dipilih.length;
      document.querySelector('#bulkDeleteForm button[type="submit"]').disabled = dipilih.length === 0;
    });
  </script>
@endpush
