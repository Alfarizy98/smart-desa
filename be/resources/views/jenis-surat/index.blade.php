@extends('layouts.app')

@section('title', 'Pengaturan Surat — Smart Desa')

@php
  // Modal yang dibuka ulang setelah error validasi server (isian dipertahankan)
  $modalError = $errors->any() ? old('_modal') : null;
  $sortLink = fn (string $kolom) => request()->fullUrlWithQuery([
      'sort' => $kolom,
      'dir' => request('sort') === $kolom && request('dir') !== 'desc' ? 'desc' : 'asc',
  ]);
@endphp

@section('content')

        <div class="page-head">
          <div>
            <h1>Pengaturan <span>Surat</span></h1>
            <p>Kelola jenis dan template surat yang dilayani {{ $identitasDesa->sebutan_desa }} {{ $identitasDesa->nama_desa }}.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('kategori-surat.index') }}">
              <i class="bi bi-folder2-open"></i> Kategori Surat
            </a>
            <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('persyaratan-surat.index') }}">
              <i class="bi bi-file-earmark-check"></i> Persyaratan
            </a>
            <a class="btn btn-soft d-inline-flex align-items-center gap-2" href="{{ route('pengaturan-surat.edit') }}">
              <i class="bi bi-gear"></i> Pengaturan
            </a>
            <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="button"
                    data-bs-toggle="modal" data-bs-target="#addSuratModal">
              <i class="bi bi-plus-lg"></i> Tambah Surat
            </button>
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
              <span class="stat-chip__icon tint-green"><i class="bi bi-envelope-paper-fill"></i></span>
              <div><div class="stat-chip__value">{{ $stats['total'] }}</div><div class="stat-chip__label">Jenis Surat</div></div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-blue"><i class="bi bi-check-circle-fill"></i></span>
              <div><div class="stat-chip__value">{{ $stats['aktif'] }}</div><div class="stat-chip__label">Aktif</div></div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-amber"><i class="bi bi-slash-circle"></i></span>
              <div><div class="stat-chip__value">{{ $stats['nonaktif'] }}</div><div class="stat-chip__label">Nonaktif</div></div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-purple"><i class="bi bi-star-fill"></i></span>
              <div><div class="stat-chip__value">{{ $stats['favorit'] }}</div><div class="stat-chip__label">Favorit</div></div>
            </div>
          </div>
        </div>

        <!-- ===== FILTER PANEL ===== -->
        <form class="card filter-panel mb-3" method="get" action="{{ route('jenis-surat.index') }}">
          <div class="card-header">
            <h2 class="card-title"><i class="bi bi-funnel-fill text-success me-1"></i> Filter Data</h2>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="fKategori">Kategori</label>
                <select class="form-select" id="fKategori" name="kategori">
                  <option value="">Semua Kategori</option>
                  @foreach ($kategoriList as $k)
                    <option value="{{ $k->id }}" @selected((string) request('kategori') === (string) $k->id)>{{ $k->nama }}</option>
                  @endforeach
                  <option value="kosong" @selected(request('kategori') === 'kosong')>Tanpa Kategori</option>
                </select>
              </div>
              <div class="col-6 col-md-4 col-lg-3">
                <label class="form-label" for="fStatus">Status</label>
                <select class="form-select" id="fStatus" name="status">
                  <option value="">Semua</option>
                  @foreach (['Aktif', 'Nonaktif'] as $s)
                    <option @selected(request('status') === $s)>{{ $s }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-4 col-lg-3">
                <label class="form-label" for="fSumber">Sumber Template</label>
                <select class="form-select" id="fSumber" name="sumber">
                  <option value="">Semua</option>
                  @foreach (['Sistem', 'Kustom'] as $s)
                    <option @selected(request('sumber') === $s)>{{ $s }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit"><i class="bi bi-search"></i> Terapkan Filter</button>
              <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('jenis-surat.index') }}"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
            </div>
          </div>
        </form>

        <!-- ===== TABLE CARD ===== -->
        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('jenis-surat.index') }}" role="search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nama surat atau kode…" aria-label="Cari di tabel" />
              </form>
              <div class="d-flex align-items-center gap-2">
                <span class="text-muted-2 small d-none d-md-inline">{{ $jenis->total() }} jenis surat</span>
                <a class="btn btn-ghost btn-sm d-inline-flex align-items-center gap-1" href="{{ route('jenis-surat.index') }}"><i class="bi bi-arrow-clockwise"></i> <span class="d-none d-sm-inline">Muat ulang</span></a>
              </div>
            </div>
          </div>

          <!-- Bulk action bar: id terpilih disalin ke form oleh surat-pengaturan.js -->
          <div class="bulk-bar" id="bulkBar">
            <span class="bulk-bar__count"><span id="bulkCount">0</span> surat dipilih</span>
            <div class="d-flex flex-wrap gap-2">
              <form method="post" action="{{ route('jenis-surat.nonaktif-terpilih') }}" class="js-bulk-form" data-confirm="Nonaktifkan jenis surat terpilih?">
                @csrf @method('PUT')
                <button class="btn btn-soft btn-sm d-inline-flex align-items-center gap-1" type="submit"><i class="bi bi-slash-circle"></i> Nonaktifkan Terpilih</button>
              </form>
              <form method="post" action="{{ route('jenis-surat.destroy-terpilih') }}" class="js-bulk-form" data-confirm="Hapus jenis surat terpilih?" data-danger>
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1" type="submit"><i class="bi bi-trash"></i> Hapus Terpilih</button>
              </form>
            </div>
          </div>

          <div class="table-wrap">
            <table class="table align-middle mb-0" id="suratJenisTable">
              <thead>
                <tr>
                  <th class="col-check"><input class="form-check-input" type="checkbox" id="checkAll" aria-label="Pilih semua" /></th>
                  <th scope="col">No</th>
                  <th scope="col">Aksi</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('nama') }}">Nama Surat <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Kategori</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('kode_klasifikasi') }}">Kode / Klasifikasi <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Lampiran</th>
                  <th scope="col">Sumber</th>
                  <th scope="col">Status</th>
                </tr>
              </thead>
              <tbody id="suratJenisBody">
                @forelse ($jenis as $s)
                  <tr>
                    <td class="col-check"><input class="form-check-input" type="checkbox" name="ids[]" value="{{ $s->id }}" aria-label="Pilih {{ $s->nama }}" /></td>
                    <td class="text-muted-2">{{ $jenis->firstItem() + $loop->index }}</td>
                    <td class="text-nowrap">
                      <div class="row-actions">
                        @if ($s->isSistem())
                          <a class="btn btn-ghost" href="{{ route('jenis-surat.template', $s) }}" title="Lihat template" aria-label="Lihat template {{ $s->nama }}"><i class="bi bi-eye text-info"></i></a>
                        @else
                          <button class="btn btn-ghost" type="button" title="Ubah" aria-label="Ubah {{ $s->nama }}"
                                  data-bs-toggle="modal" data-bs-target="#editSuratModal"
                                  data-action="{{ route('jenis-surat.update', $s) }}"
                                  data-jenis="{{ json_encode(['id' => $s->id, 'nama' => $s->nama, 'kode_klasifikasi' => $s->kode_klasifikasi, 'kategori_surat_id' => $s->kategori_surat_id, 'masa_berlaku' => $s->masa_berlaku ?? '-', 'lampiran' => $s->lampiran_teks, 'status' => $s->aktif ? 'Aktif' : 'Nonaktif', 'boleh_non_warga' => $s->boleh_non_warga]) }}"><i class="bi bi-pencil text-warning"></i></button>
                          <a class="btn btn-ghost" href="{{ route('jenis-surat.template', $s) }}" title="Ubah template" aria-label="Ubah template {{ $s->nama }}"><i class="bi bi-file-earmark-code text-primary"></i></a>
                        @endif
                        <button class="btn btn-ghost" type="button" title="Estimasi &amp; biaya" aria-label="Estimasi dan biaya {{ $s->nama }}"
                                data-bs-toggle="modal" data-bs-target="#layananModal" data-action="{{ route('jenis-surat.layanan', $s) }}"
                                data-nama="{{ $s->nama }}" data-estimasi="{{ $s->estimasi }}" data-biaya="{{ $s->biaya ?: '' }}"><i class="bi bi-clock-history text-info"></i></button>
                        <form method="post" action="{{ route('jenis-surat.duplikat', $s) }}" class="d-inline">
                          @csrf
                          <button class="btn btn-ghost" type="submit" title="Duplikat" aria-label="Duplikat {{ $s->nama }}"><i class="bi bi-copy text-success"></i></button>
                        </form>
                        <form method="post" action="{{ route('jenis-surat.favorit', $s) }}" class="d-inline">
                          @csrf
                          @if ($s->favorit)
                            <button class="btn btn-ghost" type="submit" title="Hapus dari favorit" aria-label="Hapus {{ $s->nama }} dari favorit"><i class="bi bi-star-fill text-warning"></i></button>
                          @else
                            <button class="btn btn-ghost" type="submit" title="Jadikan favorit" aria-label="Jadikan {{ $s->nama }} favorit"><i class="bi bi-star text-soft"></i></button>
                          @endif
                        </form>
                        @unless ($s->isSistem())
                          <button class="btn btn-ghost" type="button" title="Hapus" aria-label="Hapus {{ $s->nama }}"
                                  data-bs-toggle="modal" data-bs-target="#deleteSuratModal"
                                  data-action="{{ route('jenis-surat.destroy', $s) }}" data-nama="{{ $s->nama }}"><i class="bi bi-trash text-danger"></i></button>
                        @endunless
                      </div>
                    </td>
                    <td class="fw-semibold">
                      {{ $s->nama }}
                      @if (! $s->template_html)<span class="badge-soft is-pending ms-1" title="Template belum disusun">Tanpa template</span>@endif
                    </td>
                    <td>
                      @if ($s->kategori)
                        <span class="badge-soft is-info">{{ $s->kategori->nama }}</span>
                      @else
                        <span class="text-soft small">—</span>
                      @endif
                    </td>
                    <td class="mono">{{ $s->kode_klasifikasi }}</td>
                    <td class="text-muted-2 small">{{ $s->lampiran_teks ?: '—' }}</td>
                    <td><span class="badge-soft {{ $s->isSistem() ? 'is-inactive' : 'is-pending' }}">{{ $s->sumber }}</span></td>
                    <td><span class="badge-soft {{ $s->aktif ? 'is-active' : 'is-inactive' }}">{{ $s->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                  </tr>
                @empty
                  <tr><td colspan="9">
                    <div class="empty-state"><i class="bi bi-envelope-paper"></i><p>Tidak ada jenis surat yang cocok dengan filter.</p></div>
                  </td></tr>
                @endforelse
              </tbody>
            </table>
          </div>

          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('jenis-surat.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()">
                @foreach ([10, 15, 25, 50] as $n)
                  <option @selected((int) request('per_page', 15) === $n)>{{ $n }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $jenis->firstItem() ?? 0 }}–{{ $jenis->lastItem() ?? 0 }} · {{ $jenis->total() }} jenis surat</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $jenis->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('modals')
  @foreach (['add' => ['addSuratModal', 'am', 'Tambah Jenis Surat', 'bi-envelope-plus', 'Simpan Surat', route('jenis-surat.store')],
             'edit' => ['editSuratModal', 'em', 'Ubah Jenis Surat', 'bi-pencil', 'Perbarui Surat', old('_id') ? route('jenis-surat.update', old('_id')) : '#']] as $mode => [$mid, $p, $judul, $ikon, $tombol, $aksi])
    @php
      // Isian lama hanya untuk modal yang memicu error
      $o = fn (string $f, $d = '') => $modalError === $mode ? old($f, $d) : $d;
    @endphp
    <div class="modal fade" id="{{ $mid }}" tabindex="-1" aria-labelledby="{{ $mid }}Label" aria-hidden="true"
         @if ($modalError === $mode) data-auto-open @endif>
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title d-flex align-items-center gap-2" id="{{ $mid }}Label"><i class="bi {{ $ikon }} text-success"></i> {{ $judul }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <form method="post" action="{{ $aksi }}" novalidate class="js-jenis-form" data-mode="{{ $mode }}">
            @csrf
            @if ($mode === 'edit') @method('PUT') @endif
            <input type="hidden" name="_modal" value="{{ $mode }}" />
            <input type="hidden" name="_id" value="{{ $o('_id') }}" />
            <div class="modal-body">
              <div class="mb-3">
                <label class="form-label req" for="{{ $p }}Nama">Nama Surat</label>
                <input type="text" class="form-control @if($modalError === $mode) @error('nama') is-invalid @enderror @endif" id="{{ $p }}Nama" name="nama" value="{{ $o('nama') }}"
                       placeholder="mis. Surat Keterangan Domisili" required maxlength="150" />
                <x-ferr for="nama" pesan="Nama surat wajib diisi." />
              </div>
              <div class="mb-3">
                <label class="form-label" for="{{ $p }}Kategori">Kategori Surat</label>
                <select class="form-select" id="{{ $p }}Kategori" name="kategori_surat_id">
                  <option value="">- Tanpa Kategori -</option>
                  @foreach ($kategoriList as $k)
                    <option value="{{ $k->id }}" @selected((string) $o('kategori_surat_id') === (string) $k->id)>{{ $k->nama }}{{ $k->aktif ? '' : ' (Nonaktif)' }}</option>
                  @endforeach
                </select>
                <div class="form-hint">Dipakai untuk mengelompokkan surat di halaman Cetak Surat.</div>
              </div>
              <div class="row g-3 mb-3">
                <div class="col-6">
                  <label class="form-label req" for="{{ $p }}Kode">Kode / Klasifikasi</label>
                  <input type="text" class="form-control mono @if($modalError === $mode) @error('kode_klasifikasi') is-invalid @enderror @endif" id="{{ $p }}Kode" name="kode_klasifikasi" value="{{ $o('kode_klasifikasi') }}"
                         placeholder="mis. S-09" required maxlength="30" />
                  <x-ferr for="kode_klasifikasi" pesan="Kode klasifikasi wajib diisi." />
                </div>
                <div class="col-6">
                  <label class="form-label" for="{{ $p }}Masa">Masa Berlaku</label>
                  <select class="form-select" id="{{ $p }}Masa" name="masa_berlaku" data-search="false">
                    <option value="-">-</option>
                    @foreach ($masaBerlaku as $m)
                      <option @selected($o('masa_berlaku') === $m)>{{ $m }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
              <div class="mb-3">
                <label class="form-label" for="{{ $p }}Lampiran">Lampiran</label>
                <input type="text" class="form-control mono" id="{{ $p }}Lampiran" name="lampiran" value="{{ $o('lampiran') }}"
                       placeholder="mis. F-1.01, F-1.02 (pisahkan dengan koma)" maxlength="255" />
                <div class="form-hint">Kode formulir Dukcapil yang ikut dicetak bersama surat.</div>
              </div>
              <div class="mb-3">
                <label class="form-label req d-block">Status</label>
                <div class="segmented" role="radiogroup" aria-label="Status jenis surat">
                  <input type="radio" name="status" id="{{ $p }}StAktif" value="Aktif" @checked($o('status', 'Aktif') === 'Aktif') />
                  <label for="{{ $p }}StAktif"><i class="bi bi-check-circle"></i> Aktif</label>
                  <input type="radio" name="status" id="{{ $p }}StNonaktif" value="Nonaktif" @checked($o('status') === 'Nonaktif') />
                  <label for="{{ $p }}StNonaktif"><i class="bi bi-slash-circle"></i> Nonaktif</label>
                </div>
                <div class="form-hint">Surat nonaktif tidak muncul di Cetak Surat &amp; layanan mandiri warga.</div>
              </div>
              <div class="form-check form-switch mb-1">
                <input type="hidden" name="boleh_non_warga" value="0" />
                <input class="form-check-input" type="checkbox" role="switch" id="{{ $p }}NonWarga" name="boleh_non_warga" value="1" @checked($o('boleh_non_warga'))>
                <label class="form-check-label" for="{{ $p }}NonWarga">Boleh diajukan <strong>non-warga</strong></label>
                <div class="form-hint">Mis. Domisili/Usaha boleh; SKTM &amp; pengantar KTP hanya untuk warga desa.</div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> {{ $tombol }}</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endforeach

  <!-- Estimasi & biaya di katalog Layanan Mandiri (semua jenis, termasuk Sistem) -->
  <div class="modal fade" id="layananModal" tabindex="-1" aria-labelledby="layananLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form class="modal-content" method="post" id="layananForm">
        @csrf @method('PUT')
        <div class="modal-header">
          <h5 class="modal-title" id="layananLabel">Estimasi &amp; biaya</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <p class="text-muted-2"><strong id="layananNama"></strong>. Tampil di katalog Layanan Mandiri warga.</p>
          <div class="row g-3">
            <div class="col-7"><label class="form-label" for="layananEstimasi">Estimasi proses</label><input type="text" class="form-control" id="layananEstimasi" name="estimasi" maxlength="60" placeholder="mis. 1 hari kerja" /></div>
            <div class="col-5"><label class="form-label" for="layananBiaya">Biaya (Rp)</label><input type="number" class="form-control" id="layananBiaya" name="biaya" min="0" max="10000000" placeholder="0" /></div>
          </div>
          <div class="form-hint">Biaya kosong atau 0 tidak ditampilkan.</div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Konfirmasi Hapus (hanya jenis Kustom) -->
  <div class="modal fade" id="deleteSuratModal" tabindex="-1" aria-labelledby="deleteSuratLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-exclamation-triangle"></i></div>
          <h5 class="mb-1" id="deleteSuratLabel">Hapus Jenis Surat?</h5>
          <p class="text-muted-2 mb-4" id="deleteSuratNama">Template surat akan dihapus. Arsip surat yang sudah diterbitkan tetap tersimpan.</p>
          <form method="post" action="#" id="deleteSuratForm" class="d-flex gap-2 justify-content-center">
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
  <script src="{{ asset('assets/js/surat-pengaturan.js') }}"></script>
  <script>
    document.getElementById('layananModal').addEventListener('show.bs.modal', (e) => {
      const d = e.relatedTarget.dataset;
      document.getElementById('layananForm').action = d.action;
      document.getElementById('layananNama').textContent = d.nama;
      document.getElementById('layananEstimasi').value = d.estimasi;
      document.getElementById('layananBiaya').value = d.biaya;
    });
  </script>
@endpush
