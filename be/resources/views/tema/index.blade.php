@extends('layouts.app')

@section('title', 'Tema Web — Smart Desa')

@php
  $bolehUbah = auth()->user()?->can('pengaturan.ubah');
  $ta = $aktif['tema'];
  $nilaiForm = [
      'warna' => array_merge($aktif['nilai']['warna'], (array) old('warna', [])),
      'font' => array_merge($aktif['nilai']['font'], (array) old('font', [])),
      'radius' => (int) old('radius', $aktif['nilai']['radius']),
  ];
  $labelWarna = [
      'utama' => ['Warna Utama', 'Tombol, tautan, ikon, label kategori'],
      'utama_2' => ['Warna Kedua', 'Gradasi & garis bawah navbar'],
      'gelap' => ['Warna Gelap', 'Navbar, band judul, footer'],
      'aksen' => ['Warna Aksen', 'Sekilas info & sorotan'],
      'latar' => ['Warna Latar', 'Latar seksi selang-seling'],
  ];
  $fontSemua = 'https://fonts.googleapis.com/css2?'.collect($font)->map(fn ($f) => 'family='.str_replace(' ', '+', $f).':wght@'.(\App\Support\Tema\Tema::BERAT_FONT[$f] ?? '400;700'))->implode('&').'&display=swap';
  $tglLisensi = fn ($d) => $d ? \Carbon\Carbon::parse($d)->translatedFormat('d M Y') : 'Selamanya';
@endphp

@push('styles')
  <link href="{{ $fontSemua }}" rel="stylesheet" />
@endpush

@section('content')
        <div class="page-head">
          <div>
            <h1>Tema <span>Web</span></h1>
            <p>Atur tampilan web publik desa: pilih tema, pratinjau sebelum dipakai, lalu sesuaikan warna, font, dan kelengkungan sudut.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('web.beranda') }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-box-arrow-up-right"></i> Lihat Situs</a>
            @if ($bolehUbah)
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="collapse" data-bs-target="#pasangPanel" aria-expanded="{{ $errors->has('paket') ? 'true' : 'false' }}" aria-controls="pasangPanel"><i class="bi bi-file-earmark-zip"></i> Pasang Tema (.zip)</button>
            @endif
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif
        @if ($terpakai->catatan)
          <div class="alert alert-warning d-flex align-items-center gap-2" role="alert"><i class="bi bi-exclamation-triangle-fill"></i> {{ $terpakai->catatan }} Web sementara memakai tema Hijau Desa.</div>
        @endif

        {{-- Statistik --}}
        <div class="row g-3 mb-4">
          <div class="col-6 col-lg-3">
            <div class="stat-chip"><span class="stat-chip__icon tint-green"><i class="bi bi-palette"></i></span>
              <div><div class="stat-chip__value">{{ $stats['total'] }}</div><div class="stat-chip__label">Tema Terpasang</div></div></div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip"><span class="stat-chip__icon tint-amber"><i class="bi bi-gem"></i></span>
              <div><div class="stat-chip__value">{{ $stats['premium'] }}</div><div class="stat-chip__label">Tema Premium</div></div></div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip"><span class="stat-chip__icon tint-blue"><i class="bi bi-patch-check"></i></span>
              <div><div class="stat-chip__value">{{ $stats['berlisensi'] }}</div><div class="stat-chip__label">Premium Berlisensi</div></div></div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip"><span class="stat-chip__icon tint-purple"><i class="bi bi-globe2"></i></span>
              <div class="min-w-0"><div class="stat-chip__value tm-domain text-truncate">{{ $domain }}</div><div class="stat-chip__label">Domain Lisensi</div></div></div>
          </div>
        </div>

        {{-- Pasang paket .zip --}}
        @if ($bolehUbah)
          <div class="collapse {{ $errors->has('paket') ? 'show' : '' }} mb-4" id="pasangPanel">
            <form class="card" method="post" action="{{ route('tema.unggah') }}" enctype="multipart/form-data" id="pasangForm">
              @csrf
              <div class="card-body">
                <div class="row g-4 align-items-center">
                  <div class="col-lg-7">
                    <label class="media-drop" for="tmPaket" id="tmDrop">
                      <i class="bi bi-file-earmark-zip"></i>
                      <strong id="tmPaketNama">Tarik &amp; lepas paket tema (.zip) ke sini</strong>
                      <span>atau klik untuk memilih · maks. {{ (int) (config('tema.maks_zip_kb') / 1024) }} MB · berisi theme.json + tema.css</span>
                      <input type="file" id="tmPaket" name="paket" accept=".zip,application/zip" class="visually-hidden" />
                    </label>
                    @error('paket')<div class="text-danger small mt-2"><i class="bi bi-x-circle"></i> {{ $message }}</div>@enderror
                  </div>
                  <div class="col-lg-5">
                    <ul class="tm-aturan">
                      <li><i class="bi bi-shield-check"></i> Hanya berkas statis: json, css, gambar, font. PHP &amp; JavaScript ditolak.</li>
                      <li><i class="bi bi-arrow-repeat"></i> Slug yang sama → tema diperbarui ke versi baru, penyesuaian tetap.</li>
                      <li><i class="bi bi-gem"></i> Tema premium butuh kode lisensi dari penjual setelah dipasang.</li>
                    </ul>
                    <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2" id="tmPasang" disabled><i class="bi bi-upload"></i> Pasang Tema</button>
                  </div>
                </div>
              </div>
            </form>
          </div>
        @endif

        {{-- Tema yang sedang dipakai --}}
        <section class="card tm-aktif mb-4" id="temaAktif">
          <div class="row g-0">
            <div class="col-lg-5 tm-aktif__pratinjau">
              @include('tema._mock', ['nilai' => $aktif['nilai'], 'tema' => $ta])
            </div>
            <div class="col-lg-7">
              <div class="tm-aktif__isi">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                  <span class="badge-soft is-active"><i class="bi bi-check2-circle"></i> Sedang dipakai</span>
                  @if ($ta->premium)<span class="badge-soft tm-premium"><i class="bi bi-gem"></i> Premium</span>@else<span class="badge-soft is-info">Gratis</span>@endif
                  @if ($aktif['disesuaikan'])<span class="badge-soft is-purple"><i class="bi bi-sliders"></i> Disesuaikan</span>@endif
                </div>
                <h2 class="tm-aktif__nama">{{ $ta->nama }}</h2>
                <div class="tm-meta">v{{ $ta->versi }} · oleh {{ $ta->penulis }} · {{ $ta->sumber === 'bawaan' ? 'Tema bawaan' : 'Dipasang dari .zip' }}</div>
                <p class="tm-aktif__desk">{{ $ta->deskripsi }}</p>
                @if ($ta->fitur)
                  <div class="tm-fitur">@foreach ($ta->fitur as $f)<span><i class="bi bi-check2"></i> {{ $f }}</span>@endforeach</div>
                @endif
                @if ($ta->premium && ($aktif['lisensi']['ok'] ?? false))
                  @php $ld = $aktif['lisensi']['data']; @endphp
                  <ul class="tm-lisensi">
                    <li><i class="bi bi-person-check"></i><span>Pemegang lisensi</span><b>{{ $ld['p'] ?? '-' }}</b></li>
                    <li><i class="bi bi-globe2"></i><span>Domain</span><b>{{ $ld['d'] }}</b></li>
                    <li><i class="bi bi-calendar-check"></i><span>Berlaku sampai</span><b>{{ $tglLisensi($ld['s'] ?? null) }}</b></li>
                  </ul>
                @endif
                <div class="d-flex flex-wrap gap-2 mt-3">
                  @if ($bolehUbah)<a href="#sesuaikan" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-sliders"></i> Sesuaikan Tampilan</a>@endif
                  <a href="{{ route('web.beranda') }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-eye"></i> Lihat di Web</a>
                </div>
              </div>
            </div>
          </div>
        </section>

        {{-- Koleksi tema --}}
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
          <div>
            <h2 class="tm-judul-seksi mb-0">Koleksi Tema</h2>
            <small class="text-muted-2">Pratinjau menampilkan web dengan tema tersebut hanya untuk Anda — pengunjung tetap melihat tema aktif.</small>
          </div>
          <div class="segmented" role="radiogroup" aria-label="Saring tema">
            <input type="radio" name="tm_saring" id="tmSemua" value="" checked /><label for="tmSemua">Semua</label>
            <input type="radio" name="tm_saring" id="tmGratis" value="gratis" /><label for="tmGratis">Gratis</label>
            <input type="radio" name="tm_saring" id="tmPremium" value="premium" /><label for="tmPremium"><i class="bi bi-gem"></i> Premium</label>
          </div>
        </div>

        <div class="tm-grid mb-4" id="tmGrid">
          @foreach ($daftar as $d)
            @php $t = $d['tema']; $lis = $d['lisensi']; @endphp
            <article class="tm-kartu {{ $d['aktif'] ? 'is-aktif' : '' }}" id="tema-{{ $t->slug }}" data-jenis="{{ $t->premium ? 'premium' : 'gratis' }}">
              <div class="tm-kartu__pratinjau">
                @include('tema._mock', ['nilai' => $d['nilai'], 'tema' => $t])
                <div class="tm-kartu__lencana">
                  @if ($d['aktif'])<span class="badge-soft is-active"><i class="bi bi-check2-circle"></i> Dipakai</span>@endif
                  @if ($t->premium)
                    <span class="badge-soft tm-premium"><i class="bi bi-gem"></i> Premium</span>
                  @else
                    <span class="badge-soft is-info">Gratis</span>
                  @endif
                </div>
                @if ($t->premium && ! $d['boleh'])<span class="tm-kunci" title="Butuh lisensi"><i class="bi bi-lock-fill"></i></span>@endif
              </div>
              <div class="tm-kartu__isi">
                <div class="d-flex align-items-start justify-content-between gap-2">
                  <div class="min-w-0">
                    <h3 class="tm-kartu__nama">{{ $t->nama }}</h3>
                    <div class="tm-meta">v{{ $t->versi }} · {{ $t->penulis }}</div>
                  </div>
                  <div class="tm-warna" title="Palet warna">
                    @foreach (['utama', 'utama_2', 'gelap', 'aksen'] as $k)<i style="background: {{ $t->warna[$k] }}"></i>@endforeach
                  </div>
                </div>
                <p class="tm-kartu__desk">{{ $t->deskripsi }}</p>
                @if ($t->premium)
                  <div class="tm-status-lisensi {{ $d['boleh'] ? 'is-ok' : ($lis ? 'is-bad' : '') }}">
                    @if ($d['boleh'])
                      <i class="bi bi-patch-check-fill"></i> Berlisensi · {{ $lis['data']['d'] }} · s/d {{ $tglLisensi($lis['data']['s'] ?? null) }}
                    @elseif ($lis)
                      <i class="bi bi-x-octagon-fill"></i> {{ $lis['pesan'] }}
                    @else
                      <i class="bi bi-lock"></i> Belum berlisensi @if ($t->harga) · <strong>{{ $t->harga }}</strong>@endif
                    @endif
                  </div>
                @endif
              </div>
              <div class="tm-kartu__aksi">
                @if (! $d['aktif'])
                  <a href="{{ route('tema.pratinjau', $t->slug) }}" target="_blank" class="btn btn-ghost btn-sm"><i class="bi bi-eye"></i> Pratinjau</a>
                @endif
                @if ($bolehUbah)
                  @if ($d['aktif'])
                    <a href="#sesuaikan" class="btn btn-soft btn-sm flex-grow-1"><i class="bi bi-sliders"></i> Sesuaikan</a>
                  @elseif ($d['boleh'])
                    <form method="post" action="{{ route('tema.aktifkan', $t->slug) }}" class="flex-grow-1" data-konfirmasi="Ganti tampilan web desa menjadi tema {{ $t->nama }}? Pengunjung langsung melihat tema baru.">
                      @csrf @method('PUT')
                      <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-check2-circle"></i> Aktifkan</button>
                    </form>
                  @else
                    <button type="button" class="btn btn-soft btn-sm flex-grow-1 tm-btn-lisensi" data-bs-toggle="modal" data-bs-target="#lisensiModal"
                            data-slug="{{ $t->slug }}" data-nama="{{ $t->nama }}" data-aksi="{{ route('tema.lisensi', $t->slug) }}"><i class="bi bi-key"></i> Masukkan Lisensi</button>
                  @endif
                  @if ($t->premium || $t->sumber === 'unggahan')
                    <div class="dropdown">
                      <button class="btn btn-ghost btn-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Aksi lain"><i class="bi bi-three-dots-vertical"></i></button>
                      <ul class="dropdown-menu dropdown-menu-end">
                        @if ($t->premium)
                          <li><button type="button" class="dropdown-item tm-btn-lisensi" data-bs-toggle="modal" data-bs-target="#lisensiModal" data-slug="{{ $t->slug }}" data-nama="{{ $t->nama }}" data-aksi="{{ route('tema.lisensi', $t->slug) }}"><i class="bi bi-key"></i> {{ $lis ? 'Ganti Kode Lisensi' : 'Masukkan Lisensi' }}</button></li>
                          @if ($t->tautanBeli)<li><a class="dropdown-item" href="{{ $t->tautanBeli }}" target="_blank" rel="noopener"><i class="bi bi-cart"></i> Beli Lisensi</a></li>@endif
                        @endif
                        @if ($t->sumber === 'unggahan' && ! $d['aktif'])
                          <li><hr class="dropdown-divider" /></li>
                          <li>
                            <form method="post" action="{{ route('tema.destroy', $t->slug) }}" data-konfirmasi="Hapus tema {{ $t->nama }} dari aplikasi? Berkas tema &amp; lisensinya ikut dihapus." data-bahaya="1">
                              @csrf @method('DELETE')
                              <button type="submit" class="dropdown-item text-danger"><i class="bi bi-trash"></i> Hapus Tema</button>
                            </form>
                          </li>
                        @endif
                      </ul>
                    </div>
                  @endif
                @endif
              </div>
            </article>
          @endforeach
        </div>

        {{-- Sesuaikan tema aktif --}}
        @if ($bolehUbah)
          <section class="card form-section mb-4" id="sesuaikan">
            <div class="card-header">
              <span class="form-section__icon tint-purple"><i class="bi bi-sliders"></i></span>
              <div class="form-section__meta"><strong>Sesuaikan {{ $ta->nama }}</strong><small>Ubah warna, font, dan sudut. Pratinjau di kanan berubah langsung; web berubah setelah disimpan.</small></div>
            </div>
            <div class="card-body">
              <div class="row g-4">
                <div class="col-xl-7">
                  <form method="post" action="{{ route('tema.opsi', $ta->slug) }}" id="opsiForm" novalidate>
                    @csrf @method('PUT')
                    <div class="tm-subjudul"><i class="bi bi-palette2"></i> Warna</div>
                    <div class="row g-3 mb-3">
                      @foreach ($labelWarna as $k => [$label, $hint])
                        <div class="col-sm-6">
                          <label class="form-label" for="tmW-{{ $k }}">{{ $label }}</label>
                          <div class="tm-warna-input">
                            <input type="color" class="form-control form-control-color" id="tmW-{{ $k }}" value="{{ $nilaiForm['warna'][$k] }}" data-warna="{{ $k }}" aria-label="{{ $label }}" />
                            <input type="text" class="form-control mono {{ $errors->has('warna.'.$k) ? 'is-invalid' : '' }}" name="warna[{{ $k }}]" value="{{ $nilaiForm['warna'][$k] }}" maxlength="7" pattern="#[0-9a-fA-F]{6}" data-hex="{{ $k }}" data-asli="{{ $ta->warna[$k] }}" required />
                            <button type="button" class="btn btn-ghost btn-sm" data-asal="{{ $k }}" title="Kembalikan warna asli tema" aria-label="Kembalikan warna asli"><i class="bi bi-arrow-counterclockwise"></i></button>
                          </div>
                          <div class="form-hint">{{ $hint }}</div>
                        </div>
                      @endforeach
                    </div>

                    <div class="tm-subjudul"><i class="bi bi-fonts"></i> Tipografi</div>
                    <div class="row g-3 mb-3">
                      @foreach (['judul' => 'Font Judul', 'isi' => 'Font Isi'] as $k => $label)
                        <div class="col-sm-6">
                          <label class="form-label" for="tmF-{{ $k }}">{{ $label }}</label>
                          <select class="form-select" id="tmF-{{ $k }}" name="font[{{ $k }}]" data-font="{{ $k }}">
                            @foreach ($font as $f)
                              <option value="{{ $f }}" style="font-family: '{{ $f }}'" @selected($nilaiForm['font'][$k] === $f)>{{ $f }}{{ $ta->font[$k] === $f ? ' (asli)' : '' }}</option>
                            @endforeach
                          </select>
                          <div class="tm-contoh-font" data-contoh-font="{{ $k }}" style="font-family: '{{ $nilaiForm['font'][$k] }}'">{{ $k === 'judul' ? 'Musyawarah Desa 2026' : 'Pemerintah desa mengundang seluruh warga.' }}</div>
                        </div>
                      @endforeach
                    </div>

                    <div class="tm-subjudul"><i class="bi bi-bounding-box-circles"></i> Sudut</div>
                    <div class="d-flex align-items-center gap-3 mb-1">
                      <input type="range" class="form-range" min="0" max="32" step="2" name="radius" id="tmRadius" value="{{ $nilaiForm['radius'] }}" />
                      <span class="tm-radius-nilai mono" id="tmRadiusNilai">{{ $nilaiForm['radius'] }}px</span>
                    </div>
                    <div class="d-flex justify-content-between small text-muted-2 mb-4"><span>Tegas</span><span>Lembut</span><span>Bulat</span></div>

                    <div class="d-flex flex-wrap gap-2">
                      <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-floppy"></i> Simpan Penyesuaian</button>
                      <button type="button" class="btn btn-ghost" id="tmUrungkan"><i class="bi bi-arrow-counterclockwise"></i> Urungkan</button>
                    </div>
                  </form>
                  @if ($aktif['disesuaikan'])
                    <form method="post" action="{{ route('tema.reset', $ta->slug) }}" class="mt-2" data-konfirmasi="Kembalikan {{ $ta->nama }} ke warna, font, dan sudut aslinya?">
                      @csrf @method('PUT')
                      <button type="submit" class="btn btn-link btn-sm text-danger px-0"><i class="bi bi-bootstrap-reboot"></i> Kembalikan ke tampilan asli tema</button>
                    </form>
                  @endif
                </div>
                <div class="col-xl-5">
                  <div class="tm-langsung">
                    <div class="tm-langsung__label"><i class="bi bi-display"></i> Pratinjau langsung</div>
                    @include('tema._mock', ['nilai' => $nilaiForm, 'tema' => $ta, 'id' => 'tmMockLangsung'])
                  </div>
                </div>
              </div>
            </div>
          </section>
        @endif

        {{-- Panduan paket tema (untuk pembuat/penjual tema) --}}
        <section class="card mb-4">
          <div class="card-header d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2"><span class="form-section__icon tint-blue"><i class="bi bi-box-seam"></i></span>
              <div class="form-section__meta"><strong>Panduan Paket Tema</strong><small>Struktur .zip untuk membuat & menjual tema premium</small></div></div>
            <button class="btn btn-ghost btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#panduanTema" aria-expanded="false" aria-controls="panduanTema">Tampilkan <i class="bi bi-chevron-down"></i></button>
          </div>
          <div class="collapse" id="panduanTema">
            <div class="card-body">
              <div class="row g-4">
                <div class="col-lg-5">
                  <pre class="tm-kode mono">nama-tema.zip
└── nama-tema/
    ├── theme.json   ← wajib
    ├── tema.css     ← gaya tambahan
    └── aset/        ← gambar &amp; font
        └── motif.svg</pre>
                  <ul class="tm-aturan mt-3">
                    <li><i class="bi bi-brush"></i> <span>Pakai token <code>--ws-green</code>, <code>--ws-dark</code>, <code>--ws-amber</code>, <code>--ws-radius</code>, <code>--ws-font-judul</code> agar penyesuaian warna/font dari admin tetap berlaku.</span></li>
                    <li><i class="bi bi-bullseye"></i> <span>Awali selektor dengan <code>.tema-&lt;slug&gt;</code>, mis. <code>.tema-senja .ws-nav</code>.</span></li>
                    <li><i class="bi bi-image"></i> <span>Aset dipanggil relatif dari CSS: <code>url(aset/motif.svg)</code>.</span></li>
                    <li><i class="bi bi-file-earmark-zip"></i> <span>Bungkus &amp; periksa paket: <code>php artisan tema:paket ../../tema-premium/senja</code> → <code>dist/senja-1.0.0.zip</code>.</span></li>
                    <li><i class="bi bi-key"></i> <span>Penjual menerbitkan lisensi per domain: <code>php artisan tema:lisensi senja sukamaju.desa.id --pembeli="Desa Sukamaju"</code>.</span></li>
                    <li><i class="bi bi-shield-lock"></i> <span>Simpan sumber tema premium <strong>di luar repo aplikasi</strong> agar tidak ikut terbagi ke desa lain.</span></li>
                  </ul>
                </div>
                <div class="col-lg-7">
<pre class="tm-kode mono">{
  "nama": "Senja Nusantara",
  "slug": "senja",
  "versi": "1.0.0",
  "penulis": "Studio Anda",
  "deskripsi": "Hangat & elegan bernuansa senja.",
  "premium": true,
  "harga": "Rp 750.000",
  "tautan_beli": "https://toko-anda.id/senja",
  "fitur": ["Navbar kaca terang", "Judul serif"],
  "warna": { "utama": "#c2410c", "utama_2": "#f59e0b",
             "gelap": "#3b1206", "aksen": "#eab308", "latar": "#fff8f1" },
  "font": { "isi": "Plus Jakarta Sans", "judul": "Playfair Display" },
  "radius": 22,
  "pratinjau": { "navbar": "terang" }
}</pre>
                  <div class="form-hint">Font yang didukung: {{ implode(', ', $font) }}.</div>
                </div>
              </div>
            </div>
          </div>
        </section>
@endsection

@push('modals')
  <div class="modal fade" id="lisensiModal" tabindex="-1" aria-labelledby="lisensiJudul" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form class="modal-content" method="post" action="{{ session('modal_lisensi') ? route('tema.lisensi', session('modal_lisensi')) : '#' }}" id="lisensiForm" novalidate>
        @csrf @method('PUT')
        <div class="modal-header">
          <h5 class="modal-title d-flex align-items-center gap-2" id="lisensiJudul"><i class="bi bi-key text-success"></i> Lisensi <span id="lisensiNama">{{ session('modal_lisensi') ? \App\Support\Tema\KatalogTema::cari(session('modal_lisensi'))?->nama : 'Tema' }}</span></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="tm-lisensi-info">
            <i class="bi bi-info-circle"></i>
            <span>Tempel kode lisensi yang Anda terima dari penjual tema. Lisensi terikat ke domain <strong class="mono">{{ $domain }}</strong>.</span>
          </div>
          <label class="form-label req" for="lisensiKode">Kode Lisensi</label>
          <textarea class="form-control mono {{ $errors->has('kode') ? 'is-invalid' : '' }}" id="lisensiKode" name="kode" rows="5" placeholder="SDT1.xxxxx.xxxxx" required>{{ old('kode') }}</textarea>
          <div class="invalid-feedback">{{ $errors->first('kode') ?: 'Tempel kode lisensi.' }}</div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-patch-check"></i> Periksa &amp; Simpan</button>
        </div>
      </form>
    </div>
  </div>
  @if (session('modal_lisensi'))
    <script @nonce>document.addEventListener("DOMContentLoaded", () => bootstrap.Modal.getOrCreateInstance(document.getElementById("lisensiModal")).show());</script>
  @endif
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/tema.js') }}"></script>
@endpush
