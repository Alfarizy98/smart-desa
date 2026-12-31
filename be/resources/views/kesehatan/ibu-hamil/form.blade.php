@extends('layouts.app')

@section('title', ($kehamilan->exists ? 'Ubah' : 'Catat') . ' Ibu Hamil — ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\KesehatanKehamilan;
  $edit = $kehamilan->exists;
  $val = fn (string $f, $d = '') => old($f, $kehamilan->getAttribute($f) ?? $d);
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
  $koma = fn ($v) => $v === null || $v === '' ? '' : str_replace('.', ',', (string) $v);
  $faktor = old('faktor_risiko', $kehamilan->faktor_risiko ?? []);
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>{{ $edit ? 'Ubah' : 'Catat' }} <span>Ibu Hamil</span></h1>
            <p>HPL dihitung otomatis dari HPHT (+280 hari). Faktor risiko bertanda * terdeteksi otomatis dari umur ibu, LiLA, tinggi badan, dan urutan kehamilan.</p>
          </div>
          <a href="{{ route('kesehatan.ibu-hamil.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        <form id="dataForm" method="post" novalidate data-entity="Ibu Hamil" data-title-html="Ibu Hamil"
              action="{{ $edit ? route('kesehatan.ibu-hamil.update', $kehamilan) : route('kesehatan.ibu-hamil.store') }}">
          @csrf
          @if ($edit) @method('PUT') @endif
          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-ibu" data-nav class="active"><i class="bi bi-person-heart"></i> Ibu &amp; Kehamilan</a>
              <a href="#sec-risiko" data-nav><i class="bi bi-exclamation-octagon"></i> Pemeriksaan &amp; Risiko</a>
              <a href="#sec-status" data-nav><i class="bi bi-flag"></i> Status</a>
            </nav>
            <div>
              <section class="card form-section mb-3" id="sec-ibu">
                <div class="card-header">
                  <span class="form-section__icon tint-rose"><i class="bi bi-person-heart"></i></span>
                  <div class="form-section__meta"><strong>Ibu &amp; Kehamilan</strong><small>Data ibu dari kependudukan, HPHT, dan urutan kehamilan</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-12">
                      <label class="form-label req" for="fmIbu">Ibu Hamil</label>
                      @if ($edit)
                        <input type="text" class="form-control" id="fmIbu" readonly value="{{ $kehamilan->penduduk?->nama }} ({{ $kehamilan->penduduk?->nik ?: 'tanpa NIK' }})" />
                      @else
                        <select class="form-select js-penduduk-select {{ $err('penduduk_id') }}" id="fmIbu" name="penduduk_id" required
                                data-value-field="id" data-url="{{ route('penduduk.cari', ['jenis_kelamin' => 'P', 'hidup' => 1]) }}" data-placeholder="-- Cari NIK / Nama Ibu --">
                          <option value=""></option>
                          @if (old('penduduk_id') && ($lama = \App\Models\Penduduk::find(old('penduduk_id'))))
                            <option value="{{ $lama->id }}" selected>{{ $lama->nama }} - {{ $lama->nik }}</option>
                          @endif
                        </select>
                        <x-ferr for="penduduk_id" pesan="Pilih ibu hamil." />
                      @endif
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmHpht">HPHT</label>
                      <x-datepicker id="fmHpht" name="hpht" :value="old('hpht', $kehamilan->hpht?->format('Y-m-d'))" required />
                      <div class="form-hint">Hari pertama haid terakhir. HPL: <strong id="hplTeks">{{ $kehamilan->hpl?->translatedFormat('d F Y') ?? '-' }}</strong></div>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmKe">Kehamilan ke-</label>
                      <input type="number" class="form-control mono {{ $err('kehamilan_ke') }}" id="fmKe" name="kehamilan_ke" value="{{ $val('kehamilan_ke', 1) }}" min="1" max="20" required />
                      <x-ferr for="kehamilan_ke" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmPosyandu">Posyandu</label>
                      <select class="form-select {{ $err('posyandu_id') }}" id="fmPosyandu" name="posyandu_id" data-search="false">
                        <option value="">- Tidak dicatat -</option>
                        @foreach ($posyandu as $py)<option value="{{ $py->id }}" @selected((int) $val('posyandu_id') === $py->id)>{{ $py->nama }}</option>@endforeach
                      </select>
                      <x-ferr for="posyandu_id" />
                    </div>
                  </div>
                </div>
              </section>

              <section class="card form-section mb-3" id="sec-risiko">
                <div class="card-header">
                  <span class="form-section__icon tint-amber"><i class="bi bi-exclamation-octagon"></i></span>
                  <div class="form-section__meta"><strong>Pemeriksaan &amp; Faktor Risiko</strong><small>LiLA &lt; 23,5 cm = Kurang Energi Kronis (KEK)</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-6 col-md-4">
                      <label class="form-label" for="fmLila">LiLA</label>
                      <div class="input-group has-validation">
                        <input type="text" inputmode="decimal" class="form-control mono {{ $err('lila') }}" id="fmLila" name="lila" value="{{ $koma(old('lila', $kehamilan->lila)) }}" />
                        <span class="input-group-text">cm</span>
                        <x-ferr for="lila" />
                      </div>
                    </div>
                    <div class="col-6 col-md-4">
                      <label class="form-label" for="fmTb">Tinggi Badan</label>
                      <div class="input-group has-validation">
                        <input type="text" inputmode="decimal" class="form-control mono {{ $err('tinggi_badan') }}" id="fmTb" name="tinggi_badan" value="{{ $koma(old('tinggi_badan', $kehamilan->tinggi_badan)) }}" />
                        <span class="input-group-text">cm</span>
                        <x-ferr for="tinggi_badan" />
                      </div>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                      <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="fmKia" name="buku_kia" value="1" @checked(old('buku_kia', $kehamilan->buku_kia)) />
                        <label class="form-check-label" for="fmKia">Sudah punya Buku KIA</label>
                      </div>
                    </div>
                    <div class="col-12">
                      <label class="form-label d-block">Faktor Risiko</label>
                      <div class="row g-2">
                        @foreach (KesehatanKehamilan::FAKTOR_RISIKO as $n => $f)
                          @php $otomatis = str_ends_with($f, '*'); @endphp
                          <div class="col-md-6">
                            <div class="form-check">
                              <input class="form-check-input" type="checkbox" id="fr{{ $n }}" name="faktor_risiko[]" value="{{ $f }}" @checked(in_array($f, (array) $faktor, true)) @disabled($otomatis) />
                              <label class="form-check-label {{ $otomatis ? 'text-muted-2' : '' }}" for="fr{{ $n }}">{{ $f }}</label>
                            </div>
                          </div>
                        @endforeach
                      </div>
                      <div class="form-hint">Yang bertanda * tidak bisa dicentang manual — ditentukan sistem saat disimpan.</div>
                    </div>
                  </div>
                </div>
              </section>

              <section class="card form-section mb-3" id="sec-status">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-flag"></i></span>
                  <div class="form-section__meta"><strong>Status</strong><small>Perbarui saat ibu melahirkan atau mengalami keguguran</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-6">
                      <label class="form-label req d-block">Status Kehamilan</label>
                      <div class="segmented" role="radiogroup" aria-label="Status kehamilan">
                        @foreach (KesehatanKehamilan::STATUS as $n => $s)
                          <input type="radio" name="status" id="fmSt{{ $n }}" value="{{ $s }}" @checked($val('status', 'Hamil') === $s) data-status-hamil />
                          <label for="fmSt{{ $n }}">{{ $s }}</label>
                        @endforeach
                      </div>
                      @error('status')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6" data-selesai @if($val('status', 'Hamil') === 'Hamil') hidden @endif>
                      <label class="form-label req" for="fmSelesai">Tanggal Melahirkan/Keguguran</label>
                      <x-datepicker id="fmSelesai" name="tanggal_selesai" :value="old('tanggal_selesai', $kehamilan->tanggal_selesai?->format('Y-m-d'))" />
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="fmKet">Keterangan</label>
                      <input type="text" class="form-control {{ $err('keterangan') }}" id="fmKet" name="keterangan" value="{{ $val('keterangan') }}" maxlength="255" placeholder="mis. Rujukan ke Puskesmas, pemeriksaan K4 selesai" />
                      <x-ferr for="keterangan" />
                    </div>
                  </div>
                </div>
              </section>

              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2">
                  <a href="{{ route('kesehatan.ibu-hamil.index') }}" class="btn btn-ghost">Batal</a>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> <span id="submitText">{{ $edit ? 'Perbarui Data' : 'Simpan Data' }}</span></button>
                </div>
              </div>
            </div>
          </div>
        </form>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/form-ux.js') }}"></script>
  @unless ($edit)<script src="{{ asset('assets/js/penduduk-select.js') }}"></script>@endunless
  <script @nonce>
    document.addEventListener("DOMContentLoaded", function () {
      var hpht = document.getElementById("fmHpht"), teks = document.getElementById("hplTeks");
      var bulan = ["Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember"];
      var hitung = function () {
        var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(hpht.value || "");
        if (!m) { teks.textContent = "-"; return; }
        var d = new Date(+m[1], +m[2] - 1, +m[3] + 280);
        teks.textContent = d.getDate() + " " + bulan[d.getMonth()] + " " + d.getFullYear();
      };
      ["change", "input"].forEach(function (ev) { hpht.addEventListener(ev, hitung); });
      hitung();
      var selesai = document.querySelector("[data-selesai]");
      document.querySelectorAll("[data-status-hamil]").forEach(function (r) {
        r.addEventListener("change", function () { selesai.hidden = r.value === "Hamil" && r.checked; });
      });
    });
  </script>
@endpush
