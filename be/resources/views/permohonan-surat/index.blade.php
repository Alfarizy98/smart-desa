@extends('layouts.app')

@section('title', 'Smart Desa — Permohonan Surat')

@use('App\Models\PermohonanSurat', 'PS')

@php
  $sortUrl = fn (string $kolom, string $awal = 'asc') => request()->fullUrlWithQuery([
      'sort' => $kolom,
      'dir' => request('sort') === $kolom ? (request('dir', $awal) === 'asc' ? 'desc' : 'asc') : $awal,
      'page' => null,
  ]);
@endphp

@section('content')

        <!-- Header -->
        <div class="page-head">
          <div>
            <h1>Permohonan <span>Surat</span></h1>
            <p>Kelola permohonan surat yang diajukan warga, dari pemeriksaan hingga surat diambil.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('cetak-surat.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2">
              <i class="bi bi-file-earmark-plus"></i> Cetak Surat Manual
            </a>
            <a href="{{ route('permohonan-surat.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2">
              <i class="bi bi-plus-lg"></i> Tambah Permohonan
            </a>
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        <!-- ===== MINI STATS (klik = filter status) ===== -->
        <div class="row g-3 mb-4">
          @foreach (PS::TAMPILAN as $status => [$pill, $ikon, $label, $tint])
            <div class="col-6 col-md-4 col-lg-2">
              <a class="stat-chip text-reset text-decoration-none" href="{{ route('permohonan-surat.index', ['status' => $status]) }}" title="Tampilkan {{ $status }}">
                <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                <div>
                  <div class="stat-chip__value">{{ $stats[$status] }}</div>
                  <div class="stat-chip__label">{{ $label }}</div>
                </div>
              </a>
            </div>
          @endforeach
        </div>

        <!-- ===== FILTER PANEL ===== -->
        <form class="card filter-panel mb-3" method="get" action="{{ route('permohonan-surat.index') }}">
          <div class="card-header">
            <h2 class="card-title"><i class="bi bi-funnel-fill text-success me-1"></i> Filter Data</h2>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="fStatus">Pilih Status</label>
                <select class="form-select" id="fStatus" name="status">
                  <option value="">Pilih Status</option>
                  @foreach (PS::STATUS as $s)
                    <option @selected(request('status') === $s)>{{ $s }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit">
                <i class="bi bi-search"></i> Terapkan Filter
              </button>
              <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('permohonan-surat.index') }}">
                <i class="bi bi-arrow-counterclockwise"></i> Reset
              </a>
            </div>
          </div>
        </form>

        <!-- ===== TABLE CARD ===== -->
        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('permohonan-surat.index') }}" role="search">
                @foreach (request()->except(['q', 'page']) as $k => $nilai)
                  <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
                @endforeach
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}"
                       placeholder="Cari nama, NIK, atau jenis surat…" aria-label="Cari di tabel" />
              </form>
              <div class="d-flex align-items-center gap-2">
                <span class="text-muted-2 small d-none d-md-inline">{{ $permohonan->total() }} permohonan</span>
                <a class="btn btn-ghost btn-sm d-inline-flex align-items-center gap-1" href="{{ route('permohonan-surat.index') }}">
                  <i class="bi bi-arrow-clockwise"></i> <span class="d-none d-sm-inline">Muat ulang</span>
                </a>
              </div>
            </div>
          </div>

          {{-- Status = pil aksi berwarna (.status-pill): yang bisa diklik membawa ke
               langkah berikutnya; pil statis hanya menampilkan status. Aksi lain
               (ubah, belum lengkap, batalkan, hapus) ada di menu ⋮. --}}
          <div class="table-wrap">
            <table class="table align-middle mb-0" id="permohonanTable">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Aksi</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortUrl('no_antrean') }}">No Antrean <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortUrl('nik') }}">NIK <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortUrl('nama_penduduk') }}">Nama Penduduk <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">No HP Aktif</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortUrl('jenis_surat') }}">Jenis Surat <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Keterangan</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortUrl('tanggal_kirim', 'desc') }}">Tanggal Kirim <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                </tr>
              </thead>
              <tbody id="permohonanBody">
                @forelse ($permohonan as $p)
                  @php
                    [$pill, $ikon] = PS::TAMPILAN[$p->status];
                    $bisaCetak = $p->jenisSurat?->aktif && $p->jenisSurat?->template_html;
                    $urlPdf = $p->surat ? route('permohonan-surat.pdf', $p) : '';
                    $dataBaris = ['action' => route('permohonan-surat.status', $p), 'nama' => $p->nama_pemohon, 'antrean' => $p->no_antrean ?? '—'];
                  @endphp
                <tr>
                  <td class="text-muted-2">{{ $permohonan->firstItem() + $loop->index }}</td>
                  <td class="text-nowrap">
                    <div class="d-inline-flex align-items-center gap-1">
                      @if ($p->status === PS::DIPERIKSA && $bisaCetak)
                        <a href="{{ route('cetak-surat.form', [$p->jenis_surat_id, 'permohonan' => $p->id]) }}" class="status-pill {{ $pill }}" title="Proses: cetak surat untuk permohonan ini">
                          <i class="bi {{ $ikon }}"></i> {{ $p->status }}
                        </a>
                      @elseif ($p->status === PS::MENUNGGU_TTD)
                        <button type="button" class="status-pill {{ $pill }}" data-bs-toggle="modal" data-bs-target="#tandatanganModal"
                                data-pdf="{{ $urlPdf }}" data-action="{{ $dataBaris['action'] }}" data-nama="{{ $p->nama_pemohon }}">
                          <i class="bi {{ $ikon }}"></i> {{ $p->status }}
                        </button>
                      @elseif ($p->status === PS::SIAP_DIAMBIL)
                        <button type="button" class="status-pill {{ $pill }}" data-bs-toggle="modal" data-bs-target="#selesaikanModal"
                                data-action="{{ $dataBaris['action'] }}" data-nama="{{ $p->nama_pemohon }}">
                          <i class="bi {{ $ikon }}"></i> {{ $p->status }}
                        </button>
                      @else
                        <span class="status-pill {{ $pill }} is-static"
                              title="{{ $p->status === PS::DIPERIKSA ? 'Template jenis surat ini belum tersedia — cetak belum bisa diproses' : $p->catatan }}">
                          <i class="bi {{ $ikon }}"></i> {{ $p->status }}
                        </span>
                      @endif

                      @if (PS::TRANSISI[$p->status] || $p->bisaDiubah())
                        <div class="dropdown">
                          <button class="btn btn-icon btn-ghost border-0" type="button" data-bs-toggle="dropdown" aria-label="Aksi lain untuk {{ $p->nama_pemohon }}">
                            <i class="bi bi-three-dots-vertical"></i>
                          </button>
                          <ul class="dropdown-menu">
                            @if ($p->bisaDiubah())
                              <li><a class="dropdown-item" href="{{ route('permohonan-surat.edit', $p) }}"><i class="bi bi-pencil"></i> Ubah</a></li>
                            @endif
                            @if ($p->bisaKe(PS::DIPERIKSA))
                              <li><form method="post" action="{{ $dataBaris['action'] }}">@csrf @method('PUT')
                                <input type="hidden" name="status" value="{{ PS::DIPERIKSA }}" />
                                <button type="submit" class="dropdown-item"><i class="bi bi-search"></i> Berkas lengkap, periksa lagi</button></form></li>
                            @endif
                            @if ($p->bisaKe(PS::BELUM_LENGKAP))
                              <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#catatanModal"
                                     data-action="{{ $dataBaris['action'] }}" data-nama="{{ $p->nama_pemohon }}" data-status="{{ PS::BELUM_LENGKAP }}">
                                <i class="bi bi-exclamation-circle"></i> Tandai Belum Lengkap</a></li>
                            @endif
                            @if ($p->surat_id)
                              <li><a class="dropdown-item" href="{{ route('surat.show', $p->surat_id) }}"><i class="bi bi-file-earmark-text"></i> Lihat Surat</a></li>
                            @endif
                            @if ($p->status === PS::SIAP_DIAMBIL && $urlPdf)
                              <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#tandatanganModal"
                                     data-pdf="{{ $urlPdf }}" data-nama="{{ $p->nama_pemohon }}">
                                <i class="bi bi-upload"></i> {{ $p->surat->file_pdf ? 'Ganti PDF surat' : 'Unggah PDF surat' }}</a></li>
                            @endif
                            @if ($p->bisaKe(PS::DIBATALKAN))
                              <li><hr class="dropdown-divider"></li>
                              <li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#catatanModal"
                                     data-action="{{ $dataBaris['action'] }}" data-nama="{{ $p->nama_pemohon }}" data-status="{{ PS::DIBATALKAN }}">
                                <i class="bi bi-x-circle"></i> Batalkan</a></li>
                            @endif
                            @if ($p->bisaDiubah() || $p->status === PS::DIBATALKAN)
                              <li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#deleteModal"
                                     data-action="{{ route('permohonan-surat.destroy', $p) }}" data-nama="{{ $p->no_antrean ?? '' }} a.n. {{ $p->nama_pemohon }}">
                                <i class="bi bi-trash"></i> Hapus</a></li>
                            @endif
                          </ul>
                        </div>
                      @endif
                    </div>
                  </td>
                  <td>{!! $p->no_antrean ? '<span class="mono">'.e($p->no_antrean).'</span>' : '<span class="text-soft">-</span>' !!}
                    @if ($p->sumber === PS::ONLINE)<div><span class="badge-soft is-info" title="Diajukan warga lewat situs web">Online</span></div>@endif</td>
                  <td class="mono">{{ $p->nik_pemohon ?? '—' }}</td>
                  <td class="fw-semibold">{{ $p->nama_pemohon }}</td>
                  <td class="mono">{{ $p->no_hp ?? '—' }}</td>
                  <td>{{ $p->nama_surat }}</td>
                  <td class="text-muted-2">
                    {{ $p->keperluan }}
                    @if ($p->keterangan)<div class="small">Keterangan: {{ $p->keterangan }}</div>@endif
                    @if ($p->lampiran->isNotEmpty())
                      <div class="small mt-1">Lampiran warga:
                        @foreach ($p->lampiran as $l)
                          <a href="{{ route('permohonan-surat.lampiran', [$p, $l->id]) }}" target="_blank" rel="noopener" class="d-inline-flex align-items-center gap-1 me-2"><i class="bi {{ str_starts_with($l->mime, 'image/') ? 'bi-file-earmark-image' : 'bi-file-earmark-pdf' }}"></i>{{ $l->nama }}</a>
                        @endforeach
                      </div>
                    @endif
                    @foreach ($p->isian ?? [] as $kode => $nilai)<div class="small">{{ ucfirst(str_replace('_', ' ', $kode)) }}: {{ $nilai }}</div>@endforeach
                    @if ($p->catatan && $p->status === PS::BELUM_LENGKAP)
                      <div class="text-danger small mt-1"><i class="bi bi-info-circle"></i> {{ $p->catatan }}</div>
                    @elseif ($p->catatan)
                      <div class="text-muted-2 small mt-1 fst-italic">{{ $p->catatan }}</div>
                    @endif
                    @if ($p->surat)
                      <div class="small mt-1"><i class="bi bi-file-earmark-text"></i> <a href="{{ route('surat.show', $p->surat) }}" class="mono">{{ $p->surat->no_surat }}</a>@if ($p->bisaDiunduh()) <span class="badge-soft is-active">Bisa diunduh warga</span>@endif</div>
                    @endif
                  </td>
                  <td class="text-nowrap text-muted-2">{{ $p->tanggal_kirim->translatedFormat('d M Y H:i') }}</td>
                </tr>
                @empty
                <tr><td colspan="9">
                  <div class="empty-state">
                    <i class="bi bi-inbox"></i>
                    <p>Tidak ada permohonan surat yang cocok dengan filter.</p>
                  </div>
                </td></tr>
                @endforelse
              </tbody>
            </table>
          </div>

          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('permohonan-surat.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()">
                @foreach ([10, 25, 50] as $n)
                  <option @selected((int) request('per_page', 25) === $n)>{{ $n }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $permohonan->firstItem() ?? 0 }}–{{ $permohonan->lastItem() ?? 0 }} · {{ $permohonan->total() }} permohonan</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $permohonan->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('modals')
  <!-- Tandai Sudah Diambil (Siap Diambil → Sudah Diambil) -->
  <div class="modal fade" id="selesaikanModal" tabindex="-1" aria-labelledby="selesaikanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-green mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;">
            <i class="bi bi-check2-circle"></i>
          </div>
          <h5 class="mb-1" id="selesaikanLabel">Tandai Sudah Diambil?</h5>
          <p class="text-muted-2 mb-4" data-pesan="Surat a.n. {nama} dianggap telah dicetak dan diserahkan kepada pemohon.">Surat dianggap telah dicetak dan diserahkan kepada pemohon.</p>
          <form method="post" action="#" class="d-flex gap-2 justify-content-center">
            @csrf @method('PUT')
            <input type="hidden" name="status" value="{{ PS::SUDAH_DIAMBIL }}" />
            <button type="button" class="btn btn-ghost px-4" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check2"></i> Ya, Sudah Diambil</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Surat ditandatangani: unggah PDF (warga mengunduh sendiri) atau diambil di kantor -->
  <div class="modal fade" id="tandatanganModal" tabindex="-1" aria-labelledby="tandatanganLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="tandatanganLabel">Surat sudah ditandatangani</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <form method="post" action="#" enctype="multipart/form-data" id="pdfForm">
            @csrf @method('PUT')
            <label class="form-label req" for="fmPdfTtd">PDF surat bertanda tangan</label>
            <input type="file" class="form-control" id="fmPdfTtd" name="file_pdf" accept="application/pdf,.pdf" required />
            <div class="form-hint" data-pesan="Setelah diunggah, {nama} bisa langsung mengunduhnya dari Layanan Mandiri.">Setelah diunggah, warga bisa langsung mengunduhnya dari Layanan Mandiri.</div>
            <button type="submit" class="btn btn-primary w-100 mt-3"><i class="bi bi-upload"></i> Unggah &amp; Kirim ke Warga</button>
          </form>
          <form method="post" action="#" id="ambilForm" class="mt-3 pt-3 border-top">
            @csrf @method('PUT')
            <input type="hidden" name="status" value="{{ PS::SIAP_DIAMBIL }}" />
            <p class="text-muted-2 small mb-2">Warga tidak memakai Layanan Mandiri?</p>
            <button type="submit" class="btn btn-ghost w-100">Tandai siap diambil di kantor</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Belum Lengkap / Dibatalkan: wajib catatan alasan -->
  <div class="modal fade" id="catatanModal" tabindex="-1" aria-labelledby="catatanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="post" action="#" novalidate id="catatanForm">
          @csrf @method('PUT')
          <input type="hidden" name="status" value="" />
          <div class="modal-header">
            <h5 class="modal-title" id="catatanLabel">Ubah Status Permohonan</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <p class="text-muted-2 small mb-3" id="catatanInfo">—</p>
            <label class="form-label req" for="fmCatatan">Alasan / Catatan untuk Pemohon</label>
            <textarea class="form-control" id="fmCatatan" name="catatan" rows="3" maxlength="255" required
                      placeholder="mis. Surat pengantar RT/RW belum dilampirkan."></textarea>
            <div class="invalid-feedback">Tuliskan alasannya.</div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Hapus Permohonan -->
  <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-exclamation-triangle"></i></div>
          <h5 class="mb-1" id="deleteLabel">Hapus Permohonan?</h5>
          <p class="text-muted-2 mb-4" id="deleteNama">Permohonan akan dihapus permanen.</p>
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
  <script src="{{ asset('assets/js/surat-permohonan.js') }}?v={{ filemtime(public_path('assets/js/surat-permohonan.js')) }}"></script>
@endpush
