@extends('layouts.web')

@php
  $desa = \App\Models\IdentitasDesa::ambil();
  $web = \App\Models\PengaturanWeb::ambil();
  $namaDesa = $desa->nama_desa ? $desa->sebutan_desa.' '.$desa->nama_desa : 'Smart Desa';
  $info = $web->daftarInfo();
@endphp

@section('body_class', 'ws-beranda')

@section('content')
  {{-- ===== Hero: logo, judul (efek ketik), wilayah, cari ringkas, pintasan kartu putih ===== --}}
  @php
    $judulHero = trim(($web->judul_hero ?: 'Sistem Informasi Desa').' '.($desa->nama_desa ?: ''));
    $wilayahHero = collect([$desa->nama_kecamatan ? 'Kec. '.$desa->nama_kecamatan : null, $desa->nama_kabupaten ? 'Kab. '.$desa->nama_kabupaten : null])->filter()->implode(' ');
  @endphp
  <section class="ws-hero">
    @if ($web->gambar_hero_url)
      <img class="ws-hero__bg" src="{{ $web->gambar_hero_url }}" alt="" />
    @endif
    <div class="ws-hero__isi">
      <div class="container">
        <img class="ws-hero__logo ws-masuk" style="--i:0" src="{{ $desa->logo_url ?? asset('assets/img/logo-icon.png') }}" alt="Logo {{ $namaDesa }}" />
        <h1 class="ws-hero__judul ws-masuk" style="--i:1" aria-label="{{ $judulHero }}"><span data-ketik aria-hidden="true">{{ $judulHero }}</span><span class="ws-kursor" aria-hidden="true">|</span></h1>
        @if ($wilayahHero)
          <div class="ws-hero__wilayah ws-masuk" style="--i:2">{{ $wilayahHero }}</div>
        @endif

        <form class="ws-cari ws-masuk" style="--i:3" action="{{ route('web.berita') }}" method="get" role="search">
          <label for="wsCari" class="visually-hidden">Cari berita</label>
          <input type="search" id="wsCari" name="q" placeholder="Cari..." maxlength="100" />
          <button type="submit" aria-label="Cari"><i class="bi bi-search"></i></button>
        </form>

        <nav class="ws-pintas" aria-label="Pintasan" data-animasi-anak="masuk" data-jeda-awal="550">
          @foreach ($pintasan as [$judul, $url, $ikon, $warna])
            <a href="{{ $url }}">@include('web._ikon-desa', ['nama' => $ikon, 'warna' => $warna])<span>{{ $judul }}</span></a>
          @endforeach
        </nav>
      </div>
    </div>
  </section>

  {{-- ===== Sekilas info ===== --}}
  @if ($info)
    <div class="ws-ticker" role="region" aria-label="Sekilas info">
      <div class="ws-ticker__label"><i class="bi bi-megaphone-fill"></i> Sekilas Info</div>
      <div class="ws-ticker__jalur">
        <div class="ws-ticker__isi">
          @foreach ($info as $baris)
            <span>{{ $baris }}</span>
          @endforeach
        </div>
      </div>
    </div>
  @endif

  {{-- ===== Berita & Pengumuman (slider + daftar bernomor) ===== --}}
  <section class="ws-section ws-latar ws-latar--kabar">
    <div class="container">
      <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4" data-animasi="naik">
        <div>
          <span class="ws-eyebrow"><i class="bi bi-newspaper"></i> Kabar Desa</span>
          <h2 class="ws-title mb-0">Berita &amp; Pengumuman</h2>
        </div>
        <a href="{{ route('web.berita') }}" class="ws-btn ws-btn--outline">Lihat Semua Berita <i class="bi bi-arrow-right"></i></a>
      </div>

      @if ($sorotan->isEmpty())
        <div class="ws-kosong"><i class="bi bi-newspaper"></i>Belum ada berita yang diterbitkan.</div>
      @else
        <div class="row g-4">
          <div class="col-lg-7" data-animasi="kiri">
            @include('web._slider', ['sorotan' => $sorotan, 'id' => 'sorotanBeranda'])
          </div>
          <div class="col-lg-5" data-animasi="kanan" data-jeda="150">
            <div class="ws-tabs" data-tabs role="tablist">
              <button type="button" class="active" data-tab="#tabTerbaru" role="tab" aria-selected="true">Terbaru</button>
              @if ($kategoriPengumuman)
                <button type="button" data-tab="#tabPengumuman" role="tab" aria-selected="false">{{ $kategoriPengumuman->nama }}</button>
              @endif
            </div>
            <div id="tabTerbaru" role="tabpanel">
              @include('web._nomor', ['daftar' => $terbaru])
            </div>
            @if ($kategoriPengumuman)
              <div id="tabPengumuman" role="tabpanel" hidden>
                @include('web._nomor', ['daftar' => $pengumuman, 'kosong' => 'Belum ada pengumuman.'])
              </div>
            @endif
          </div>
        </div>
      @endif
    </div>
  </section>

  {{-- ===== Serba serbi desa ===== --}}
  <section class="ws-section ws-section--alt ws-latar ws-latar--desa">
    <div class="container">
      <div class="row g-4 align-items-stretch">
        <div class="col-lg-4" data-animasi="kiri">
          <span class="ws-eyebrow"><i class="bi bi-stars"></i> Tentang Desa</span>
          <h2 class="ws-title">{{ $web->judul_sambutan ?: 'Serba Serbi Desa' }}</h2>
          @if ($web->sambutan)
            <p class="ws-lead">{!! nl2br(e($web->sambutan)) !!}</p>
          @endif
          @if ($desa->nama_kepala_desa)
            <p class="mb-4"><strong>{{ $desa->nama_kepala_desa }}</strong><br /><small class="text-muted">Kepala {{ $desa->sebutan_desa }}</small></p>
          @endif
          <a href="{{ route('web.berita') }}" class="ws-btn ws-btn--primary">Jelajahi Kabar Desa <i class="bi bi-arrow-right"></i></a>
        </div>

        <div class="{{ $statistik ? 'col-md-6 col-lg-4' : 'col-lg-8' }}" data-animasi="naik" data-jeda="100">
          <div class="ws-kartu">
            <h3><i class="bi bi-tags"></i> Kategori Berita</h3>
            @if ($kategori->isEmpty())
              <p class="text-muted small mb-0">Belum ada kategori.</p>
            @else
              <ul class="ws-kat-list">
                @foreach ($kategori as $k)
                  <li><a href="{{ route('web.kategori', $k->slug) }}">{{ $k->nama }} <span class="badge rounded-pill">{{ $k->tayang_count }}</span></a></li>
                @endforeach
              </ul>
            @endif
          </div>
        </div>

        @if ($statistik)
          @php $tot = max(1, $statistik['laki'] + $statistik['perempuan']); $pl = round($statistik['laki'] / $tot * 100); @endphp
          <div class="col-md-6 col-lg-4" data-animasi="naik" data-jeda="220">
            <div class="ws-kartu">
              <h3><i class="bi bi-bar-chart"></i> Statistik Desa</h3>
              <div class="ws-stat">
                <div><strong data-hitung="{{ $statistik['penduduk'] }}">{{ number_format($statistik['penduduk'], 0, ',', '.') }}</strong><small>Penduduk</small></div>
                <div><strong data-hitung="{{ $statistik['keluarga'] }}">{{ number_format($statistik['keluarga'], 0, ',', '.') }}</strong><small>Kepala Keluarga</small></div>
                <div><strong data-hitung="{{ $statistik['laki'] }}">{{ number_format($statistik['laki'], 0, ',', '.') }}</strong><small>Laki-laki</small></div>
                <div><strong data-hitung="{{ $statistik['perempuan'] }}">{{ number_format($statistik['perempuan'], 0, ',', '.') }}</strong><small>Perempuan</small></div>
              </div>
              <div class="ws-bar" role="img" aria-label="Laki-laki {{ $pl }} persen, perempuan {{ 100 - $pl }} persen">
                <span style="width: {{ $pl }}%"></span><span style="width: {{ 100 - $pl }}%"></span>
              </div>
              <div class="d-flex justify-content-between small text-muted mt-1">
                <span>Laki-laki {{ $pl }}%</span><span>Perempuan {{ 100 - $pl }}%</span>
              </div>
              @if ($statistik['dusun'])
                <p class="small text-muted mt-3 mb-0"><i class="bi bi-geo"></i> Terbagi dalam {{ $statistik['dusun'] }} dusun.</p>
              @endif
            </div>
          </div>
        @endif
      </div>
    </div>
  </section>

  {{-- ===== Aparatur desa ===== --}}
  @if ($aparatur->isNotEmpty())
    <section class="ws-section ws-section--dark ws-latar ws-latar--pemerintahan">
      <div class="container">
        <div data-animasi="naik">
        <span class="ws-eyebrow"><i class="bi bi-people"></i> Pemerintahan</span>
        <h2 class="ws-title">Aparatur {{ $desa->sebutan_desa }}</h2>
        <p class="ws-lead mb-4">Perangkat {{ strtolower($desa->sebutan_desa) }} yang siap melayani warga.</p>
        </div>
        <div class="ws-aparatur" data-animasi-anak tabindex="0" aria-label="Daftar aparatur desa, geser untuk melihat semua">
          @foreach ($aparatur as $p)
            <div class="ws-aparatur__item">
              <img src="{{ $p->foto_url }}" alt="Foto {{ $p->nama_lengkap }}" loading="lazy" />
              <div>
                <strong>{{ $p->nama_lengkap }}</strong>
                <small>{{ $p->jabatan?->nama ?? 'Perangkat Desa' }}</small>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    </section>
  @endif

  {{-- ===== Berita desa (grid) ===== --}}
  <section class="ws-section ws-latar ws-latar--artikel">
    <div class="container">
      <div class="text-center mb-4" data-animasi="naik">
        <span class="ws-eyebrow"><i class="bi bi-journal-text"></i> Artikel</span>
        <h2 class="ws-title">Berita Desa</h2>
      </div>
      @if ($kategori->isNotEmpty())
        <div class="ws-chips justify-content-center mb-4" data-animasi="naik" data-jeda="100">
          <a href="{{ route('web.berita') }}" class="active">Semua</a>
          @foreach ($kategori as $k)
            <a href="{{ route('web.kategori', $k->slug) }}">{{ $k->nama }}</a>
          @endforeach
        </div>
      @endif
      @if ($grid->isEmpty())
        <div class="ws-kosong"><i class="bi bi-journal-x"></i>Belum ada berita.</div>
      @else
        <div class="row g-4" data-animasi-anak>
          @foreach ($grid as $a)
            <div class="col-md-6 col-lg-4">@include('web._kartu', ['a' => $a])</div>
          @endforeach
        </div>
        <div class="text-center mt-5">
          <a href="{{ route('web.berita') }}" class="ws-btn ws-btn--primary">Lihat Semua Berita <i class="bi bi-arrow-right"></i></a>
        </div>
      @endif
    </div>
  </section>
@endsection
