@extends('layouts.app')

@section('title', 'Pengaturan Sistem — ' . ($pengaturan->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\PengaturanSistem;
  $val = fn (string $f, $d = '') => old($f, $pengaturan->getAttribute($f) ?? $d);
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
  $bolehUbah = auth()->user()?->can('pengaturan.ubah');
@endphp

@section('content')

        <div class="page-head">
          <div>
            <h1 id="pageTitle">Pengaturan <span>Sistem</span></h1>
            <p id="pageSubtitle">Kelola identitas aplikasi, logo &amp; favicon, preferensi regional, keamanan login, dan bantuan.</p>
          </div>
          <a href="{{ route('beranda') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        @if ($errors->any())
          <div class="alert alert-danger" role="alert">
            <strong><i class="bi bi-exclamation-triangle-fill"></i> Periksa kembali isian Anda:</strong>
            <ul class="mb-0 mt-1">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
          </div>
        @endif

        <form id="dataForm" method="post" enctype="multipart/form-data" novalidate
              data-mode="edit" data-entity="Pengaturan Sistem" data-title-html="Sistem"
              action="{{ route('pengaturan.update') }}">
          @csrf
          @method('PUT')
          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-brand" data-nav class="active"><i class="bi bi-palette"></i> Brand &amp; Logo</a>
              <a href="#sec-regional" data-nav><i class="bi bi-globe"></i> Regional &amp; Tampilan</a>
              <a href="#sec-keamanan" data-nav><i class="bi bi-shield-lock"></i> Keamanan Login</a>
              <a href="#sec-operasional" data-nav><i class="bi bi-life-preserver"></i> Bantuan &amp; Operasional</a>
            </nav>

            <div>
              {{-- 1. Brand & Logo --}}
              <section class="card form-section mb-3" id="sec-brand">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-palette"></i></span>
                  <div class="form-section__meta">
                    <strong>Identitas &amp; Brand Aplikasi</strong>
                    <small>Nama, tagline, teks footer, logo sidebar, dan favicon browser</small>
                  </div>
                </div>
                <div class="card-body">
                  <div class="row g-3 mb-4">
                    <div class="col-md-6">
                      <label class="form-label req" for="fmNamaApp">Nama Aplikasi</label>
                      <input type="text" class="form-control {{ $err('nama_aplikasi') }}" id="fmNamaApp" name="nama_aplikasi" value="{{ $val('nama_aplikasi', 'Smart Desa') }}" maxlength="100" required />
                      <x-ferr for="nama_aplikasi" pesan="Nama aplikasi wajib diisi." />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label req" for="fmTagline">Tagline</label>
                      <input type="text" class="form-control {{ $err('tagline') }}" id="fmTagline" name="tagline" value="{{ $val('tagline', 'Portal Web Desa Digital') }}" maxlength="150" required />
                      <x-ferr for="tagline" pesan="Tagline wajib diisi." />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmFooter">Teks Footer</label>
                      <input type="text" class="form-control {{ $err('teks_footer') }}" id="fmFooter" name="teks_footer" value="{{ $val('teks_footer') }}" maxlength="150" placeholder="Smart Desa — Sistem Informasi Desa" />
                      <x-ferr for="teks_footer" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmDesk">Deskripsi Singkat (Halaman Masuk)</label>
                      <input type="text" class="form-control {{ $err('deskripsi_singkat') }}" id="fmDesk" name="deskripsi_singkat" value="{{ $val('deskripsi_singkat') }}" maxlength="255" />
                      <x-ferr for="deskripsi_singkat" />
                    </div>
                  </div>

                  <div class="row g-4">
                    <div class="col-md-6">
                      <label class="form-label d-block">Logo Aplikasi</label>
                      <div class="photo-upload">
                        <img class="photo-preview" id="logoAppPreview" alt="Pratinjau logo aplikasi" src="{{ $pengaturan->logo_url }}" style="object-fit:contain;background:#fff;padding:8px;" />
                        <div>
                          <label class="btn btn-soft btn-sm mb-1" for="fmLogoApp"><i class="bi bi-upload"></i> Unggah Logo</label>
                          <input type="file" id="fmLogoApp" name="logo" accept="image/png,image/jpeg,image/webp" class="d-none js-photo {{ $err('logo') }}" data-preview="#logoAppPreview" />
                          <div class="photo-upload__hint">PNG/JPG/WebP, maks. 2 MB. Rasio 1:1 disarankan.</div>
                          @if ($pengaturan->logo)
                            <div class="form-check mt-2">
                              <input class="form-check-input" type="checkbox" id="fmHapusLogo" name="hapus_logo" value="1" @checked(old('hapus_logo')) />
                              <label class="form-check-label small text-muted-2" for="fmHapusLogo">Kembalikan ke logo bawaan</label>
                            </div>
                          @endif
                          <x-ferr for="logo" />
                        </div>
                      </div>
                    </div>

                    <div class="col-md-6">
                      <label class="form-label d-block">Favicon Browser</label>
                      <div class="photo-upload">
                        <img class="photo-preview" id="faviconPreview" alt="Pratinjau favicon" src="{{ $pengaturan->favicon_url }}" style="object-fit:contain;background:#fff;padding:12px;" />
                        <div>
                          <label class="btn btn-soft btn-sm mb-1" for="fmFavicon"><i class="bi bi-upload"></i> Unggah Favicon</label>
                          <input type="file" id="fmFavicon" name="favicon" accept="image/png,image/x-icon,image/jpeg,image/webp" class="d-none js-photo {{ $err('favicon') }}" data-preview="#faviconPreview" />
                          <div class="photo-upload__hint">PNG/ICO, maks. 512 KB. Ukuran 64×64 px disarankan.</div>
                          @if ($pengaturan->favicon)
                            <div class="form-check mt-2">
                              <input class="form-check-input" type="checkbox" id="fmHapusFav" name="hapus_favicon" value="1" @checked(old('hapus_favicon')) />
                              <label class="form-check-label small text-muted-2" for="fmHapusFav">Kembalikan ke favicon bawaan</label>
                            </div>
                          @endif
                          <x-ferr for="favicon" />
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </section>

              {{-- 2. Regional & Tampilan --}}
              <section class="card form-section mb-3" id="sec-regional">
                <div class="card-header">
                  <span class="form-section__icon tint-blue"><i class="bi bi-globe"></i></span>
                  <div class="form-section__meta">
                    <strong>Regional &amp; Tampilan</strong>
                    <small>Zona waktu server lokal, format tanggal, dan jumlah baris tabel bawaan</small>
                  </div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label req" for="fmZona">Zona Waktu</label>
                      <select class="form-select {{ $err('zona_waktu') }}" id="fmZona" name="zona_waktu" required>
                        @foreach (PengaturanSistem::ZONA_WAKTU as $k => $label)
                          <option value="{{ $k }}" @selected($val('zona_waktu', 'Asia/Makassar') === $k)>{{ $label }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="zona_waktu" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmFormatTgl">Format Tanggal</label>
                      <select class="form-select {{ $err('format_tanggal') }}" id="fmFormatTgl" name="format_tanggal" required>
                        @foreach (PengaturanSistem::FORMAT_TANGGAL as $k => $label)
                          <option value="{{ $k }}" @selected($val('format_tanggal', 'd M Y') === $k)>{{ $label }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="format_tanggal" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmPerHal">Baris per Halaman Bawaan</label>
                      <select class="form-select {{ $err('per_halaman_default') }}" id="fmPerHal" name="per_halaman_default" required>
                        @foreach (PengaturanSistem::PER_HALAMAN as $n)
                          <option value="{{ $n }}" @selected((int) $val('per_halaman_default', 25) === $n)>{{ $n }} baris</option>
                        @endforeach
                      </select>
                      <x-ferr for="per_halaman_default" />
                    </div>
                  </div>
                </div>
              </section>

              {{-- 3. Keamanan Login --}}
              <section class="card form-section mb-3" id="sec-keamanan">
                <div class="card-header">
                  <span class="form-section__icon tint-amber"><i class="bi bi-shield-lock"></i></span>
                  <div class="form-section__meta">
                    <strong>Keamanan &amp; Kebijakan Login</strong>
                    <small>Pembatasan percobaan masuk (rate-limit) dan kebijakan kata sandi</small>
                  </div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label req" for="fmMaksLogin">Maks. Percobaan Gagal</label>
                      <input type="number" class="form-control {{ $err('maks_percobaan_login') }}" id="fmMaksLogin" name="maks_percobaan_login" value="{{ $val('maks_percobaan_login', 5) }}" min="3" max="20" required />
                      <div class="form-hint mt-1">Antara 3–20 kali per akun + alamat IP.</div>
                      <x-ferr for="maks_percobaan_login" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmDurasiKunci">Durasi Kunci (Menit)</label>
                      <input type="number" class="form-control {{ $err('durasi_kunci_menit') }}" id="fmDurasiKunci" name="durasi_kunci_menit" value="{{ $val('durasi_kunci_menit', 1) }}" min="1" max="60" required />
                      <div class="form-hint mt-1">Waktu tunggu setelah batas percobaan terlampaui.</div>
                      <x-ferr for="durasi_kunci_menit" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmSandiMin">Panjang Sandi Minimal</label>
                      <input type="number" class="form-control {{ $err('panjang_sandi_min') }}" id="fmSandiMin" name="panjang_sandi_min" value="{{ $val('panjang_sandi_min', 8) }}" min="6" max="32" required />
                      <div class="form-hint mt-1">Minimal karakter saat tambah/reset kata sandi.</div>
                      <x-ferr for="panjang_sandi_min" />
                    </div>
                  </div>
                </div>
              </section>

              {{-- 4. Bantuan & Operasional --}}
              <section class="card form-section mb-3" id="sec-operasional">
                <div class="card-header">
                  <span class="form-section__icon tint-purple"><i class="bi bi-life-preserver"></i></span>
                  <div class="form-section__meta">
                    <strong>Bantuan &amp; Status Operasional</strong>
                    <small>Informasi pusat bantuan di sidebar serta catatan pemeliharaan sistem</small>
                  </div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-6">
                      <label class="form-label" for="fmKontak">Kontak Bantuan Operator</label>
                      <input type="text" class="form-control {{ $err('kontak_bantuan') }}" id="fmKontak" name="kontak_bantuan" value="{{ $val('kontak_bantuan') }}" maxlength="100" placeholder="mis. Operator Desa · 0812-3456-7890" />
                      <x-ferr for="kontak_bantuan" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmTautan">Tautan Pusat Bantuan (Opsional)</label>
                      <input type="url" class="form-control {{ $err('tautan_bantuan') }}" id="fmTautan" name="tautan_bantuan" value="{{ $val('tautan_bantuan') }}" maxlength="255" placeholder="https://panduan.desa.id" />
                      <div class="form-hint mt-1">Dipakai oleh tombol "Pusat Bantuan" pada sidebar.</div>
                      <x-ferr for="tautan_bantuan" />
                    </div>
                    <div class="col-12">
                      <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="fmMaint" name="mode_pemeliharaan" value="1" @checked((bool) $val('mode_pemeliharaan', false)) />
                        <label class="form-check-label fw-medium" for="fmMaint">Tampilkan spanduk pengumuman pemeliharaan sistem</label>
                      </div>
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="fmPesanMaint">Pesan Pemeliharaan</label>
                      <input type="text" class="form-control {{ $err('pesan_pemeliharaan') }}" id="fmPesanMaint" name="pesan_pemeliharaan" value="{{ $val('pesan_pemeliharaan') }}" maxlength="255" placeholder="mis. Pemeliharaan rutin dijadwalkan pukul 22.00 WITA." />
                      <x-ferr for="pesan_pemeliharaan" />
                    </div>
                  </div>
                </div>
              </section>

              @if ($bolehUbah)
                <div class="form-actionbar">
                  <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                  <div class="d-flex gap-2">
                    <button type="reset" class="btn btn-ghost">Batalkan Perubahan</button>
                    <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> <span id="submitText">Simpan Pengaturan</span></button>
                  </div>
                </div>
              @endif
            </div>
          </div>
        </form>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/form-ux.js') }}"></script>
@endpush
