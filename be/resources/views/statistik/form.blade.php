@extends('layouts.app')

@section('title', ($indeks->exists ? 'Ubah' : 'Isi').' Indeks Desa — Smart Desa')

@php
  use App\Models\IndeksDesa;
  // Skor tampil dgn koma desimal ("66,14"); old() dipakai apa adanya
  $val = function (string $f, $d = '') use ($indeks) {
      $v = old($f, $indeks->getAttribute($f) ?? $d);
      return is_float($v) ? str_replace('.', ',', rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.')) : $v;
  };
  $skorPola = '^(100([.,]0{1,2})?|[0-9]{1,2}([.,][0-9]{1,2})?)$';
@endphp

@section('content')
        <div class="page-head">
          <div><h1>{{ $indeks->exists ? 'Ubah' : 'Isi' }} <span>Indeks Desa</span></h1><p>Masukkan skor dan status sesuai hasil penetapan Indeks Desa dari Kemendesa PDTT.</p></div>
          <a href="{{ route('statistik.index', array_filter(['tahun' => $indeks->exists ? $indeks->tahun : null])) }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        @if ($errors->any())
          <div class="alert alert-danger" role="alert">
            <strong><i class="bi bi-exclamation-triangle-fill"></i> Periksa kembali isian Anda:</strong>
            <ul class="mb-0 mt-1">@foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
          </div>
        @endif

        <form id="dataForm" method="post" novalidate data-entity="Indeks Desa" data-title-html="Indeks Desa"
              action="{{ $indeks->exists ? route('statistik.update', $indeks) : route('statistik.store') }}">
          @csrf
          @if ($indeks->exists) @method('PUT') @endif
          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-hasil" data-nav class="active"><i class="bi bi-award"></i> Hasil Indeks</a>
              <a href="#sec-dimensi" data-nav><i class="bi bi-grid-3x2-gap"></i> Skor Dimensi</a>
            </nav>
            <div>
              <section class="card form-section mb-3" id="sec-hasil">
                <div class="card-header"><span class="form-section__icon tint-green"><i class="bi bi-award"></i></span><div class="form-section__meta"><strong>Hasil Indeks Desa</strong><small>Tahun, skor total, dan status yang ditetapkan</small></div></div>
                <div class="card-body"><div class="row g-3">
                  <div class="col-md-3"><label class="form-label req" for="fmTahun">Tahun</label><input type="number" class="form-control @error('tahun') is-invalid @enderror" id="fmTahun" name="tahun" value="{{ $val('tahun') }}" min="{{ IndeksDesa::TAHUN_AWAL }}" max="{{ now()->year + 1 }}" required /><x-ferr for="tahun" pesan="Tahun {{ IndeksDesa::TAHUN_AWAL }}–{{ now()->year + 1 }}." /></div>
                  <div class="col-md-3"><label class="form-label req" for="fmSkor">Skor Indeks Desa</label><input type="text" inputmode="decimal" class="form-control mono @error('skor') is-invalid @enderror" id="fmSkor" name="skor" value="{{ $val('skor') }}" placeholder="mis. 66,14" pattern="{{ $skorPola }}" required /><x-ferr for="skor" pesan="Skor 0–100, maksimal 2 angka desimal." /><div class="form-hint">Skala 0–100.</div></div>
                  <div class="col-md-3"><label class="form-label req" for="fmStatus">Status</label><select class="form-select @error('status') is-invalid @enderror" id="fmStatus" name="status" data-search="false" required><option value="">Pilih…</option>@foreach (IndeksDesa::STATUS as $s => $b)<option @selected($val('status') === $s)>{{ $s }}</option>@endforeach</select><x-ferr for="status" pesan="Pilih status hasil penetapan." /></div>
                  <div class="col-md-3"><label class="form-label req" for="fmSumber">Sumber Data</label><select class="form-select @error('sumber') is-invalid @enderror" id="fmSumber" name="sumber" data-search="false" required>@foreach (IndeksDesa::SUMBER as $s)<option @selected($val('sumber', 'Manual') === $s)>{{ $s }}</option>@endforeach</select><x-ferr for="sumber" pesan="Pilih sumber data." /></div>
                  <div class="col-12"><label class="form-label" for="fmKet">Keterangan</label><textarea class="form-control @error('keterangan') is-invalid @enderror" id="fmKet" name="keterangan" rows="2" maxlength="1000" placeholder="mis. nomor/tanggal penetapan, catatan pendataan…">{{ $val('keterangan') }}</textarea><x-ferr for="keterangan" pesan="Keterangan maksimal 1000 karakter." /></div>
                </div></div>
              </section>

              <section class="card form-section mb-3" id="sec-dimensi">
                <div class="card-header"><span class="form-section__icon tint-blue"><i class="bi bi-grid-3x2-gap"></i></span><div class="form-section__meta"><strong>Skor per Dimensi</strong><small>Opsional — enam dimensi Indeks Desa, skala 0–100</small></div></div>
                <div class="card-body"><div class="row g-3">
                  @foreach (IndeksDesa::DIMENSI as $kol => [$label, $ikon, $tint, $warna, $sub])
                    <div class="col-md-4">
                      <label class="form-label" for="fm_{{ $kol }}"><i class="bi {{ $ikon }}" style="color:{{ $warna }}"></i> {{ $label }}</label>
                      <input type="text" inputmode="decimal" class="form-control mono @error($kol) is-invalid @enderror" id="fm_{{ $kol }}" name="{{ $kol }}" value="{{ $val($kol) }}" placeholder="0–100" pattern="{{ $skorPola }}" />
                      <x-ferr :for="$kol" pesan="Skor 0–100, maksimal 2 angka desimal." />
                      <div class="form-hint">{{ $sub }}</div>
                    </div>
                  @endforeach
                </div></div>
              </section>

              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2"><a href="{{ route('statistik.index') }}" class="btn btn-ghost">Batal</a><button type="reset" class="btn btn-ghost d-none d-sm-inline-flex">Reset</button><button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> <span id="submitText">{{ $indeks->exists ? 'Perbarui Data' : 'Simpan Data' }}</span></button></div>
              </div>
            </div>
          </div>
        </form>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/form-ux.js') }}"></script>
@endpush
