@extends('layouts.app')

@section('title', ($keluarga->exists ? 'Ubah' : 'Tambah').' Kartu Keluarga — Smart Desa')

@php
  $kk = $keluarga;
  $kepala = $kk->exists ? $kk->kepala : null;
  $val = fn (string $f, $d = '') => old($f, $kk->getAttribute($f) ?? $d);
@endphp

@section('content')

        <div class="page-head">
          <div>
            <h1 id="pageTitle">{{ $kk->exists ? 'Ubah' : 'Tambah' }} <span>Kartu Keluarga</span></h1>
            <p id="pageSubtitle">Isi data KK, kepala keluarga, dan anggota sesuai dokumen resmi.</p>
          </div>
          <a href="{{ route('kartu-keluarga.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2">
            <i class="bi bi-arrow-left"></i> Kembali
          </a>
        </div>

        @if ($errors->any())
          <div class="alert alert-danger" role="alert">
            <strong><i class="bi bi-exclamation-triangle-fill"></i> Periksa kembali isian Anda:</strong>
            <ul class="mb-0 mt-1">
              @foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach
            </ul>
          </div>
        @endif

        @if ($kk->exists && $kk->terkunci)
          <div class="alert alert-warning d-flex align-items-start gap-2" role="alert">
            <i class="bi bi-lock-fill mt-1"></i>
            <div>KK ini berstatus <strong>Arsip</strong> dan dikunci. Perubahan hanya bisa disimpan bila <strong>Status</strong> diubah menjadi <strong>Aktif</strong>, dan itu hanya bisa bila masih ada anggota yang hidup.</div>
          </div>
        @endif

        <form id="kkForm" method="post" novalidate
              action="{{ $kk->exists ? route('kartu-keluarga.update', $kk) : route('kartu-keluarga.store') }}">
          @csrf
          @if ($kk->exists) @method('PUT') @endif
          <div class="form-layout">

            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-kk" data-nav class="active"><i class="bi bi-house-heart"></i> Data KK</a>
              <a href="#sec-kepala" data-nav><i class="bi bi-person-badge"></i> Kepala</a>
              <a href="#sec-alamat" data-nav><i class="bi bi-geo-alt"></i> Alamat</a>
              <a href="#sec-anggota" data-nav><i class="bi bi-people"></i> Anggota</a>
            </nav>

            <div class="form-sections">

              <!-- 1. DATA KK -->
              <section class="card form-section mb-3" id="sec-kk">
                <div class="card-header">
                  <span class="form-section__icon tint-amber"><i class="bi bi-house-heart"></i></span>
                  <div class="form-section__meta">
                    <strong>Data Kartu Keluarga</strong>
                    <small>Nomor KK dan status</small>
                  </div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-5">
                      <label class="form-label req" for="fmNoKK">No. Kartu Keluarga</label>
                      <input type="text" class="form-control mono @error('no_kk') is-invalid @enderror" id="fmNoKK" name="no_kk" value="{{ $val('no_kk') }}"
                             placeholder="16 digit angka" inputmode="numeric" maxlength="16" required />
                      <x-ferr for="no_kk" pesan="Nomor KK wajib diisi, 16 digit angka." />
                    </div>
                    <div class="col-md-3">
                      <label class="form-label" for="fmTglTerbit">Tanggal Terbit</label>
                      <x-datepicker id="fmTglTerbit" name="tanggal_terbit"
                                    :value="old('tanggal_terbit', $kk->tanggal_terbit?->format('Y-m-d'))" pesan="Tanggal terbit tidak valid." />
                    </div>
                    <div class="col-md-2">
                      <label class="form-label req" for="fmKelas">Kelas Sosial</label>
                      <select class="form-select @error('kelas_sosial') is-invalid @enderror" id="fmKelas" name="kelas_sosial">
                        @foreach (['Prasejahtera', 'Sejahtera I', 'Sejahtera II', 'Mampu'] as $k)
                          <option @selected($val('kelas_sosial', 'Prasejahtera') === $k)>{{ $k }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="kelas_sosial" pesan="Pilih kelas sosial keluarga." />
                    </div>
                    <div class="col-md-2">
                      <label class="form-label req" for="fmStatus">Status</label>
                      <select class="form-select @error('status') is-invalid @enderror" id="fmStatus" name="status">
                        @foreach (['Aktif', 'Arsip'] as $s)
                          <option @selected($val('status', 'Aktif') === $s)>{{ $s }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="status" pesan="Pilih status kartu keluarga." />
                      <div class="form-text">Otomatis Arsip bila tidak ada anggota yang masih hidup.</div>
                    </div>
                  </div>
                </div>
              </section>

              <!-- 2. KEPALA KELUARGA -->
              <section class="card form-section mb-3" id="sec-kepala">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-person-badge"></i></span>
                  <div class="form-section__meta">
                    <strong>Kepala Keluarga</strong>
                    <small>Penanggung jawab KK (dipilih dari data penduduk)</small>
                  </div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-12">
                      <label class="form-label req" for="fmNikKepala">NIK / Nama Kepala Keluarga</label>
                      @php $kepalaNik = old('nik_kepala', $kepala?->nik); @endphp
                      <select class="form-select js-penduduk-select @error('nik_kepala') is-invalid @enderror" id="fmNikKepala" name="nik_kepala"
                              data-url="{{ route('penduduk.cari') }}" data-exclude-form data-placeholder="Ketik nama atau NIK…" required>
                        <option value=""></option>
                        @if ($kepalaNik)
                          <option value="{{ $kepalaNik }}" selected>{{ $kepala?->nama ? $kepala->nama.' - '.$kepalaNik : $kepalaNik }}</option>
                        @endif
                      </select>
                      <x-ferr for="nik_kepala" pesan="Pilih kepala keluarga dari data penduduk." />
                      <div class="form-hint">Ketik untuk mencari penduduk (autocomplete langsung dari data penduduk).</div>
                    </div>
                  </div>
                </div>
              </section>

              <!-- 3. ALAMAT -->
              <section class="card form-section mb-3" id="sec-alamat">
                <div class="card-header">
                  <span class="form-section__icon tint-blue"><i class="bi bi-geo-alt"></i></span>
                  <div class="form-section__meta">
                    <strong>Alamat &amp; Wilayah</strong>
                    <small>Domisili keluarga</small>
                  </div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-6">
                      <label class="form-label req" for="fmDusun">Dusun</label>
                      <select class="form-select @error('dusun') is-invalid @enderror" id="fmDusun" name="dusun" required>
                        <option value="" @selected(! old('dusun', $kk->dusun)) disabled>- Pilih Dusun -</option>
                        @foreach ($dusunList as $d)
                          <option @selected(old('dusun', $kk->dusun) === $d)>{{ $d }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="dusun" pesan="Silakan pilih dusun." />
                    </div>
                    <div class="col-md-3">
                      <label class="form-label req" for="fmRw">RW</label>
                      <input type="text" class="form-control @error('rw') is-invalid @enderror" id="fmRw" name="rw" value="{{ old('rw', $kk->rw) }}" placeholder="001" maxlength="3" inputmode="numeric" required />
                      <x-ferr for="rw" pesan="Nomor RW wajib diisi." />
                    </div>
                    <div class="col-md-3">
                      <label class="form-label req" for="fmRt">RT</label>
                      <input type="text" class="form-control @error('rt') is-invalid @enderror" id="fmRt" name="rt" value="{{ old('rt', $kk->rt) }}" placeholder="002" maxlength="3" inputmode="numeric" required />
                      <x-ferr for="rt" pesan="Nomor RT wajib diisi." />
                    </div>
                    <div class="col-12">
                      <label class="form-label req" for="fmAlamat">Alamat</label>
                      <textarea class="form-control @error('alamat') is-invalid @enderror" id="fmAlamat" name="alamat" rows="2" placeholder="Jalan, No. rumah, dsb." required>{{ $val('alamat') }}</textarea>
                      <x-ferr for="alamat" pesan="Alamat tempat tinggal wajib diisi." />
                    </div>
                  </div>
                </div>
              </section>

              <!-- 4. ANGGOTA KELUARGA -->
              <section class="card form-section mb-3" id="sec-anggota">
                <div class="card-header">
                  <span class="form-section__icon tint-purple"><i class="bi bi-people"></i></span>
                  <div class="form-section__meta">
                    <strong>Anggota Keluarga</strong>
                    <small>Tambahkan baris untuk tiap anggota (selain kepala)</small>
                  </div>
                </div>
                <div class="card-body">
                  @if ($kk->exists)
                    <div class="alert alert-info d-flex align-items-center gap-2 mb-3" role="alert">
                      <i class="bi bi-info-circle"></i>
                      <span>Kelola anggota lengkap (keluarkan, ganti kepala, pecah KK) dari
                        <a href="{{ route('kartu-keluarga.show', $kk) }}">halaman Rincian KK</a>.
                        Kini KK ini beranggota <strong>{{ $kk->anggota()->count() }} jiwa</strong>.</span>
                    </div>
                  @endif
                  <div class="table-wrap">
                    <table class="table align-middle mb-0" id="anggotaTable">
                      <thead>
                        <tr>
                          <th style="min-width:220px">Penduduk (NIK)</th>
                          <th style="min-width:150px">SHDK</th>
                          <th class="text-end">Aksi</th>
                        </tr>
                      </thead>
                      <tbody id="anggotaBody"></tbody>
                    </table>
                  </div>
                  <button type="button" class="btn btn-soft btn-sm mt-3 d-inline-flex align-items-center gap-1" id="btnAddAnggota">
                    <i class="bi bi-plus-lg"></i> Tambah Anggota
                  </button>
                </div>
              </section>

              <!-- Sticky action bar -->
              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2">
                  <a href="{{ route('kartu-keluarga.index') }}" class="btn btn-ghost">Batal</a>
                  <button type="reset" class="btn btn-ghost d-none d-sm-inline-flex">Reset</button>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2">
                    <i class="bi bi-save"></i> <span id="submitText">{{ $kk->exists ? 'Perbarui KK' : 'Simpan KK' }}</span>
                  </button>
                </div>
              </div>

            </div>
          </div>
        </form>

  <!-- Template baris anggota -->
  <template id="anggotaRowTpl">
    <tr>
      <td>
        <select class="form-select form-select-sm js-penduduk-select" name="anggota[][nik]"
                data-url="{{ route('penduduk.cari') }}" data-exclude-form data-placeholder="Ketik nama atau NIK…">
          <option value=""></option>
        </select>
      </td>
      <td>
        <select class="form-select form-select-sm" name="anggota[][shdk]">
          @foreach (($referensi['shdk'] ?? []) as $s)
            @if ($s !== 'Kepala Keluarga')<option>{{ $s }}</option>@endif
          @endforeach
        </select>
      </td>
      <td class="text-end">
        <button type="button" class="btn btn-icon btn-ghost border-0 text-danger" data-remove-row aria-label="Hapus baris">
          <i class="bi bi-x-circle"></i>
        </button>
      </td>
    </tr>
  </template>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/kartu-keluarga-form.js') }}"></script>
  <script src="{{ asset('assets/js/penduduk-select.js') }}"></script>
@endpush
