@extends('layouts.app')

@section('title', ($p->exists ? 'Ubah' : 'Tambah').' Permohonan Surat — Smart Desa')

@php
  $val = fn (string $f, $d = '') => old($f, $p->getAttribute($f) ?? $d);
@endphp

@section('content')

        <div class="page-head">
          <div>
            <h1 id="pageTitle">{{ $p->exists ? 'Ubah' : 'Tambah' }} <span>Permohonan Surat</span></h1>
            <p id="pageSubtitle">
              @if ($p->exists)
                No. antrean <strong class="mono">{{ $p->no_antrean ?? '—' }}</strong> · dikirim {{ $p->tanggal_kirim->translatedFormat('d M Y H:i') }}
              @else
                Catat permohonan surat yang diajukan warga (datang langsung / telepon / WhatsApp).
              @endif
            </p>
          </div>
          <a href="{{ route('permohonan-surat.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        @if ($errors->any())
          <div class="alert alert-danger" role="alert">
            <strong><i class="bi bi-exclamation-triangle-fill"></i> Periksa kembali isian Anda:</strong>
            <ul class="mb-0 mt-1">@foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
          </div>
        @endif

        <form id="dataForm" method="post" novalidate data-entity="Permohonan Surat" data-title-html="Permohonan Surat"
              action="{{ $p->exists ? route('permohonan-surat.update', $p) : route('permohonan-surat.store') }}">
          @csrf
          @if ($p->exists) @method('PUT') @endif
          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-surat" data-nav class="active"><i class="bi bi-envelope-paper"></i> Data Surat</a>
              <a href="#sec-pemohon" data-nav><i class="bi bi-person"></i> Pemohon</a>
            </nav>
            <div>
              <section class="card form-section mb-3" id="sec-surat">
                <div class="card-header"><span class="form-section__icon tint-green"><i class="bi bi-envelope-paper"></i></span><div class="form-section__meta"><strong>Data Surat</strong><small>Jenis surat yang dimohon</small></div></div>
                <div class="card-body"><div class="row g-3">
                  <div class="col-md-8">
                    <label class="form-label req" for="fmJenis">Jenis Surat</label>
                    <select class="form-select @error('jenis_surat_id') is-invalid @enderror" id="fmJenis" name="jenis_surat_id" required>
                      <option value="" @selected(! $val('jenis_surat_id')) disabled>- Pilih Jenis Surat -</option>
                      @foreach ($jenisList as $j)
                        <option value="{{ $j->id }}" @selected((int) $val('jenis_surat_id') === $j->id)>{{ $j->nama }}{{ $j->boleh_non_warga ? '' : ' (khusus warga)' }}</option>
                      @endforeach
                    </select>
                    <x-ferr for="jenis_surat_id" pesan="Pilih jenis surat." />
                  </div>
                  <div class="col-12" id="syaratBox" hidden>
                    <div class="form-label mb-1">Persyaratan Dokumen</div>
                    <ul class="list-unstyled small mb-0" id="syaratList"></ul>
                    <div class="form-hint">Periksa kelengkapan dokumen pemohon. Bila belum lengkap, tandai permohonan <em>Belum Lengkap</em> dari daftar permohonan.
                      Atur di <a href="{{ route('persyaratan-surat.index') }}">Daftar Persyaratan</a>.</div>
                  </div>
                  <div class="col-12"><label class="form-label req" for="fmKeperluan">Keperluan</label>
                    <input type="text" class="form-control @error('keperluan') is-invalid @enderror" id="fmKeperluan" name="keperluan"
                           value="{{ $val('keperluan') }}" placeholder="Tujuan penggunaan surat" maxlength="255" required />
                    <x-ferr for="keperluan" pesan="Mohon isi keperluan." />
                  </div>
                </div></div>
              </section>
              <section class="card form-section mb-3" id="sec-pemohon">
                <div class="card-header"><span class="form-section__icon tint-blue"><i class="bi bi-person"></i></span><div class="form-section__meta"><strong>Data Pemohon</strong><small>Warga desa atau non-warga</small></div></div>
                <div class="card-body"><div class="row g-3">
                  <div class="col-md-8">
                    <label class="form-label req" for="fmPemohon">Pemohon (NIK / Nama)</label>
                    {{-- Remote autocomplete; value = penduduk.id. Non-warga hanya untuk jenis "boleh non-warga" (dicek server). --}}
                    <select class="form-select js-penduduk-select @error('penduduk_id') is-invalid @enderror" id="fmPemohon" name="penduduk_id" required
                            data-value-field="id" data-url="{{ route('penduduk.cari', ['status_warga' => 'semua', 'tanpa_nik' => 1]) }}"
                            data-placeholder="Cari &amp; pilih penduduk…">
                      <option value=""></option>
                      @if ($pemohon)
                        <option value="{{ $pemohon->id }}" selected>{{ $pemohon->nama }} - {{ $pemohon->nik ?? 'tanpa NIK' }}{{ $pemohon->isNonWarga() ? ' (non-warga)' : '' }}</option>
                      @endif
                    </select>
                    <x-ferr for="penduduk_id" pesan="Pilih pemohon." />
                    <div class="form-hint">Diambil dari data penduduk — ketik untuk mencari nama / NIK. Pemohon non-warga yang belum terdaftar:
                      <a href="{{ route('penduduk.create') }}" target="_blank" rel="noopener">tambahkan dulu sebagai penduduk non-warga</a>.</div>
                  </div>
                  <div class="col-md-4"><label class="form-label" for="fmHp">No HP Aktif</label>
                    <input type="tel" class="form-control mono @error('no_hp') is-invalid @enderror" id="fmHp" name="no_hp"
                           value="{{ $val('no_hp') }}" placeholder="08xxxxxxxxxx" maxlength="20" inputmode="tel" />
                    <x-ferr for="no_hp" pesan="No. HP harus nomor seluler (08…)." />
                  </div>
                </div></div>
              </section>
              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2">
                  <a href="{{ route('permohonan-surat.index') }}" class="btn btn-ghost">Batal</a>
                  <button type="reset" class="btn btn-ghost d-none d-sm-inline-flex">Reset</button>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> <span id="submitText">{{ $p->exists ? 'Perbarui Permohonan' : 'Simpan Permohonan' }}</span></button>
                </div>
              </div>
            </div>
          </div>
        </form>
@endsection

@push('scripts')
  <script type="application/json" id="syaratData">@json($syaratPerJenis)</script>
  <script @nonce>
    // Checklist persyaratan mengikuti jenis surat terpilih (informasi saja, tidak disimpan)
    document.addEventListener('DOMContentLoaded', function () {
      var data = JSON.parse(document.getElementById('syaratData').textContent || '{}');
      var sel = document.getElementById('fmJenis'), box = document.getElementById('syaratBox'), ul = document.getElementById('syaratList');
      function render() {
        var list = data[sel.value] || [];
        box.hidden = !sel.value;
        ul.innerHTML = list.length ? list.map(function (s) {
          return '<li class="d-flex gap-2 py-1"><i class="bi ' + (s.wajib ? 'bi-check2-square text-success' : 'bi-square text-muted') + '"></i><span><strong>'
            + window.SD.escapeHtml(s.nama) + '</strong> <span class="badge-soft ' + (s.wajib ? 'is-active' : 'is-inactive') + '">' + (s.wajib ? 'Wajib' : 'Opsional') + '</span>'
            + (s.keterangan ? '<br><span class="text-muted-2">' + window.SD.escapeHtml(s.keterangan) + '</span>' : '') + '</span></li>';
        }).join('') : '<li class="text-muted-2">Belum ada persyaratan untuk jenis surat ini.</li>';
      }
      sel.addEventListener('change', render);
      render();
    });
  </script>
  <script src="{{ asset('assets/js/form-ux.js') }}"></script>
  <script src="{{ asset('assets/js/penduduk-select.js') }}"></script>
@endpush
