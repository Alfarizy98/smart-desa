@extends('layouts.app')

@section('title', ($dokumen->exists ? 'Ubah' : 'Tambah') . ' Dokumen JDIH — ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\JdihDokumen;
  $edit = $dokumen->exists;
  $val = fn (string $f, $d = '') => old($f, $dokumen->getAttribute($f) ?? $d);
  $tgl = fn (string $f) => old($f, $dokumen->getAttribute($f)?->format('Y-m-d') ?? '');
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1 id="pageTitle">{{ $edit ? 'Ubah' : 'Tambah' }} <span>Dokumen JDIH</span></h1>
            <p id="pageSubtitle">Isi metadata produk hukum desa sesuai standar Permenkumham No. 8 Tahun 2019.</p>
          </div>
          <a href="{{ $edit ? route('jdih.show', $dokumen) : route('jdih.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        @if ($errors->any())
          <div class="alert alert-danger" role="alert">
            <strong><i class="bi bi-exclamation-triangle-fill"></i> Periksa kembali isian Anda:</strong>
            <ul class="mb-0 mt-1">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
          </div>
        @endif

        <form id="dataForm" method="post" enctype="multipart/form-data" novalidate
              data-mode="{{ $edit ? 'edit' : 'create' }}" data-entity="Dokumen JDIH" data-title-html="JDIH"
              action="{{ $edit ? route('jdih.update', $dokumen) : route('jdih.store') }}">
          @csrf
          @if ($edit) @method('PUT') @endif

          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-utama" data-nav class="active"><i class="bi bi-file-earmark-text"></i> Informasi Utama</a>
              <a href="#sec-penetapan" data-nav><i class="bi bi-calendar-check"></i> Penetapan &amp; T.E.U.</a>
              <a href="#sec-klasifikasi" data-nav><i class="bi bi-tags"></i> Klasifikasi &amp; Abstrak</a>
              <a href="#sec-berkas" data-nav><i class="bi bi-file-earmark-pdf"></i> Status &amp; Berkas PDF</a>
            </nav>

            <div>
              {{-- 1. Informasi Utama --}}
              <section class="card form-section mb-3" id="sec-utama">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-file-earmark-text"></i></span>
                  <div class="form-section__meta">
                    <strong>Informasi Utama Dokumen</strong>
                    <small>Tipe dokumen, bentuk/jenis peraturan, nomor, tahun, dan judul lengkap</small>
                  </div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-6">
                      <label class="form-label req" for="fmTipe">Tipe Dokumen</label>
                      <select class="form-select {{ $err('tipe_dokumen') }}" id="fmTipe" name="tipe_dokumen" required>
                        @foreach (JdihDokumen::TIPE_DOKUMEN as $t)
                          <option @selected($val('tipe_dokumen', 'Peraturan Perundang-undangan') === $t)>{{ $t }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="tipe_dokumen" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label req" for="fmJenis">Jenis / Bentuk Peraturan</label>
                      <select class="form-select {{ $err('jenis') }}" id="fmJenis" name="jenis" required>
                        @foreach (JdihDokumen::JENIS as $j)
                          <option @selected($val('jenis') === $j)>{{ $j }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="jenis" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmNomor">Nomor Peraturan</label>
                      <input type="text" class="form-control mono {{ $err('nomor') }}" id="fmNomor" name="nomor" value="{{ $val('nomor') }}" maxlength="60" placeholder="mis. 01 Tahun 2026" required />
                      <x-ferr for="nomor" pesan="Nomor peraturan wajib diisi." />
                    </div>
                    <div class="col-md-3">
                      <label class="form-label req" for="fmTahun">Tahun Terbit</label>
                      <input type="number" class="form-control mono {{ $err('tahun') }}" id="fmTahun" name="tahun" value="{{ $val('tahun', now()->year) }}" min="1945" max="{{ now()->year + 2 }}" required />
                      <x-ferr for="tahun" pesan="Tahun valid wajib diisi." />
                    </div>
                    <div class="col-md-5">
                      <label class="form-label" for="fmBahasa">Bahasa</label>
                      <input type="text" class="form-control {{ $err('bahasa') }}" id="fmBahasa" name="bahasa" value="{{ $val('bahasa', 'Bahasa Indonesia') }}" maxlength="40" />
                      <x-ferr for="bahasa" />
                    </div>
                    <div class="col-12">
                      <label class="form-label req" for="fmJudul">Judul Lengkap Produk Hukum</label>
                      <input type="text" class="form-control {{ $err('judul') }}" id="fmJudul" name="judul" value="{{ $val('judul') }}" maxlength="255" placeholder="mis. Anggaran Pendapatan dan Belanja Desa (APBDes) Tahun Anggaran 2026" required />
                      <x-ferr for="judul" pesan="Judul dokumen wajib diisi." />
                    </div>
                  </div>
                </div>
              </section>

              {{-- 2. Penetapan & T.E.U. --}}
              <section class="card form-section mb-3" id="sec-penetapan">
                <div class="card-header">
                  <span class="form-section__icon tint-blue"><i class="bi bi-calendar-check"></i></span>
                  <div class="form-section__meta">
                    <strong>Penetapan, Pengundangan &amp; T.E.U.</strong>
                    <small>Tanda Pengenal/Pemrakarsa, waktu &amp; tempat penetapan, serta sumber Lembaran/Berita Desa</small>
                  </div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-6">
                      <label class="form-label" for="fmTeu">T.E.U. Badan / Pemrakarsa</label>
                      <input type="text" class="form-control {{ $err('teu_badan') }}" id="fmTeu" name="teu_badan" value="{{ $val('teu_badan') }}" maxlength="150" placeholder="mis. Pemerintah Desa Sukamaju" />
                      <x-ferr for="teu_badan" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmTempat">Tempat Penetapan</label>
                      <input type="text" class="form-control {{ $err('tempat_penetapan') }}" id="fmTempat" name="tempat_penetapan" value="{{ $val('tempat_penetapan') }}" maxlength="100" placeholder="mis. Sukamaju" />
                      <x-ferr for="tempat_penetapan" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmTglTetap">Tanggal Penetapan</label>
                      <input type="date" class="form-control {{ $err('tanggal_penetapan') }}" id="fmTglTetap" name="tanggal_penetapan" value="{{ $tgl('tanggal_penetapan') }}" />
                      <x-ferr for="tanggal_penetapan" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmTglUndang">Tanggal Pengundangan</label>
                      <input type="date" class="form-control {{ $err('tanggal_pengundangan') }}" id="fmTglUndang" name="tanggal_pengundangan" value="{{ $tgl('tanggal_pengundangan') }}" />
                      <x-ferr for="tanggal_pengundangan" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmSumber">Sumber (Lembaran / Berita Desa)</label>
                      <input type="text" class="form-control {{ $err('sumber') }}" id="fmSumber" name="sumber" value="{{ $val('sumber') }}" maxlength="150" placeholder="mis. Lembaran Desa Th. 2026 No. 1" />
                      <x-ferr for="sumber" />
                    </div>
                  </div>
                </div>
              </section>

              {{-- 3. Klasifikasi & Abstrak --}}
              <section class="card form-section mb-3" id="sec-klasifikasi">
                <div class="card-header">
                  <span class="form-section__icon tint-amber"><i class="bi bi-tags"></i></span>
                  <div class="form-section__meta">
                    <strong>Klasifikasi, Subjek &amp; Abstrak</strong>
                    <small>Bidang hukum, kata kunci indeks, ringkasan pokok pikiran, dan catatan keberlakuan</small>
                  </div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-5">
                      <label class="form-label" for="fmBidang">Bidang Hukum</label>
                      <select class="form-select {{ $err('bidang_hukum') }}" id="fmBidang" name="bidang_hukum">
                        <option value="">- Pilih Bidang Hukum -</option>
                        @foreach (JdihDokumen::BIDANG_HUKUM as $b)
                          <option @selected($val('bidang_hukum') === $b)>{{ $b }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="bidang_hukum" />
                    </div>
                    <div class="col-md-7">
                      <label class="form-label" for="fmSubjek">Subjek / Kata Kunci</label>
                      <input type="text" class="form-control {{ $err('subjek') }}" id="fmSubjek" name="subjek" value="{{ $val('subjek') }}" maxlength="255" placeholder="mis. PEMERINTAHAN DESA, APBDes, ASET DESA" />
                      <x-ferr for="subjek" />
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="fmAbstrak">Abstrak / Materi Pokok</label>
                      <textarea class="form-control {{ $err('abstrak') }}" id="fmAbstrak" name="abstrak" rows="4" maxlength="5000" placeholder="Tuliskan ringkasan atau pokok pikiran yang diatur dalam produk hukum ini…">{{ $val('abstrak') }}</textarea>
                      <x-ferr for="abstrak" />
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="fmCatatan">Catatan Status / Relasi Peraturan</label>
                      <textarea class="form-control {{ $err('catatan') }}" id="fmCatatan" name="catatan" rows="2" maxlength="2000" placeholder="mis. Mencabut Peraturan Desa Nomor 02 Tahun 2022 tentang…">{{ $val('catatan') }}</textarea>
                      <x-ferr for="catatan" />
                    </div>
                  </div>
                </div>
              </section>

              {{-- 4. Status & Lampiran PDF --}}
              <section class="card form-section mb-3" id="sec-berkas">
                <div class="card-header">
                  <span class="form-section__icon tint-purple"><i class="bi bi-file-earmark-pdf"></i></span>
                  <div class="form-section__meta">
                    <strong>Status Hukum &amp; Lampiran Berkas Digital</strong>
                    <small>Keberlakuan dokumen, visibilitas, dan unggahan naskah PDF resmi</small>
                  </div>
                </div>
                <div class="card-body">
                  <div class="row g-3 mb-3">
                    <div class="col-md-6">
                      <label class="form-label req" for="fmStatusHukum">Status Hukum (Keberlakuan)</label>
                      <select class="form-select {{ $err('status_hukum') }}" id="fmStatusHukum" name="status_hukum" required>
                        @foreach (array_keys(JdihDokumen::STATUS_HUKUM) as $st)
                          <option @selected($val('status_hukum', 'Berlaku') === $st)>{{ $st }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="status_hukum" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label req d-block">Status Publikasi</label>
                      <div class="segmented" role="radiogroup" aria-label="Status publikasi">
                        <input type="radio" name="status_publikasi" id="fmPubTerbit" value="Terbit" @checked($val('status_publikasi', 'Terbit') === 'Terbit') />
                        <label for="fmPubTerbit"><i class="bi bi-globe2"></i> Terbit</label>
                        <input type="radio" name="status_publikasi" id="fmPubDraf" value="Draf" @checked($val('status_publikasi', 'Terbit') === 'Draf') />
                        <label for="fmPubDraf"><i class="bi bi-file-earmark"></i> Draf</label>
                      </div>
                    </div>
                  </div>

                  <div class="mb-2">
                    <label class="form-label d-block" for="fmPdf">Lampiran Naskah Digital (PDF)</label>
                    <input type="hidden" id="fmFileMedia" name="file_media" value="{{ old('file_media') }}" />
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                      @if (auth()->user()?->can('artikel.lihat'))
                        <button type="button" class="btn btn-soft btn-sm d-inline-flex align-items-center gap-2" id="btnPilihPdfMedia"
                                data-pilih-media data-jenis="pdf" data-folder="PDF" data-input="#fmFileMedia">
                          <i class="bi bi-file-earmark-pdf text-danger"></i> Pilih PDF dari Media &amp; Library
                        </button>
                        <span class="text-muted-2 small">atau unggah langsung:</span>
                      @endif
                    </div>
                    <input type="file" class="form-control {{ $err('file_pdf') }}" id="fmPdf" name="file_pdf" accept="application/pdf,.pdf" />
                    <div class="form-hint mt-1"><i class="bi bi-info-circle"></i> Format PDF, ukuran maksimal 2 MB. Bisa dipilih langsung dari <strong>Media &amp; Library</strong> atau unggah berkas baru.</div>
                    <x-ferr for="file_pdf" />
                    <x-ferr for="file_media" />
                  </div>

                  <div class="alert alert-success d-none align-items-center justify-content-between gap-2 mt-2 mb-0" id="pdfMediaTerpilih">
                    <div class="d-flex align-items-center gap-2">
                      <i class="bi bi-file-earmark-pdf-fill text-danger fs-5"></i>
                      <span class="small">Dipilih dari Media &amp; Library: <strong id="pdfMediaNama">-</strong></span>
                    </div>
                    <button type="button" class="btn btn-ghost btn-sm" id="btnBatalPdfMedia"><i class="bi bi-x-lg"></i> Batal</button>
                  </div>

                  @if ($dokumen->file_pdf)
                    <div class="alert alert-light border d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 mb-0">
                      <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-pdf-fill text-danger fs-4"></i>
                        <div>
                          <div class="fw-semibold small">{{ $dokumen->file_nama_asli ?: basename($dokumen->file_pdf) }}</div>
                          <small class="text-muted-2">{{ $dokumen->file_ukuran_teks ?: 'PDF tersimpan' }}</small>
                        </div>
                      </div>
                      <div class="d-flex align-items-center gap-3">
                        <a href="{{ route('jdih.unduh', ['jdih' => $dokumen, 'stream' => 1]) }}" target="_blank" rel="noopener" class="btn btn-soft btn-sm"><i class="bi bi-eye"></i> Lihat PDF</a>
                        <div class="form-check mb-0">
                          <input class="form-check-input" type="checkbox" id="fmHapusFile" name="hapus_file" value="1" @checked(old('hapus_file')) />
                          <label class="form-check-label small text-danger" for="fmHapusFile">Hapus berkas</label>
                        </div>
                      </div>
                    </div>
                  @endif
                </div>
              </section>

              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2">
                  <a href="{{ $edit ? route('jdih.show', $dokumen) : route('jdih.index') }}" class="btn btn-ghost">Batal</a>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> <span id="submitText">{{ $edit ? 'Perbarui Dokumen' : 'Simpan Dokumen JDIH' }}</span></button>
                </div>
              </div>
            </div>
          </div>
        </form>
@endsection

@push('modals')
  @if (auth()->user()?->can('artikel.lihat'))
    @include('media._pemilih')
  @endif
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/form-ux.js') }}"></script>
  @if (auth()->user()?->can('artikel.lihat'))
    <script src="{{ asset('assets/js/media-pemilih.js') }}"></script>
  @endif
  <script @nonce>
    document.addEventListener("DOMContentLoaded", function () {
      var btn = document.getElementById("btnPilihPdfMedia");
      var inpMedia = document.getElementById("fmFileMedia");
      var inpFile = document.getElementById("fmPdf");
      var box = document.getElementById("pdfMediaTerpilih");
      var namaEl = document.getElementById("pdfMediaNama");
      var batal = document.getElementById("btnBatalPdfMedia");

      if (btn) {
        btn.addEventListener("media:dipilih", function (ev) {
          var item = ev.detail || {};
          if (inpFile) inpFile.value = "";
          if (namaEl) namaEl.textContent = (item.judul || item.nama_file || "PDF") + (item.ukuran ? " (" + item.ukuran + ")" : "");
          if (box) { box.classList.remove("d-none"); box.classList.add("d-flex"); }
          var hapus = document.getElementById("fmHapusFile");
          if (hapus) hapus.checked = false;
        });
      }
      if (batal) {
        batal.addEventListener("click", function () {
          if (inpMedia) inpMedia.value = "";
          if (box) { box.classList.add("d-none"); box.classList.remove("d-flex"); }
        });
      }
      if (inpFile) {
        inpFile.addEventListener("change", function () {
          if (inpFile.files && inpFile.files.length) {
            if (inpMedia) inpMedia.value = "";
            if (box) { box.classList.add("d-none"); box.classList.remove("d-flex"); }
          }
        });
      }
    });
  </script>
@endpush
