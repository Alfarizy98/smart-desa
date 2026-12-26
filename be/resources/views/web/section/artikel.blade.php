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
    <select class="form-select" id="wsBeritaKategori" aria-label="Pilih kategori berita" aria-controls="wsBerita" data-berita-kategori>
      <option value="" data-url="{{ route('web.berita') }}">Semua kategori</option>
      @foreach ($opsiKategori as $k)
        <option value="{{ $k->id }}" data-url="{{ route('web.kategori', $k->slug) }}">{{ $k->nama }}</option>
      @endforeach
    </select>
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
