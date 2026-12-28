@extends('layouts.app')

@section('title', 'Smart Desa — Arsip Layanan Surat')

@php
  $desa = \App\Models\IdentitasDesa::ambil();
  $sortUrl = fn (string $kolom, string $awal = 'asc') => request()->fullUrlWithQuery([
      'sort' => $kolom,
      'dir' => request('sort') === $kolom ? (request('dir', $awal) === 'asc' ? 'desc' : 'asc') : $awal,
      'page' => null,
  ]);
  $maksJenis = max(1, (int) $perJenis->max());
  $periode = collect([
      request('bulan') ? (\App\Models\Surat::BULAN[(int) request('bulan')] ?? null) : null,
      request('tahun') ?: null,
  ])->filter()->implode(' ') ?: 'semua periode';
@endphp

@section('content')

        <!-- Header -->
        <div class="page-head">
          <div>
            <h1>Arsip <span>Layanan Surat</span></h1>
            <p>Riwayat seluruh surat yang telah diterbitkan {{ $desa->sebutan_desa }} {{ $desa->nama_desa }}.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-ghost d-inline-flex align-items-center gap-2" type="button"
                    data-bs-toggle="modal" data-bs-target="#statistikModal">
              <i class="bi bi-pie-chart"></i> Statistik Surat
            </button>
            <div class="dropdown">
              <button class="btn btn-ghost d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                <i class="bi bi-download"></i> Ekspor <i class="bi bi-chevron-down small"></i>
              </button>
              <ul class="dropdown-menu dropdown-menu-end">
                {{-- Mengikuti filter yang sedang aktif (query string diteruskan) --}}
                <li><a class="dropdown-item" href="{{ route('surat.ekspor.excel', request()->except('page')) }}"><i class="bi bi-file-earmark-excel text-success"></i> Excel (.xlsx)</a></li>
                <li><a class="dropdown-item" href="{{ route('surat.ekspor.pdf', request()->except('page')) }}"><i class="bi bi-file-earmark-pdf text-danger"></i> PDF</a></li>
                <li><a class="dropdown-item" href="{{ route('surat.ekspor.pdf', array_merge(request()->except('page'), ['stream' => 1])) }}" target="_blank" rel="noopener"><i class="bi bi-printer"></i> Cetak Daftar</a></li>
              </ul>
            </div>
            <a href="{{ route('cetak-surat.index') }}" class="btn btn-primary d-inline-flex align-items-center gap-2">
              <i class="bi bi-file-earmark-plus"></i> Rekam Surat Perorangan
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
              <span class="stat-chip__icon tint-green"><i class="bi bi-archive-fill"></i></span>
              <div>
                <div class="stat-chip__value">{{ $stats['total'] }}</div>
                <div class="stat-chip__label">Total Arsip</div>
              </div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-blue"><i class="bi bi-calendar-check"></i></span>
              <div>
                <div class="stat-chip__value">{{ $stats['bulan_ini'] }}</div>
                <div class="stat-chip__label">Bulan Ini</div>
              </div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-amber"><i class="bi bi-person-badge"></i></span>
              <div>
                <div class="stat-chip__value">{{ $stats['warga'] }}</div>
                <div class="stat-chip__label">Warga Desa</div>
              </div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-purple"><i class="bi bi-person-vcard"></i></span>
              <div>
                <div class="stat-chip__value">{{ $stats['non_warga'] }}</div>
                <div class="stat-chip__label">Non-warga</div>
              </div>
            </div>
          </div>
        </div>

        <!-- ===== FILTER PANEL ===== -->
        <form class="card filter-panel mb-3" method="get" action="{{ route('surat.index') }}">
          <div class="card-header">
            <h2 class="card-title"><i class="bi bi-funnel-fill text-success me-1"></i> Filter Data</h2>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-6 col-md-3">
                <label class="form-label" for="fTahun">Pilih Tahun</label>
                <select class="form-select" id="fTahun" name="tahun">
                  <option value="">Semua Tahun</option>
                  @foreach ($tahunList as $th)
                    <option value="{{ $th }}" @selected((int) request('tahun') === $th)>{{ $th }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-3">
                <label class="form-label" for="fBulan">Pilih Bulan</label>
                <select class="form-select" id="fBulan" name="bulan">
                  <option value="">Semua Bulan</option>
                  @foreach (\App\Models\Surat::BULAN as $no => $nama)
                    <option value="{{ $no }}" @selected((int) request('bulan') === $no)>{{ $nama }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-12 col-md-3">
                <label class="form-label" for="fJenis">Pilih Jenis Surat</label>
                <select class="form-select" id="fJenis" name="jenis_surat">
                  <option value="">Semua Jenis</option>
                  @foreach ($jenisList as $j)
                    <option @selected(request('jenis_surat') === $j)>{{ $j }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-12 col-md-3">
                <label class="form-label" for="fDusun">Pilih Dusun</label>
                <select class="form-select" id="fDusun" name="dusun">
                  <option value="">Semua Dusun</option>
                  @foreach ($dusunList as $d)
                    <option @selected(request('dusun') === $d)>{{ $d }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit">
                <i class="bi bi-search"></i> Terapkan Filter
              </button>
              <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('surat.index') }}">
                <i class="bi bi-arrow-counterclockwise"></i> Bersihkan
              </a>
            </div>
          </div>
        </form>

        <!-- ===== TABLE CARD ===== -->
        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('surat.index') }}" role="search">
                @foreach (request()->except(['q', 'page']) as $k => $nilai)
                  <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
                @endforeach
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}"
                       placeholder="Cari nama, kode surat, atau NIK…" aria-label="Cari di tabel" />
              </form>
              <div class="d-flex align-items-center gap-2">
                <span class="text-muted-2 small d-none d-md-inline">{{ $surat->total() }} arsip surat</span>
                <a class="btn btn-ghost btn-sm d-inline-flex align-items-center gap-1" href="{{ route('surat.index') }}">
                  <i class="bi bi-arrow-clockwise"></i> <span class="d-none d-sm-inline">Muat ulang</span>
                </a>
              </div>
            </div>
          </div>

          <div class="table-wrap">
            <table class="table align-middle mb-0" id="arsipTable">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Aksi</th>
                  <th scope="col">Kode Surat</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortUrl('no_urut') }}">No Urut <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Jenis Surat</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortUrl('nama_penduduk') }}">Nama Penduduk <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Dusun</th>
                  <th scope="col">Keterangan</th>
                  <th scope="col">Ditandatangani Oleh</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortUrl('tanggal', 'desc') }}">Tanggal <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">User</th>
                  <th scope="col">Status</th>
                </tr>
              </thead>
              <tbody id="arsipBody">
                @forelse ($surat as $s)
                  @php
                    $bisaPdf = $s->isi_html || $s->file_pdf;
                    $nonWarga = $s->isNonWarga();
                  @endphp
                <tr>
                  <td class="text-muted-2">{{ $surat->firstItem() + $loop->index }}</td>
                  <td class="text-nowrap">
                    <div class="row-actions">
                      @if ($bisaPdf)
                        <button type="button" class="btn btn-ghost" title="Preview PDF Surat" aria-label="Preview PDF surat {{ $s->nama_pemohon }}"
                                data-bs-toggle="modal" data-bs-target="#pdfPreviewModal"
                                data-src="{{ route('surat.pdf', [$s, 'inline' => 1]) }}" data-unduh="{{ route('surat.pdf', $s) }}"
                                data-judul="{{ $s->nama_surat }} — {{ $s->nama_pemohon }}"><i class="bi bi-eye text-info"></i></button>
                      @endif
                      <a href="{{ route('surat.show', $s) }}" class="btn btn-ghost" title="Cetak Ulang" aria-label="Cetak ulang surat {{ $s->nama_pemohon }}"><i class="bi bi-printer text-success"></i></a>
                      <button type="button" class="btn btn-ghost" title="Upload PDF Surat" aria-label="Upload PDF surat {{ $s->nama_pemohon }}"
                              data-bs-toggle="modal" data-bs-target="#uploadPdfModal"
                              data-action="{{ route('surat.pdf.unggah', $s) }}" data-nama="{{ $s->nama_pemohon }}"
                              data-jenis="{{ $s->nama_surat }}" data-nomor="{{ $s->no_surat ?? '—' }}"><i class="bi bi-cloud-upload text-warning"></i></button>
                      @if ($bisaPdf)
                        <a href="{{ route('surat.pdf', $s) }}" class="btn btn-ghost" title="Unduh PDF{{ $s->file_pdf ? ' (bertanda tangan)' : '' }}" aria-label="Unduh PDF surat {{ $s->nama_pemohon }}"><i class="bi bi-file-earmark-pdf text-purple"></i></a>
                      @endif
                      <button type="button" class="btn btn-ghost" title="Hapus" aria-label="Hapus surat {{ $s->nama_pemohon }}"
                              data-bs-toggle="modal" data-bs-target="#deleteModal"
                              data-action="{{ route('surat.destroy', $s) }}" data-nama="{{ $s->no_surat ?? $s->nama_surat }} a.n. {{ $s->nama_pemohon }}"><i class="bi bi-trash text-danger"></i></button>
                    </div>
                  </td>
                  <td class="mono">{{ $s->kode_surat ?? '—' }}</td>
                  <td class="mono">{{ $s->nomor_urut ?? '—' }}</td>
                  <td>{{ $s->nama_surat }}</td>
                  @if ($nonWarga)
                    <td class="text-nowrap">
                      <span class="badge-soft is-inactive" style="padding:.1rem .4rem">Non-warga</span>
                      <div class="fw-semibold">{{ $s->nama_pemohon }}</div>
                      @if ($s->nik_pemohon)<div class="text-muted-2 small mono">NIK: {{ $s->nik_pemohon }}</div>@endif
                    </td>
                    <td><span class="text-soft">-</span></td>
                  @else
                    <td class="fw-semibold text-nowrap">{{ $s->nama_pemohon }}</td>
                    <td class="text-nowrap">{!! $s->penduduk?->dusun ? e($s->penduduk->dusun) : '<span class="text-soft">-</span>' !!}</td>
                  @endif
                  <td>{!! $s->keperluan ? '<span class="text-muted-2">'.e($s->keperluan).'</span>' : '<span class="text-soft">-</span>' !!}</td>
                  <td class="text-nowrap">{{ $s->penandatangan ?? $s->jabatan_penandatangan ?? '—' }}</td>
                  <td class="text-nowrap text-muted-2">{{ $s->tanggal->translatedFormat('d M Y') }}</td>
                  <td class="text-nowrap">{{ $s->user?->name ?? '—' }}</td>
                  <td>
                    <span class="badge-soft {{ \App\Models\Surat::BADGE_STATUS[$s->status] ?? 'is-inactive' }}">{{ $s->status }}</span>
                    @if ($s->ber_tte)<i class="bi bi-qr-code text-success ms-1" title="Ditandatangani elektronik (TTE)"></i>
                    @elseif ($s->file_pdf)<i class="bi bi-patch-check-fill text-success ms-1" title="PDF bertanda tangan sudah diunggah"></i>@endif
                  </td>
                </tr>
                @empty
                <tr><td colspan="12">
                  <div class="empty-state">
                    <i class="bi bi-archive"></i>
                    <p>Tidak ada arsip surat yang cocok dengan filter.</p>
                  </div>
                </td></tr>
                @endforelse
              </tbody>
            </table>
          </div>

          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('surat.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()">
                @foreach ([10, 25, 50] as $n)
                  <option @selected((int) request('per_page', 25) === $n)>{{ $n }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $surat->firstItem() ?? 0 }}–{{ $surat->lastItem() ?? 0 }} · {{ $surat->total() }} arsip surat</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $surat->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('modals')
  <!-- Preview PDF Surat: PDF generate (dompdf) atau PDF bertanda tangan yang diunggah -->
  <div class="modal fade" id="pdfPreviewModal" tabindex="-1" aria-labelledby="pdfPreviewLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title d-flex align-items-center gap-2" id="pdfPreviewLabel">
            <i class="bi bi-file-earmark-pdf text-success"></i> <span id="pdfPreviewJudul">Preview PDF Surat</span>
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body p-0">
          <div class="pdf-viewer">
            <iframe id="pdfPreviewFrame" title="Preview PDF surat" src="about:blank"
                    style="display:block;width:100%;height:70vh;border:0;background:#525659;"></iframe>
          </div>
        </div>
        <div class="modal-footer">
          <a href="#" class="btn btn-soft" id="pdfPreviewUnduh"><i class="bi bi-download"></i> Unduh PDF</a>
          <button type="button" class="btn btn-ghost" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Tutup</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Upload PDF Surat (menggantikan PDF sebelumnya) -->
  <div class="modal fade" id="uploadPdfModal" tabindex="-1" aria-labelledby="uploadPdfLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title d-flex align-items-center gap-2" id="uploadPdfLabel">
            <i class="bi bi-cloud-upload text-success"></i> Upload PDF Surat
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <form method="post" action="#" enctype="multipart/form-data" novalidate id="uploadPdfForm">
          @csrf
          <div class="modal-body">
            <div class="table-wrap mb-3">
              <table class="table table-def align-middle mb-0">
                <tbody>
                  <tr><th scope="row">Nama Penduduk</th><td class="sep">:</td><td data-field="nama">—</td></tr>
                  <tr><th scope="row">Jenis Surat</th><td class="sep">:</td><td data-field="jenis">—</td></tr>
                  <tr><th scope="row">Nomor Surat</th><td class="sep">:</td><td class="mono" data-field="nomor">—</td></tr>
                </tbody>
              </table>
            </div>

            <label class="form-label req" for="uploadPdfDisplay">Pilih File PDF</label>
            <div class="input-group">
              <input type="text" class="form-control" id="uploadPdfDisplay"
                     placeholder="Pilih File PDF" readonly required />
              <button type="button" class="btn btn-soft" id="btnBrowsePdf">
                <i class="bi bi-search"></i> Browse
              </button>
            </div>
            <input type="file" id="uploadPdfInput" name="file_pdf" accept="application/pdf" class="d-none" />
            <div class="invalid-feedback d-block d-none" id="uploadPdfError">Pilih berkas PDF terlebih dahulu.</div>
            <div class="form-hint mt-2">
              Format file PDF. Maksimal 2 MB. File yang diupload akan menggantikan file sebelumnya.
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Batal</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Statistik Surat Keluar (per jenis, mengikuti filter aktif) -->
  <div class="modal fade" id="statistikModal" tabindex="-1" aria-labelledby="statistikLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title d-flex align-items-center gap-2" id="statistikLabel">
            <i class="bi bi-pie-chart text-success"></i> Statistik Surat Keluar
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <p class="text-muted-2 small mb-3">Jumlah surat diterbitkan per jenis &middot; {{ $periode }}</p>
          @if ($perJenis->isEmpty())
            <div class="empty-state"><i class="bi bi-bar-chart"></i><p>Belum ada surat pada periode ini.</p></div>
          @else
            <div class="bar-chart" role="img" aria-label="Statistik surat keluar per jenis surat, {{ $periode }}">
              @foreach ($perJenis->take(8) as $nama => $jumlah)
                <div class="bar-chart__col">
                  <div class="bar-chart__bar" style="height:{{ round($jumlah / $maksJenis * 100) }}%" title="{{ $nama }}: {{ $jumlah }}"></div>
                  <div class="bar-chart__label" title="{{ $nama }}">{{ \Illuminate\Support\Str::limit(preg_replace('/^(Surat\s+)?(Keterangan|Pengantar)\s+/i', '', $nama), 16) }} ({{ $jumlah }})</div>
                </div>
              @endforeach
            </div>
            @if ($perJenis->count() > 8)
              <p class="text-muted-2 small text-center mt-3 mb-0">+{{ $perJenis->count() - 8 }} jenis surat lainnya ({{ $perJenis->slice(8)->sum() }} surat)</p>
            @endif
          @endif
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Konfirmasi Hapus Arsip -->
  <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;">
            <i class="bi bi-exclamation-triangle"></i>
          </div>
          <h5 class="mb-1" id="deleteLabel">Hapus Arsip Surat?</h5>
          <p class="text-muted-2 mb-4" id="deleteNama">Surat akan dihapus permanen dari arsip dan tidak dapat dikembalikan.</p>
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
  <script src="{{ asset('assets/js/surat.js') }}?v={{ filemtime(public_path('assets/js/surat.js')) }}"></script>
@endpush
