@extends('layouts.app')

@section('title', 'Pengaturan Web — Smart Desa')

@php
  use App\Models\PengaturanWeb;
  $val = fn (string $f, $d = '') => old($f, $web->getAttribute($f) ?? $d);
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
  $cek = fn (string $f) => (bool) old($f, $web->getAttribute($f) ?? true);
  $bolehUbah = auth()->user()?->can('web_menu.ubah');
  $kosong = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='320' height='160'><rect width='320' height='160' rx='16' fill='%23f0f2f4'/><circle cx='110' cy='62' r='18' fill='%23c7ced6'/><path d='M50 132l60-50 44 36 36-28 80 42z' fill='%23c7ced6'/></svg>";
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Pengaturan <span>Web</span></h1>
            <p>Atur tampilan beranda situs publik: spanduk utama, sekilas info, sambutan, bagian yang ditampilkan, dan media sosial.</p>
          </div>
          <a href="{{ route('web.beranda') }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-box-arrow-up-right"></i> Lihat Web</a>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <form id="dataForm" method="post" enctype="multipart/form-data" novalidate data-mode="edit" data-entity="Pengaturan Web" action="{{ route('pengaturan-web.update') }}">
          @csrf @method('PUT')
          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-hero" data-nav class="active"><i class="bi bi-image"></i> Spanduk Utama</a>
              <a href="#sec-info" data-nav><i class="bi bi-megaphone"></i> Sekilas Info</a>
              <a href="#sec-beranda" data-nav><i class="bi bi-layout-text-window"></i> Isi Beranda</a>
              <a href="#sec-sosmed" data-nav><i class="bi bi-share"></i> Media Sosial</a>
            </nav>

            <div>
              <section class="card form-section mb-3" id="sec-hero">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-image"></i></span>
                  <div class="form-section__meta"><strong>Spanduk Utama (Hero)</strong><small>Bagian paling atas beranda, di belakang logo dan nama desa</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-6">
                      <label class="form-label req" for="fmJudulHero">Judul Utama</label>
                      <input type="text" class="form-control {{ $err('judul_hero') }}" id="fmJudulHero" name="judul_hero" value="{{ $val('judul_hero') }}" maxlength="120" required />
                      <x-ferr for="judul_hero" pesan="Judul utama wajib diisi." />
                      <div class="form-hint">Tampil di hero sebelum nama desa (huruf kapital), mis. "Sistem Informasi Desa" → SISTEM INFORMASI DESA SUKAMAJU.</div>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="fmSubHero">Subjudul</label>
                      <input type="text" class="form-control {{ $err('subjudul_hero') }}" id="fmSubHero" name="subjudul_hero" value="{{ $val('subjudul_hero') }}" maxlength="200" />
                      <x-ferr for="subjudul_hero" />
                    </div>
                    <div class="col-12">
                      <label class="form-label d-block">Gambar Latar</label>
                      <div class="photo-upload">
                        <img class="photo-preview" id="heroPreview" alt="Pratinjau gambar latar" style="width:240px;height:120px;object-fit:cover;border-radius:12px"
                             src="{{ $web->gambar_hero_url ?? $kosong }}" />
                        <div>
                          <div class="d-flex flex-wrap gap-2 mb-1">
                            <button type="button" class="btn btn-soft btn-sm btn-media-pilih" data-pilih-media data-input="#fmHeroMedia" data-preview="#heroPreview" data-folder="Gambar"><i class="bi bi-images"></i> Pilih dari Media &amp; Library</button>
                            <label class="btn btn-ghost btn-sm mb-0" for="fmGambarHero"><i class="bi bi-upload"></i> Unggah dari Komputer</label>
                          </div>
                          <input type="file" id="fmGambarHero" name="gambar_hero" accept="image/jpeg,image/png,image/webp" class="d-none js-photo" data-preview="#heroPreview" />
                          <input type="hidden" id="fmHeroMedia" name="gambar_hero_media" value="{{ old('gambar_hero_media') }}" />
                          <div class="photo-upload__hint">JPG/PNG/WEBP, maks. 4 MB (disarankan ±1920×1080, foto lanskap desa). Tanpa gambar, latar memakai gradasi hijau.</div>
                          @if ($web->gambar_hero)
                            <div class="form-check mt-2">
                              <input class="form-check-input" type="checkbox" id="fmHapusHero" name="hapus_gambar_hero" value="1" />
                              <label class="form-check-label small" for="fmHapusHero">Hapus gambar latar</label>
                            </div>
                          @endif
                          @error('gambar_hero')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </section>

              <section class="card form-section mb-3" id="sec-info">
                <div class="card-header">
                  <span class="form-section__icon tint-amber"><i class="bi bi-megaphone"></i></span>
                  <div class="form-section__meta"><strong>Sekilas Info</strong><small>Teks berjalan di bawah spanduk utama</small></div>
                </div>
                <div class="card-body">
                  <label class="form-label" for="fmSekilas">Isi Sekilas Info</label>
                  <textarea class="form-control {{ $err('sekilas_info') }}" id="fmSekilas" name="sekilas_info" rows="4" maxlength="2000" placeholder="Satu info per baris">{{ $val('sekilas_info') }}</textarea>
                  <x-ferr for="sekilas_info" />
                  <div class="form-hint">Tulis satu info per baris. Kosongkan untuk menyembunyikan bagian ini.</div>
                </div>
              </section>

              <section class="card form-section mb-3" id="sec-beranda">
                <div class="card-header">
                  <span class="form-section__icon tint-blue"><i class="bi bi-layout-text-window"></i></span>
                  <div class="form-section__meta"><strong>Isi Beranda</strong><small>Sambutan, jumlah berita per halaman, dan bagian yang ditampilkan</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-8">
                      <label class="form-label" for="fmJudulSambutan">Judul Sambutan</label>
                      <input type="text" class="form-control {{ $err('judul_sambutan') }}" id="fmJudulSambutan" name="judul_sambutan" value="{{ $val('judul_sambutan') }}" maxlength="120" placeholder="mis. Serba Serbi Desa" />
                      <x-ferr for="judul_sambutan" />
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req" for="fmPerHal">Berita per Halaman</label>
                      <select class="form-select {{ $err('artikel_per_halaman') }}" id="fmPerHal" name="artikel_per_halaman" required>
                        @foreach (PengaturanWeb::PER_HALAMAN as $n)
                          <option @selected((int) $val('artikel_per_halaman', 9) === $n)>{{ $n }}</option>
                        @endforeach
                      </select>
                      <x-ferr for="artikel_per_halaman" />
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="fmSambutan">Teks Sambutan</label>
                      <textarea class="form-control {{ $err('sambutan') }}" id="fmSambutan" name="sambutan" rows="4" maxlength="2000">{{ $val('sambutan') }}</textarea>
                      <x-ferr for="sambutan" />
                    </div>
                    <div class="col-12">
                      <label class="form-label d-block">Bagian yang Ditampilkan</label>
                      @foreach (['tampil_statistik' => 'Ringkasan statistik penduduk di section Serba Serbi Desa', 'tampil_peta' => 'Peta lokasi kantor desa di footer (dari koordinat Identitas Desa)', 'tampil_kesehatan' => 'Halaman Data Kesehatan (/kesehatan) — angka agregat stunting & posyandu, tanpa identitas'] as $f => $label)
                        <div class="form-check form-switch">
                          <input class="form-check-input" type="checkbox" role="switch" id="fm_{{ $f }}" name="{{ $f }}" value="1" @checked($cek($f)) />
                          <label class="form-check-label" for="fm_{{ $f }}">{{ $label }}</label>
                        </div>
                      @endforeach
                      <div class="form-hint mt-2"><i class="bi bi-layout-text-window"></i> Urutan section beranda dan section lain (Aparatur, Galeri, Peta, APBDes, UMKM) diatur di <a href="{{ route('section-beranda.index') }}">Section Beranda</a>.</div>
                    </div>
                  </div>
                </div>
              </section>

              <section class="card form-section mb-3" id="sec-sosmed">
                <div class="card-header">
                  <span class="form-section__icon tint-purple"><i class="bi bi-share"></i></span>
                  <div class="form-section__meta"><strong>Media Sosial</strong><small>Tampil sebagai ikon di bagian bawah situs; kosongkan yang tidak dipakai</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    @foreach (['facebook' => ['Facebook', 'bi-facebook', 'https://facebook.com/…'], 'instagram' => ['Instagram', 'bi-instagram', 'https://instagram.com/…'], 'youtube' => ['YouTube', 'bi-youtube', 'https://youtube.com/@…']] as $f => [$label, $ikon, $ph])
                      <div class="col-md-6">
                        <label class="form-label" for="fm_{{ $f }}"><i class="bi {{ $ikon }}"></i> {{ $label }}</label>
                        <input type="url" class="form-control {{ $err($f) }}" id="fm_{{ $f }}" name="{{ $f }}" value="{{ $val($f) }}" maxlength="255" placeholder="{{ $ph }}" />
                        <x-ferr for="{{ $f }}" pesan="Tautan harus diawali http:// atau https://." />
                      </div>
                    @endforeach
                    <div class="col-md-6">
                      <label class="form-label" for="fm_whatsapp"><i class="bi bi-whatsapp"></i> WhatsApp</label>
                      <input type="text" class="form-control {{ $err('whatsapp') }}" id="fm_whatsapp" name="whatsapp" value="{{ $val('whatsapp') }}" maxlength="20" placeholder="08xxxxxxxxxx" inputmode="tel" />
                      <x-ferr for="whatsapp" />
                    </div>
                  </div>
                </div>
              </section>

              @if ($bolehUbah)
                <div class="form-actionbar">
                  <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                  <div class="d-flex gap-2">
                    <button type="reset" class="btn btn-ghost">Batalkan Perubahan</button>
                    <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> Simpan Pengaturan</button>
                  </div>
                </div>
              @endif
            </div>
          </div>
        </form>
@endsection

@push('modals')
  @include('media._pemilih')
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/form-ux.js') }}"></script>
  <script src="{{ asset('assets/js/media-pemilih.js') }}"></script>
  <script @nonce>
    // Pilih dari Media ⇄ unggah file: hanya satu sumber yang dikirim
    document.getElementById('fmGambarHero').addEventListener('change', () => { document.getElementById('fmHeroMedia').value = ''; });
    document.addEventListener('media:dipilih', () => { document.getElementById('fmGambarHero').value = ''; const h = document.getElementById('fmHapusHero'); if (h) h.checked = false; });
  </script>
@endpush
