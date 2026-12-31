@extends('layouts.app')

@php
  use App\Models\HalamanStatis;
  $ubah = $halaman->exists;
  $val = fn (string $f, $d = '') => old($f, $halaman->getAttribute($f) ?? $d);
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
  $status = old('status', $halaman->status ?? 'Terbit');
  $tipeAktif = old('tipe_tautan', $halaman->tipe_tautan ?: HalamanStatis::KONTEN);
  $kategoriPerPath = $kategori->keyBy(fn ($k) => '/kategori/'.$k->slug);
  $kategoriIdAwal = old('kategori_id', $kategoriPerPath[$halaman->target]->id ?? '');
  $urlLuarAwal = old('url_luar', $halaman->tipe_tautan === HalamanStatis::LUAR ? $halaman->target : '');
  $tabBaruAwal = old('buka_tab_baru', $halaman->exists ? $halaman->buka_tab_baru : true);
  $tipeOpsi = [
      ['Konten', HalamanStatis::KONTEN, 'bi-file-earmark-richtext'],
      ['Kategori', HalamanStatis::KATEGORI, 'bi-tags'],
      ['Jdih', HalamanStatis::JDIH, 'bi-bank2'],
      ['Sotk', HalamanStatis::SOTK, 'bi-diagram-3'],
      ['Luar', HalamanStatis::LUAR, 'bi-box-arrow-up-right'],
      ['Beranda', HalamanStatis::BERANDA, 'bi-house-door'],
  ];
@endphp

@section('title', ($ubah ? 'Ubah' : 'Tambah').' Halaman Statis — Smart Desa')

@section('content')
        <div class="page-head">
          <div>
            <h1>{{ $ubah ? 'Ubah' : 'Tambah' }} <span>Halaman Statis</span></h1>
            <p>{{ $ubah ? 'Perbarui informasi, tipe tautan, atau isi halaman lalu simpan.' : 'Buat halaman tetap atau halaman pengalihan tautan untuk web publik.' }}</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            @if ($ubah && $halaman->isTerbit())
              <a href="{{ $halaman->href_tujuan }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-box-arrow-up-right"></i> Lihat di Web</a>
            @endif
            <a href="{{ route('halaman-statis.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
          </div>
        </div>

        <form id="halamanForm" method="post" novalidate action="{{ $ubah ? route('halaman-statis.update', $halaman) : route('halaman-statis.store') }}">
          @csrf
          @if ($ubah) @method('PUT') @endif
          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-info" data-nav class="active"><i class="bi bi-info-circle"></i> Informasi</a>
              <a href="#sec-tautan" data-nav><i class="bi bi-link-45deg"></i> Tipe &amp; Tautan</a>
              <a href="#sec-konten" data-nav id="navKonten"><i class="bi bi-file-text"></i> Konten</a>
            </nav>

            <div>
              <section class="card form-section mb-3" id="sec-info">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-info-circle"></i></span>
                  <div class="form-section__meta"><strong>Informasi Halaman</strong><small>Judul, alamat (slug), dan status</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-12">
                      <label class="form-label req" for="fmJudul">Judul Halaman</label>
                      <input type="text" class="form-control {{ $err('judul') }}" id="fmJudul" name="judul" value="{{ $val('judul') }}" maxlength="150" placeholder="mis. Visi & Misi atau Struktur Organisasi" required />
                      <x-ferr for="judul" pesan="Judul halaman wajib diisi." />
                    </div>
                    <div class="col-md-8">
                      <label class="form-label req" for="fmSlug">Slug (URL)</label>
                      <div class="input-group has-validation">
                        <span class="input-group-text">/halaman/</span>
                        <input type="text" class="form-control mono {{ $err('slug') }}" id="fmSlug" name="slug" value="{{ $val('slug') }}" maxlength="170"
                               pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="terisi-otomatis-dari-judul" data-manual="{{ $ubah ? '1' : '' }}" required />
                        <x-ferr for="slug" pesan="Slug wajib diisi (huruf kecil, angka, tanda hubung)." />
                      </div>
                      <div class="form-hint">Harus unik.@if ($ubah) Tautan Menu Navbar ke halaman ini ikut diperbarui bila slug diubah.@endif</div>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label req d-block">Status</label>
                      <div class="segmented" role="radiogroup" aria-label="Status halaman">
                        <input type="radio" name="status" id="fmStDraf" value="Draf" @checked($status === 'Draf') />
                        <label for="fmStDraf"><i class="bi bi-pencil-square"></i> Draf</label>
                        <input type="radio" name="status" id="fmStTerbit" value="Terbit" @checked($status === 'Terbit') />
                        <label for="fmStTerbit"><i class="bi bi-globe2"></i> Terbit</label>
                      </div>
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="fmRingkasan">Ringkasan</label>
                      <textarea class="form-control {{ $err('ringkasan') }}" id="fmRingkasan" name="ringkasan" rows="2" maxlength="300" placeholder="Satu kalimat di bawah judul halaman (opsional).">{{ $val('ringkasan') }}</textarea>
                      <x-ferr for="ringkasan" />
                    </div>
                  </div>
                </div>
              </section>

              <section class="card form-section mb-3" id="sec-tautan">
                <div class="card-header">
                  <span class="form-section__icon tint-blue"><i class="bi bi-link-45deg"></i></span>
                  <div class="form-section__meta"><strong>Tipe &amp; Tautan Halaman</strong><small>Tampilkan konten sendiri atau arahkan ke tautan</small></div>
                </div>
                <div class="card-body">
                  <div class="mb-3">
                    <label class="form-label req d-block mb-2">Tipe / Tujuan</label>
                    <div class="hs-tipe-grid" role="radiogroup" aria-label="Tipe halaman atau tautan" id="hsTipeGroup">
                      @foreach ($tipeOpsi as [$id, $tipe, $ikon])
                        <div class="hs-tipe-item">
                          <input type="radio" name="tipe_tautan" id="hsTipe{{ $id }}" value="{{ $tipe }}" @checked($tipeAktif === $tipe) />
                          <label for="hsTipe{{ $id }}">
                            <i class="bi {{ $ikon }}" aria-hidden="true"></i>
                            <span>{{ $tipe }}</span>
                          </label>
                        </div>
                      @endforeach
                    </div>
                    <div class="form-hint mt-2">
                      Pilih <strong>Konten</strong> untuk mengisi artikel/halaman sendiri, atau pilih jenis tautan agar pengunjung langsung diarahkan ke halaman tujuan.
                    </div>
                  </div>

                  <div class="cond-group hs-cond mb-1" id="hsGrpKategori">
                    <label class="form-label req" for="hsKategori">Kategori Artikel</label>
                    <select class="form-select {{ $err('kategori_id') }}" id="hsKategori" name="kategori_id">
                      @forelse ($kategori as $k)
                        <option value="{{ $k->id }}" @selected((string) $kategoriIdAwal === (string) $k->id)>{{ $k->nama }}{{ $k->isAktif() ? '' : ' (nonaktif)' }}</option>
                      @empty
                        <option value="">— Belum ada kategori artikel —</option>
                      @endforelse
                    </select>
                    <x-ferr for="kategori_id" pesan="Pilih kategori artikel." />
                    <div class="form-hint">Kelola isinya di <a href="{{ route('kategori-artikel.index') }}">Kategori Artikel</a>.</div>
                  </div>

                  <div class="cond-group hs-cond mb-1" id="hsGrpLuar">
                    <label class="form-label req" for="hsUrl">URL Tautan Luar</label>
                    <input type="url" class="form-control {{ $err('url_luar') }}" id="hsUrl" name="url_luar" value="{{ $urlLuarAwal }}" maxlength="255" placeholder="https://contoh.desa.id" />
                    <x-ferr for="url_luar" pesan="URL tautan luar wajib diisi (diawali http:// atau https://)." />
                    <div class="form-check mt-2">
                      <input class="form-check-input" type="checkbox" id="hsTabBaru" name="buka_tab_baru" value="1" @checked($tabBaruAwal) />
                      <label class="form-check-label" for="hsTabBaru">Buka di tab baru</label>
                    </div>
                  </div>

                  <div class="hs-tautan-info d-none" id="hsInfoStatis">
                    <i class="bi bi-arrow-right-circle text-success"></i>
                    <span id="hsInfoStatisTeks">Pengunjung akan diarahkan langsung ke tujuan terpilih.</span>
                  </div>
                </div>
              </section>

              <section class="card form-section mb-3" id="sec-konten">
                <div class="card-header">
                  <span class="form-section__icon tint-purple"><i class="bi bi-file-text"></i></span>
                  <div class="form-section__meta"><strong>Isi Halaman</strong><small>Teks, gambar, dan tabel</small></div>
                </div>
                <div class="card-body">
                  <label class="form-label req" for="fmIsi">Isi Halaman</label>
                  <textarea id="fmIsi" name="isi" rows="14" placeholder="Tulis isi halaman…">{{ $val('isi') }}</textarea>
                  <div class="invalid-feedback {{ $errors->has('isi') ? 'd-block' : '' }}" id="isiError">{{ $errors->first('isi') ?: 'Isi halaman wajib diisi.' }}</div>
                  <div class="form-hint">Skrip, formulir, dan sematan (iframe) otomatis dibuang saat disimpan.</div>
                </div>
              </section>

              <div class="form-actionbar">
                <span class="status-msg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
                <div class="d-flex gap-2">
                  <a href="{{ route('halaman-statis.index') }}" class="btn btn-ghost">Batal</a>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> {{ $ubah ? 'Perbarui Halaman' : 'Simpan Halaman' }}</button>
                </div>
              </div>
            </div>
          </div>
        </form>
@endsection

@push('styles')
  <meta name="sd-konten-css" content="{{ asset('assets/css/konten.css') }}" />
  <link href="{{ asset('assets/css/konten.css') }}" rel="stylesheet" />
  <style>
    .hs-tipe-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: .5rem;
    }
    .hs-tipe-item input {
      position: absolute; opacity: 0; pointer-events: none;
    }
    .hs-tipe-item label {
      display: flex; align-items: center; gap: .5rem;
      width: 100%; min-height: 44px;
      padding: .55rem .8rem; margin: 0;
      border-radius: 10px; border: 1px solid #e2e8f0;
      background: #f8fafc; color: #475569;
      font-size: .88rem; font-weight: 500;
      cursor: pointer; user-select: none;
      transition: background .15s ease, border-color .15s ease, color .15s ease, box-shadow .15s ease;
    }
    .hs-tipe-item label i { font-size: 1rem; flex: none; opacity: .85; }
    .hs-tipe-item label:hover {
      background: #fff; border-color: #cbd5e1; color: #0f172a;
    }
    .hs-tipe-item input:checked + label {
      background: #eef6f1; border-color: #198754; color: #146c43; font-weight: 600;
      box-shadow: 0 0 0 2px rgba(25, 135, 84, .12);
    }
    .hs-tipe-item input:checked + label i { opacity: 1; color: #198754; }
    .hs-cond.show { display: block; }
    .hs-cond .form-label { display: block; margin-bottom: .35rem; }
    .hs-cond .ts-wrapper { width: 100%; }
    .hs-tautan-info {
      display: flex; align-items: center; gap: .5rem;
      padding: .65rem .85rem; border-radius: 10px;
      background: #eef6f1; border: 1px solid rgba(25, 135, 84, .2);
      color: #146c43; font-size: .86rem; font-weight: 500;
    }
    @media (max-width: 575.98px) {
      .hs-tipe-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
  </style>
@endpush

@push('modals')
  @include('media._pemilih')
@endpush

@push('scripts')
  <script src="{{ asset('assets/vendor/tinymce-6.8.5/tinymce.min.js') }}"></script>
  <script src="{{ asset('assets/js/media-pemilih.js') }}"></script>
  <script src="{{ asset('assets/js/editor-komponen.js') }}"></script>
  <script src="{{ asset('assets/js/artikel-form.js') }}?v={{ filemtime(public_path('assets/js/artikel-form.js')) }}"></script>
  <script @nonce>
    (function () {
      const setDisabled = (el, disabled) => {
        if (!el) return;
        el.disabled = disabled;
        if (el.tomselect) {
          disabled ? el.tomselect.disable() : el.tomselect.enable();
        }
      };

      const infoMap = {
        "JDIH": "Pengunjung akan diarahkan langsung ke halaman publik JDIH (/jdih).",
        "SOTK": "Pengunjung akan diarahkan langsung ke bagan publik SOTK (/sotk).",
        "Beranda": "Pengunjung akan diarahkan langsung ke Beranda situs publik (/).",
      };

      const radios = Array.from(document.querySelectorAll('#hsTipeGroup input[name="tipe_tautan"]'));
      const grpKategori = document.getElementById("hsGrpKategori");
      const selKategori = document.getElementById("hsKategori");
      const grpLuar = document.getElementById("hsGrpLuar");
      const inpUrl = document.getElementById("hsUrl");
      const infoBox = document.getElementById("hsInfoStatis");
      const infoText = document.getElementById("hsInfoStatisTeks");
      const secKonten = document.getElementById("sec-konten");
      const navKonten = document.getElementById("navKonten");

      function sync() {
        const aktif = radios.find((r) => r.checked)?.value || "Konten";
        const isKategori = aktif === "Kategori Artikel";
        const isLuar = aktif === "Tautan Luar";
        const isKonten = aktif === "Konten";

        grpKategori?.classList.toggle("show", isKategori);
        if (selKategori) { selKategori.required = isKategori; setDisabled(selKategori, !isKategori); }

        grpLuar?.classList.toggle("show", isLuar);
        if (inpUrl) { inpUrl.required = isLuar; setDisabled(inpUrl, !isLuar); }

        if (infoBox && infoText) {
          const pesan = infoMap[aktif];
          infoBox.classList.toggle("d-none", !pesan);
          if (pesan) infoText.textContent = pesan;
        }

        secKonten?.classList.toggle("d-none", !isKonten);
        navKonten?.classList.toggle("d-none", !isKonten);
      }

      radios.forEach((r) => r.addEventListener("change", sync));
      document.addEventListener("DOMContentLoaded", () => {
        sync();
        setTimeout(sync, 0);
      });
    })();
  </script>
@endpush
