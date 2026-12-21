@extends('layouts.app')

@php
  $ubah = $artikel->exists;
  $val = fn (string $f, $d = '') => old($f, $artikel->getAttribute($f) ?? $d);
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
  $tglTerbit = old('tanggal_terbit', $artikel->tanggal_terbit?->toDateString());
  $status = old('status', $artikel->status ?? 'Draf');
  $tag = old('tag', $artikel->tag ?? []);
  $tag = is_array($tag) ? $tag : array_filter(array_map('trim', explode(',', (string) $tag)));
  [$stLabel, $stKelas] = $artikel->statusTampil();
  $basisUrl = rtrim(route('web.beranda'), '/').'/artikel/';
  $slugTerbuka = $errors->has('slug');
  $kosongSvg = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='320' height='200'><rect width='320' height='200' rx='16' fill='%23f0f2f4'/><circle cx='116' cy='82' r='22' fill='%23c7ced6'/><path d='M48 164l64-56 48 40 40-32 72 48z' fill='%23c7ced6'/></svg>";
@endphp

@section('title', ($ubah ? 'Ubah' : 'Tulis').' Artikel — Smart Desa')

@section('content')
        <div class="page-head">
          <div>
            <h1 id="pageTitle">{{ $ubah ? 'Ubah' : 'Tulis' }} <span>Artikel</span></h1>
            <p id="pageSubtitle">{{ $ubah ? 'Perbarui artikel lalu simpan. Perubahan langsung tampil di web bila artikel sudah terbit.' : 'Tulis berita, pengumuman, atau artikel untuk web publik desa.' }}</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            @if ($ubah && $artikel->isTayang())
              <a href="{{ $artikel->url }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-box-arrow-up-right"></i> Lihat di Web</a>
            @endif
            <a href="{{ route('artikel.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
          </div>
        </div>

        {{-- Draf lokal (simpan otomatis di peramban) --}}
        <div class="ae-pulih d-none" id="aePulih" role="status">
          <span class="ae-pulih__ikon"><i class="bi bi-clock-history"></i></span>
          <div class="flex-grow-1"><strong>Ada draf tersimpan otomatis</strong><small id="aePulihInfo">Perubahan yang belum disimpan ditemukan di peramban ini.</small></div>
          <button type="button" class="btn btn-soft btn-sm" id="aePulihYa"><i class="bi bi-arrow-counterclockwise"></i> Pulihkan</button>
          <button type="button" class="btn btn-ghost btn-sm" id="aePulihTidak">Abaikan</button>
        </div>

        <form id="artikelForm" method="post" enctype="multipart/form-data" novalidate
              action="{{ $ubah ? route('artikel.update', $artikel) : route('artikel.store') }}"
              data-pratinjau="{{ route('artikel.pratinjau') }}"
              data-draf-kunci="sd-artikel-{{ $artikel->id ?? 'baru' }}"
              data-diperbarui="{{ $artikel->updated_at?->getTimestampMs() ?? 0 }}">
          @csrf
          @if ($ubah) @method('PUT') <input type="hidden" name="artikel_id" value="{{ $artikel->id }}" /> @endif
          <input type="hidden" name="tetap_di_editor" id="fmTetap" value="0" />

          <div class="ae-layout">
            {{-- ================= KOLOM UTAMA ================= --}}
            <div class="ae-utama">
              {{-- 1. JUDUL, TAUTAN, RINGKASAN, ISI --}}
              <section class="card form-section mb-3" id="sec-konten">
                <div class="card-header">
                  <span class="form-section__icon tint-green"><i class="bi bi-pencil-square"></i></span>
                  <div class="form-section__meta"><strong>Konten Artikel</strong><small>Judul, tautan, ringkasan, dan isi lengkap</small></div>
                </div>
                <div class="card-body">
                  <div class="mb-2">
                    <div class="d-flex justify-content-between align-items-end">
                      <label class="form-label req" for="fmJudul">Judul Artikel</label>
                      <span class="ae-hitung" data-hitung-untuk="#fmJudul" data-ideal="40-70"></span>
                    </div>
                    <input type="text" class="form-control ae-judul {{ $err('judul') }}" id="fmJudul" name="judul" value="{{ $val('judul') }}" maxlength="200"
                           placeholder="Tulis judul yang jelas dan menarik…" required />
                    <x-ferr for="judul" pesan="Mohon masukkan judul artikel." />
                  </div>

                  {{-- Tautan permanen --}}
                  <div class="ae-tautan mb-3">
                    <div class="ae-tautan__baris @if ($slugTerbuka) d-none @endif" id="aeTautanBaca">
                      <i class="bi bi-link-45deg"></i>
                      <span class="ae-tautan__url mono">{{ $basisUrl }}<strong id="aeSlugTampil">{{ $val('slug') ?: 'slug-artikel' }}</strong></span>
                      <button type="button" class="btn btn-ghost btn-sm" id="aeSlugUbah"><i class="bi bi-pencil"></i> Ubah</button>
                      <button type="button" class="btn btn-ghost btn-sm" id="aeSlugSalin" data-basis="{{ $basisUrl }}" title="Salin tautan" aria-label="Salin tautan"><i class="bi bi-copy"></i></button>
                    </div>
                    <div class="@unless ($slugTerbuka) d-none @endunless" id="aeTautanEdit">
                      <label class="form-label req" for="fmSlug">Slug (URL)</label>
                      <div class="input-group has-validation">
                        <span class="input-group-text mono small">/artikel/</span>
                        <input type="text" class="form-control mono {{ $err('slug') }}" id="fmSlug" name="slug" value="{{ $val('slug') }}" maxlength="220"
                               placeholder="terisi-otomatis-dari-judul" pattern="[a-z0-9]+(-[a-z0-9]+)*" data-manual="{{ $ubah ? '1' : '' }}" required />
                        <button type="button" class="btn btn-soft" id="aeSlugOk"><i class="bi bi-check-lg"></i> OK</button>
                        <x-ferr for="slug" pesan="Slug wajib diisi (huruf kecil, angka, tanda hubung)." />
                      </div>
                      <div class="form-hint">Terisi otomatis dari judul. Harus unik.@if ($ubah) Mengubah slug akan mengubah alamat artikel yang sudah dibagikan.@endif</div>
                    </div>
                  </div>

                  <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-end">
                      <label class="form-label" for="fmRingkasan">Ringkasan</label>
                      <span class="ae-hitung" data-hitung-untuk="#fmRingkasan" data-ideal="120-160"></span>
                    </div>
                    <textarea class="form-control {{ $err('ringkasan') }}" id="fmRingkasan" name="ringkasan" rows="2" maxlength="300"
                              placeholder="1–2 kalimat inti berita untuk daftar artikel & hasil pencarian. Kosongkan untuk memakai awal isi.">{{ $val('ringkasan') }}</textarea>
                    <x-ferr for="ringkasan" />
                  </div>

                  <div>
                    <label class="form-label req" for="fmIsi">Isi Artikel</label>
                    <textarea id="fmIsi" name="isi" rows="12" placeholder="Tulis isi artikel di sini…">{{ $val('isi') }}</textarea>
                    <div class="invalid-feedback {{ $errors->has('isi') ? 'd-block' : '' }}" id="isiError">{{ $errors->first('isi') ?: 'Isi artikel wajib diisi.' }}</div>
                    {{-- Statistik tulisan (diperbarui saat mengetik) --}}
                    <div class="ae-statistik" id="aeStatistik">
                      <span><i class="bi bi-fonts"></i> <b data-stat="kata">0</b> kata</span>
                      <span><i class="bi bi-clock"></i> <b data-stat="menit">1</b> mnt baca</span>
                      <span><i class="bi bi-paragraph"></i> <b data-stat="paragraf">0</b> paragraf</span>
                      <span><i class="bi bi-type-h2"></i> <b data-stat="subjudul">0</b> subjudul</span>
                      <span><i class="bi bi-image"></i> <b data-stat="gambar">0</b> gambar</span>
                      <span><i class="bi bi-link"></i> <b data-stat="tautan">0</b> tautan</span>
                      <span class="ae-statistik__simpan" id="aeSimpanOtomatis"><i class="bi bi-cloud"></i> Draf otomatis aktif</span>
                    </div>
                    <div class="form-hint">Skrip, formulir, dan sematan (iframe) otomatis dibuang saat disimpan demi keamanan pengunjung web.</div>
                  </div>
                </div>
              </section>

              {{-- 2. SEO & PRATINJAU --}}
              <section class="card form-section mb-3" id="sec-seo">
                <div class="card-header">
                  <span class="form-section__icon tint-blue"><i class="bi bi-search"></i></span>
                  <div class="form-section__meta"><strong>SEO &amp; Pratinjau Tautan</strong><small>Tampilan artikel di Google dan saat dibagikan ke media sosial</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-12">
                      <label class="form-label" for="fmKataKunci">Kata Kunci Utama</label>
                      <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-key"></i></span>
                        <input type="text" class="form-control {{ $err('kata_kunci') }}" id="fmKataKunci" name="kata_kunci" value="{{ $val('kata_kunci') }}" maxlength="80"
                               placeholder="mis. musyawarah desa" />
                      </div>
                      <div class="form-hint">Frasa yang paling mungkin dicari warga. Dipakai untuk Analisis Konten di panel kanan.</div>
                      <x-ferr for="kata_kunci" />
                    </div>
                    <div class="col-12">
                      <div class="d-flex justify-content-between align-items-end">
                        <label class="form-label" for="fmMetaJudul">Judul SEO</label>
                        <span class="ae-hitung" data-hitung-untuk="#fmMetaJudul" data-ideal="40-60" data-cadangan="#fmJudul"></span>
                      </div>
                      <input type="text" class="form-control {{ $err('meta_judul') }}" id="fmMetaJudul" name="meta_judul" value="{{ $val('meta_judul') }}" maxlength="70"
                             placeholder="Kosongkan untuk memakai judul artikel" />
                      <x-ferr for="meta_judul" />
                    </div>
                    <div class="col-12">
                      <div class="d-flex justify-content-between align-items-end">
                        <label class="form-label" for="fmMetaDeskripsi">Deskripsi Meta</label>
                        <span class="ae-hitung" data-hitung-untuk="#fmMetaDeskripsi" data-ideal="120-160" data-cadangan="#fmRingkasan"></span>
                      </div>
                      <textarea class="form-control {{ $err('meta_deskripsi') }}" id="fmMetaDeskripsi" name="meta_deskripsi" rows="2" maxlength="170"
                                placeholder="Kosongkan untuk memakai ringkasan">{{ $val('meta_deskripsi') }}</textarea>
                      <x-ferr for="meta_deskripsi" />
                    </div>

                    <div class="col-12">
                      <div class="segmented mb-3" role="radiogroup" aria-label="Jenis pratinjau">
                        <input type="radio" name="ae_pratinjau" id="aePvGoogle" value="google" checked />
                        <label for="aePvGoogle"><i class="bi bi-google"></i> Google</label>
                        <input type="radio" name="ae_pratinjau" id="aePvSosial" value="sosial" />
                        <label for="aePvSosial"><i class="bi bi-share"></i> Media Sosial</label>
                      </div>
                      <div class="ae-serp" id="aePanelGoogle">
                        <div class="ae-serp__situs">
                          <span class="ae-serp__ikon"><img src="{{ $sistem->favicon_url ?? asset('favicon.ico') }}" alt="" /></span>
                          <span><b>{{ $desa->nama_desa ?? config('app.name') }}</b><small id="aeSerpUrl">{{ $basisUrl }}</small></span>
                        </div>
                        <div class="ae-serp__judul" id="aeSerpJudul">Judul artikel</div>
                        <div class="ae-serp__desk"><span class="text-muted-2" id="aeSerpTgl">{{ ($artikel->tanggal_terbit ?? today())->translatedFormat('d M Y') }}</span> — <span id="aeSerpDesk">Deskripsi artikel…</span></div>
                      </div>
                      <div class="ae-sosial d-none" id="aePanelSosial">
                        <img id="aeSosialGambar" src="{{ $artikel->gambar ? $artikel->sampul_url : $kosongSvg }}" alt="" />
                        <div class="ae-sosial__isi">
                          <small>{{ parse_url(route('web.beranda'), PHP_URL_HOST) }}</small>
                          <strong id="aeSosialJudul">Judul artikel</strong>
                          <span id="aeSosialDesk">Deskripsi artikel…</span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </section>
            </div>

            {{-- ================= PANEL SAMPING ================= --}}
            <aside class="ae-samping">
              {{-- Terbitkan --}}
              <section class="card ae-kotak mb-3" id="sec-terbit">
                <div class="ae-kotak__head">
                  <strong><i class="bi bi-send"></i> Terbitkan</strong>
                  <span class="badge-soft {{ $stKelas }}" id="aeStatusBadge">{{ $stLabel }}</span>
                </div>
                <div class="ae-kotak__body">
                  <label class="form-label req d-block">Status</label>
                  <div class="segmented ae-seg-penuh mb-3" role="radiogroup" aria-label="Status artikel">
                    <input type="radio" name="status" id="fmStDraf" value="Draf" @checked($status === 'Draf') />
                    <label for="fmStDraf"><i class="bi bi-pencil-square"></i> Draf</label>
                    <input type="radio" name="status" id="fmStTerbit" value="Terbit" @checked($status === 'Terbit') />
                    <label for="fmStTerbit"><i class="bi bi-globe2"></i> Terbit</label>
                  </div>

                  <label class="form-label" for="fmTglTerbit">Tanggal Terbit</label>
                  <div class="input-group js-datepicker has-validation" id="dp-fmTglTerbit" data-td-target-input="nearest" data-td-target-toggle="nearest">
                    <input type="text" class="form-control {{ $err('tanggal_terbit') }}" id="fmTglTerbit" name="tanggal_terbit" value="{{ $tglTerbit }}" data-td-target="#dp-fmTglTerbit" autocomplete="off" placeholder="yyyy-mm-dd" />
                    <span class="input-group-text" data-td-target="#dp-fmTglTerbit" data-td-toggle="datetimepicker" role="button"><i class="bi bi-calendar3"></i></span>
                    <x-ferr for="tanggal_terbit" />
                  </div>
                  <div class="form-hint mb-3" id="aeTglInfo">Kosongkan = tanggal saat diterbitkan. Tanggal mendatang = terjadwal.</div>

                  <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" role="switch" id="fmUtama" name="utama" value="1" @checked((bool) old('utama', $artikel->utama)) />
                    <label class="form-check-label" for="fmUtama">Artikel utama <small class="d-block text-muted-2">Tampil di sorotan beranda web</small></label>
                  </div>

                  <ul class="ae-meta">
                    @if ($ubah)
                      <li><i class="bi bi-calendar-plus"></i><span>Dibuat</span><b>{{ $artikel->created_at?->translatedFormat('d M Y, H:i') }}</b></li>
                      <li><i class="bi bi-arrow-repeat"></i><span>Diperbarui</span><b>{{ $artikel->updated_at?->diffForHumans() }}</b></li>
                      <li><i class="bi bi-eye"></i><span>Dilihat</span><b>{{ number_format($artikel->dilihat ?? 0, 0, ',', '.') }} kali</b></li>
                      @if ($artikel->user)<li><i class="bi bi-person-badge"></i><span>Dibuat oleh</span><b>{{ $artikel->user->name }}</b></li>@endif
                    @else
                      <li><i class="bi bi-info-circle"></i><span>Artikel baru, belum pernah disimpan.</span></li>
                    @endif
                  </ul>
                </div>
                <div class="ae-kotak__foot">
                  <button type="button" class="btn btn-ghost" id="aePratinjau" title="Lihat tampilan di web tanpa menyimpan"><i class="bi bi-eye"></i> Pratinjau</button>
                  <button type="submit" class="btn btn-ghost" id="aeSimpanLanjut" title="Simpan lalu tetap di editor"><i class="bi bi-floppy"></i> Simpan</button>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center justify-content-center gap-2" id="aeSimpanUtama" title="Simpan lalu kembali ke daftar artikel">
                    <i class="bi bi-send-check"></i> <span id="submitText">{{ $ubah ? 'Perbarui' : 'Simpan &amp; Tutup' }}</span>
                  </button>
                </div>
              </section>

              {{-- Analisis konten (SEO & keterbacaan) --}}
              <section class="card ae-kotak mb-3" id="sec-skor">
                <div class="ae-kotak__head"><strong><i class="bi bi-graph-up-arrow"></i> Analisis Konten</strong></div>
                <div class="ae-kotak__body">
                  <div class="ae-skor">
                    <div class="ae-skor__cincin" id="aeSkorCincin" style="--nilai: 0"><span id="aeSkorAngka">0</span></div>
                    <div>
                      <strong id="aeSkorLabel">Mulai menulis</strong>
                      <small class="d-block text-muted-2">Skor SEO &amp; keterbacaan (0–100). Sekadar panduan, tidak menghalangi penyimpanan.</small>
                    </div>
                  </div>
                  <ul class="ae-cek" id="aeCek"></ul>
                </div>
              </section>

              {{-- Kategori & tag --}}
              <section class="card ae-kotak mb-3" id="sec-kategori">
                <div class="ae-kotak__head"><strong><i class="bi bi-tags"></i> Kategori &amp; Tag</strong></div>
                <div class="ae-kotak__body">
                  <div class="mb-3">
                    <label class="form-label req" for="fmKategori">Kategori</label>
                    <select class="form-select {{ $err('kategori_id') }}" id="fmKategori" name="kategori_id" required>
                      <option value="" disabled @selected(! $val('kategori_id'))>- Pilih Kategori -</option>
                      @foreach ($kategori as $k)
                        <option value="{{ $k->id }}" data-aktif="{{ $k->isAktif() ? 1 : 0 }}" @selected((int) $val('kategori_id') === $k->id)>{{ $k->nama }}{{ $k->isAktif() ? '' : ' (nonaktif)' }}</option>
                      @endforeach
                    </select>
                    <x-ferr for="kategori_id" pesan="Pilih kategori." />
                  </div>
                  <div class="mb-3">
                    <label class="form-label" for="fmTag">Tag</label>
                    <input type="text" id="fmTag" name="tag" value="{{ implode(',', $tag) }}" placeholder="Ketik lalu Enter…" autocomplete="off"
                           data-saran="{{ json_encode($semuaTag) }}" class="form-control {{ $err('tag') }}" />
                    <div class="form-hint">Maks. 10 tag, mis. <em>APBDes</em>, <em>Posyandu</em>. Tampil di bawah artikel.</div>
                    @if ($errors->has('tag') || $errors->has('tag.*'))<div class="text-danger small mt-1">{{ $errors->first('tag') ?: $errors->first('tag.*') }}</div>@endif
                  </div>
                  <div>
                    <label class="form-label" for="fmPenulis">Penulis</label>
                    <div class="input-group">
                      <span class="input-group-text"><i class="bi bi-person"></i></span>
                      <input type="text" class="form-control {{ $err('penulis') }}" id="fmPenulis" name="penulis" value="{{ $val('penulis') }}" maxlength="100" />
                    </div>
                    <x-ferr for="penulis" />
                  </div>
                </div>
              </section>

              {{-- Gambar sampul --}}
              <section class="card ae-kotak mb-3" id="sec-gambar">
                <div class="ae-kotak__head"><strong><i class="bi bi-image"></i> Gambar Sampul</strong></div>
                <div class="ae-kotak__body">
                  <div class="ae-sampul">
                    <img id="coverPreview" alt="Pratinjau gambar sampul" data-kosong="{{ $kosongSvg }}"
                         src="{{ $artikel->gambar ? $artikel->sampul_url : $kosongSvg }}" />
                  </div>
                  <div class="d-grid gap-2 mt-2">
                    <button type="button" class="btn btn-soft btn-sm btn-media-pilih" data-pilih-media data-input="#fmGambarMedia" data-preview="#coverPreview" data-folder="Artikel"><i class="bi bi-images"></i> Pilih dari Media Library</button>
                    <label class="btn btn-ghost btn-sm mb-0" for="fmGambar"><i class="bi bi-upload"></i> {{ $artikel->gambar ? 'Unggah Gambar Lain' : 'Unggah dari Komputer' }}</label>
                  </div>
                  <input type="file" id="fmGambar" name="gambar" accept="image/jpeg,image/png,image/webp" class="d-none" />
                  <input type="hidden" id="fmGambarMedia" name="gambar_media" value="{{ old('gambar_media') }}" />
                  @if ($artikel->gambar)
                    <div class="form-check mt-2">
                      <input class="form-check-input" type="checkbox" id="fmHapusGambar" name="hapus_gambar" value="1" @checked(old('hapus_gambar')) />
                      <label class="form-check-label small" for="fmHapusGambar">Hapus gambar sampul</label>
                    </div>
                  @endif
                  @error('gambar')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                  <label class="form-label mt-3" for="fmKetGambar">Keterangan Foto</label>
                  <input type="text" class="form-control {{ $err('keterangan_gambar') }}" id="fmKetGambar" name="keterangan_gambar" value="{{ $val('keterangan_gambar') }}" maxlength="200"
                         placeholder="mis. Suasana musyawarah di balai desa" />
                  <div class="form-hint">Tampil di bawah foto &amp; jadi teks alternatif. JPG/PNG/WEBP maks. 2 MB, rasio 16:10. Unggahan otomatis masuk Media Library.</div>
                  <x-ferr for="keterangan_gambar" />
                </div>
              </section>
            </aside>
          </div>
        </form>
@endsection

@push('styles')
  <meta name="sd-konten-css" content="{{ asset('assets/css/konten.css') }}" />
  <link href="{{ asset('assets/css/konten.css') }}" rel="stylesheet" />
@endpush

@push('modals')
  @include('media._pemilih')
@endpush

@push('scripts')
  <script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.5/tinymce.min.js"></script>
  <script src="{{ asset('assets/js/media-pemilih.js') }}"></script>
  <script src="{{ asset('assets/js/editor-komponen.js') }}"></script>
  <script src="{{ asset('assets/js/artikel-form.js') }}"></script>
  <script src="{{ asset('assets/js/artikel-editor.js') }}"></script>
@endpush
