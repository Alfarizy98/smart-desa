{{--
  Berita desa: 4 kartu terlihat, bergeser otomatis (web.js, sama dengan aparatur) + dropdown kategori.
  Semua kartu dirender sekaligus; dropdown menyaring di tempat. data-terbaru = ikut tampil pada "Semua kategori".
--}}
@php
  $opsiKategori = $kategori->where('tayang_count', '>', 0);
  ob_start();
@endphp
<div class="ws-berita-alat">
  @if ($opsiKategori->isNotEmpty())
    <div class="dropdown ws-dropdown" data-berita-kategori>
      <button type="button" class="ws-dropdown__tombol" id="wsBeritaKategori" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="menu">
        <span class="visually-hidden">Kategori berita:</span>
        <span class="ws-dropdown__label" data-label>Semua kategori</span>
        <i class="bi bi-chevron-down" aria-hidden="true"></i>
      </button>
      <div class="dropdown-menu dropdown-menu-end ws-dropdown__menu" role="menu" aria-labelledby="wsBeritaKategori">
        <button type="button" class="dropdown-item" role="menuitemradio" aria-checked="true" data-nilai="" data-url="{{ route('web.berita') }}"><span>Semua kategori</span><i class="bi bi-check2" aria-hidden="true"></i></button>
        @foreach ($opsiKategori as $k)
          <button type="button" class="dropdown-item" role="menuitemradio" aria-checked="false" data-nilai="{{ $k->id }}" data-url="{{ route('web.kategori', $k->slug) }}"><span>{{ $k->nama }}</span><i class="bi bi-check2" aria-hidden="true"></i></button>
        @endforeach
      </div>
    </div>
  @endif
  <div class="ws-aparatur-nav" data-slide-nav>
    <button type="button" class="ws-aparatur-nav__tombol" data-slide-geser="-1" aria-controls="wsBerita" aria-label="Berita sebelumnya"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
    <button type="button" class="ws-aparatur-nav__tombol" data-slide-geser="1" aria-controls="wsBerita" aria-label="Berita berikutnya"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
  </div>
</div>
@php $alatBerita = ob_get_clean(); @endphp
<section class="ws-section" id="sec-artikel">
  <div class="container">
    @include('web.section._kepala', ['kpAksi' => $d['grid']->isEmpty() ? null : $alatBerita])
    @if ($d['grid']->isEmpty())
      <div class="ws-kosong"><i class="bi bi-journal-x"></i>Belum ada berita.</div>
    @else
      <div class="ws-berita-slide" id="wsBerita" tabindex="0" role="region" aria-roledescription="carousel"
           aria-label="Berita desa, bergeser otomatis; arahkan kursor untuk berhenti" data-slide data-jeda="5000">
        @foreach ($d['grid'] as $a)
          @php $terbaru = $d['terbaru']->contains($a->id); @endphp
          <div data-kategori="{{ $a->kategori_id }}" @if ($terbaru) data-terbaru @else hidden @endif>@include('web._kartu', ['a' => $a])</div>
        @endforeach
      </div>
      <div class="text-center mt-4">
        <a href="{{ route('web.berita') }}" target="_blank" rel="noopener" class="ws-btn ws-btn--primary" data-berita-semua>Lihat Semua Berita <i class="bi bi-arrow-right"></i></a>
      </div>
    @endif
  </div>
</section>
