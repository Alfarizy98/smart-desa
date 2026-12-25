@extends('layouts.app')

@section('title', 'Media & Library — Smart Desa')

@php
  use App\Models\Media;
  $bolehTambah = auth()->user()?->can('artikel.tambah');
  $bolehUbah = auth()->user()?->can('artikel.ubah');
  $bolehHapus = auth()->user()?->can('artikel.hapus');
  $folderAktif = request('folder');
  $ikonFolder = ['Gambar' => 'bi-image', 'PDF' => 'bi-file-earmark-pdf'];
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Media <span>&amp; Library</span></h1>
            <p>Pustaka gambar &amp; dokumen PDF desa. Berkas di sini dapat dipakai ulang untuk artikel, halaman statis, hero web, dan dokumen JDIH.</p>
          </div>
          @if ($bolehTambah)
            <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="collapse" data-bs-target="#unggahPanel" aria-expanded="{{ $errors->hasAny(['berkas', 'berkas.*', 'folder']) ? 'true' : 'false' }}" aria-controls="unggahPanel"><i class="bi bi-cloud-arrow-up"></i> Unggah Berkas</button>
          @endif
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <div class="row g-3 mb-4">
          <div class="col-12 col-md-4">
            <a class="stat-chip text-reset text-decoration-none" href="{{ route('media.index') }}">
              <span class="stat-chip__icon tint-green"><i class="bi bi-collection-fill"></i></span>
              <div><div class="stat-chip__value">{{ number_format($stats['total'], 0, ',', '.') }}</div><div class="stat-chip__label">Total Berkas · {{ $stats['ukuran'] }}</div></div>
            </a>
          </div>
          @foreach (Media::FOLDER as $i => $f)
            <div class="col-6 col-md-4">
              <a class="stat-chip text-reset text-decoration-none" href="{{ route('media.index', ['folder' => $f]) }}" title="Tampilkan folder {{ $f }}">
                <span class="stat-chip__icon {{ ['tint-blue', 'tint-rose'][$i % 2] }}"><i class="bi {{ $ikonFolder[$f] ?? 'bi-folder2' }}"></i></span>
                <div><div class="stat-chip__value">{{ $stats['per_folder'][$f] ?? 0 }}</div><div class="stat-chip__label">Folder {{ $f }}</div></div>
              </a>
            </div>
          @endforeach
        </div>

        @if ($bolehTambah)
          {{-- Satu form untuk gambar & PDF: tarik-lepas / pilih banyak berkas → antrean (media.js) --}}
          <div class="collapse {{ $errors->hasAny(['berkas', 'berkas.*', 'folder']) ? 'show' : '' }} mb-4" id="unggahPanel">
            <form class="card" id="unggahForm" method="post" action="{{ route('media.store') }}" enctype="multipart/form-data" data-maks-total="{{ ini_parse_quantity(ini_get('post_max_size') ?: '0') }}" novalidate>
              @csrf
              <div class="card-body">
                <label class="media-drop" id="mediaDrop" for="mdBerkas">
                  <i class="bi bi-cloud-arrow-up"></i>
                  <strong>Tarik &amp; lepas gambar atau PDF ke sini</strong>
                  <span>atau klik untuk memilih · JPG, PNG, WEBP, GIF maks. 4 MB · PDF maks. 2 MB · hingga 20 berkas</span>
                  <input type="file" id="mdBerkas" name="berkas[]" accept="image/jpeg,image/png,image/webp,image/gif,application/pdf,.pdf" multiple class="visually-hidden" />
                </label>
                <div class="media-antre" id="mediaAntre" hidden></div>
                <div id="mdJudul"></div>
                <div class="text-danger small mt-2" id="mdTotal" role="alert" hidden></div>
                <div class="form-hint mt-2" id="mdHint" hidden><i class="bi bi-magic"></i> Klik <i class="bi bi-crop"></i> pada gambar untuk crop, filter, watermark &amp; kompresi sebelum diunggah. Judul PDF bisa diketik langsung di bawah ikonnya. Folder Otomatis: gambar ke Gambar, PDF ke PDF.</div>
                @if ($errors->hasAny(['berkas', 'berkas.*']))
                  <div class="text-danger small mt-2">{{ collect($errors->get('berkas'))->merge(collect($errors->getMessages())->filter(fn ($v, $k) => str_starts_with($k, 'berkas.'))->flatten())->first() }}</div>
                @endif
                <div class="d-flex flex-wrap align-items-end gap-3 mt-3">
                  <div>
                    <label class="form-label req" for="mdFolder">Simpan ke folder</label>
                    <select class="form-select" id="mdFolder" name="folder" style="min-width:200px">
                      <option value="{{ Media::FOLDER_OTOMATIS }}">Otomatis</option>
                      @foreach (Media::FOLDER as $f)
                        <option @selected(old('folder') === $f)>{{ $f }}</option>
                      @endforeach
                    </select>
                  </div>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2" id="mdKirim" disabled><i class="bi bi-upload"></i> Unggah <span id="mdJumlah"></span></button>
                </div>
              </div>
            </form>
          </div>
        @endif

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('media.index') }}" role="search">
                @if ($folderAktif)<input type="hidden" name="folder" value="{{ $folderAktif }}" />@endif
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari judul atau nama file…" aria-label="Cari media" />
              </form>
              <div class="segmented flex-wrap" role="group" aria-label="Filter folder">
                @foreach (['' => 'Semua'] + array_combine(Media::FOLDER, Media::FOLDER) as $nilai => $label)
                  <a href="{{ route('media.index', array_filter(['folder' => $nilai, 'q' => request('q')])) }}" class="btn btn-sm {{ (string) $folderAktif === (string) $nilai ? 'btn-primary' : 'btn-ghost' }}">{{ $label }}</a>
                @endforeach
              </div>
            </div>
          </div>

          @if ($bolehHapus)
            <div class="bulk-bar" id="bulkBar">
              <span class="bulk-bar__count"><span id="bulkCount">0</span> gambar dipilih</span>
              <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-ghost btn-sm" type="button" id="bulkBatal">Batal pilih</button>
                <button class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1" type="button" id="bulkHapus"><i class="bi bi-trash"></i> Hapus Terpilih</button>
              </div>
            </div>
          @endif

          <div class="card-body">
            @if ($media->isEmpty())
              <div class="empty-state">
                <i class="bi bi-collection-fill"></i>
                <p>{{ request()->hasAny(['q', 'folder', 'jenis']) ? 'Tidak ada berkas yang cocok.' : 'Belum ada berkas. Klik "Unggah Berkas" untuk menambahkan.' }}</p>
              </div>
            @else
              <div class="media-grid" id="mediaGrid">
                @foreach ($media as $m)
                  @php
                    $detail = $m->untukPemilih() + [
                        'alt_asli' => $m->alt, 'mime' => $m->mime, 'oleh' => $m->user?->name ?? '—',
                        'action' => route('media.update', $m), 'hapus' => route('media.destroy', $m),
                    ];
                  @endphp
                  <div class="media-item">
                    @if ($bolehHapus)
                      <input class="form-check-input media-item__cek" type="checkbox" name="pilih[]" value="{{ $m->id }}" form="bulkHapusForm" aria-label="Pilih {{ $m->judul }}" />
                    @endif
                    <button type="button" class="media-item__buka" data-bs-toggle="modal" data-bs-target="#detailModal" data-media="{{ json_encode($detail) }}" aria-label="Rincian {{ $m->judul }}">
                      @if ($m->isPdf())
                        <span class="media-item__img d-flex flex-column align-items-center justify-content-center bg-light text-danger">
                          <i class="bi bi-file-earmark-pdf-fill" style="font-size:2.6rem;" aria-hidden="true"></i>
                          <span class="badge text-bg-danger mt-1">PDF</span>
                        </span>
                      @else
                        <span class="media-item__img"><img src="{{ $m->url }}" alt="{{ $m->alt ?: $m->judul }}" loading="lazy" /></span>
                      @endif
                      <span class="media-item__info">
                        <strong title="{{ $m->judul }}">{{ $m->judul }}</strong>
                        <small>{{ $m->folder }} · {{ $m->ukuran_label }}@if ($m->dimensi) · {{ $m->dimensi }} @elseif ($m->isPdf()) · PDF @endif</small>
                      </span>
                    </button>
                  </div>
                @endforeach
              </div>
            @endif
          </div>

          @if ($media->hasPages())
            <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
              <span class="text-muted-2 small">Menampilkan {{ $media->firstItem() }}–{{ $media->lastItem() }} dari {{ $media->total() }} gambar</span>
              {{ $media->onEachSide(1)->links('pagination::bootstrap-5') }}
            </div>
          @endif
        </div>

        <form id="bulkHapusForm" method="post" action="{{ route('media.destroy-terpilih') }}" class="d-none">@csrf @method('DELETE')</form>
@endsection

@push('modals')
  <div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
      <div class="modal-content">
        <div class="modal-header" data-ganti="{{ route('media.ganti-gambar', '__ID__') }}" id="dtHeader" data-csrf="{{ csrf_token() }}">
          <h5 class="modal-title d-flex align-items-center gap-2" id="detailLabel"><i class="bi bi-image text-success"></i> Rincian Media</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="row g-4">
            <div class="col-lg-7">
              <div class="media-pratinjau">
                <img id="dtGambar" src="" alt="" />
                <div id="dtPdfBox" class="text-center p-5 d-none">
                  <i class="bi bi-file-earmark-pdf-fill text-danger" style="font-size:4.5rem;"></i>
                  <div class="fw-semibold mt-2" id="dtPdfNama">-</div>
                  <a id="dtPdfLihat" href="#" target="_blank" rel="noopener" class="btn btn-outline-danger btn-sm mt-3"><i class="bi bi-eye me-1"></i> Buka PDF di Tab Baru</a>
                </div>
              </div>
            </div>
            <div class="col-lg-5">
              <form id="detailForm" method="post" action="#" novalidate>
                @csrf @method('PUT')
                <div class="mb-3">
                  <label class="form-label req" for="dtJudul">Judul</label>
                  <input type="text" class="form-control" id="dtJudul" name="judul" maxlength="150" required @disabled(! $bolehUbah) />
                  <div class="invalid-feedback">Judul wajib diisi.</div>
                </div>
                <div class="mb-3">
                  <label class="form-label" for="dtAlt">Teks Alternatif</label>
                  <input type="text" class="form-control" id="dtAlt" name="alt" maxlength="200" placeholder="Deskripsi singkat isi gambar" @disabled(! $bolehUbah) />
                  <div class="form-hint">Dibaca pembaca layar & mesin pencari.</div>
                </div>
                <div class="mb-3">
                  <label class="form-label req" for="dtFolder">Folder</label>
                  <select class="form-select" id="dtFolder" name="folder" @disabled(! $bolehUbah)>
                    @foreach (Media::FOLDER as $f)<option>{{ $f }}</option>@endforeach
                  </select>
                </div>
                <div class="mb-3">
                  <label class="form-label" for="dtUrl">URL Gambar</label>
                  <div class="input-group">
                    <input type="text" class="form-control mono" id="dtUrl" readonly />
                    <button class="btn btn-ghost" type="button" id="dtSalin"><i class="bi bi-clipboard"></i> Salin</button>
                  </div>
                </div>
                <dl class="media-meta">
                  <dt>Nama file</dt><dd id="dtNama">-</dd>
                  <dt>Tipe</dt><dd id="dtMime">-</dd>
                  <dt>Ukuran</dt><dd id="dtUkuran">-</dd>
                  <dt>Dimensi</dt><dd id="dtDimensi">-</dd>
                  <dt>Diunggah</dt><dd id="dtTanggal">-</dd>
                </dl>
              </form>
            </div>
          </div>
        </div>
        <div class="modal-footer justify-content-between">
          <div>
            @if ($bolehHapus)
              <form method="post" action="#" id="dtHapusForm" class="d-inline">@csrf @method('DELETE')
                <button type="submit" class="btn btn-outline-danger d-inline-flex align-items-center gap-1"><i class="bi bi-trash"></i> Hapus Permanen</button>
              </form>
            @endif
          </div>
          <div class="d-flex gap-2">
            @if ($bolehUbah)
              <button type="button" class="btn btn-soft" id="dtEdit"><i class="bi bi-crop"></i> Edit Gambar</button>
            @endif
            <a class="btn btn-ghost" id="dtBuka" href="#" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Buka</a>
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Tutup</button>
            @if ($bolehUbah)
              <button type="submit" form="detailForm" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
            @endif
          </div>
        </div>
      </div>
    </div>
  </div>
@endpush

@push('modals')
  @include('media._editor')
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/media-editor.js') }}"></script>
  <script src="{{ asset('assets/js/media.js') }}"></script>
@endpush
