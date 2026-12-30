@extends('layouts.web')

@section('title', 'Membaca: '.$buku->judul)

@push('meta')
  <meta name="robots" content="noindex" />
  <link href="{{ asset('assets/css/perpustakaan.css') }}?v={{ filemtime(public_path('assets/css/perpustakaan.css')) }}" rel="stylesheet" />
@endpush

@section('content')
  <div class="container py-3">
    <div class="pp-baca" id="ppBaca" data-berkas="{{ route('web.perpustakaan.berkas', $buku->slug, false) }}" data-kunci="pp-hal-{{ $buku->id }}">
      <div class="pp-baca__atas">
        <a href="{{ route('web.perpustakaan.detail', $buku->slug) }}" class="btn btn-ghost btn-sm"><i class="bi bi-arrow-left"></i> Kembali</a>
        <h1>{{ $buku->judul }}</h1>
        <a href="{{ route('web.perpustakaan.berkas', ['slug' => $buku->slug, 'unduh' => 1]) }}" class="btn btn-soft btn-sm"><i class="bi bi-download"></i> Unduh</a>
      </div>
      <div class="pp-baca__alat" role="toolbar" aria-label="Kendali pembaca">
        <button type="button" data-aksi="sebelum" aria-label="Halaman sebelumnya"><i class="bi bi-chevron-left"></i></button>
        <label class="pp-baca__hal">Hal. <input type="number" id="ppHal" min="1" value="1" aria-label="Nomor halaman" /> / <span id="ppTotal">–</span></label>
        <button type="button" data-aksi="sesudah" aria-label="Halaman berikutnya"><i class="bi bi-chevron-right"></i></button>
        <span class="pp-baca__pemisah"></span>
        <button type="button" data-aksi="kecil" aria-label="Perkecil"><i class="bi bi-zoom-out"></i></button>
        <button type="button" data-aksi="besar" aria-label="Perbesar"><i class="bi bi-zoom-in"></i></button>
        <button type="button" data-aksi="penuh" aria-label="Layar penuh"><i class="bi bi-arrows-fullscreen"></i></button>
      </div>
      <div class="pp-baca__panggung" id="ppPanggung" tabindex="0" aria-label="Halaman buku">
        <p class="pp-baca__status" id="ppStatus" role="status">Membuka buku…</p>
        <canvas id="ppKanvas" role="img"></canvas>
      </div>
      <noscript><p><a href="{{ route('web.perpustakaan.berkas', $buku->slug) }}">Buka PDF</a></p></noscript>
    </div>
  </div>
@endsection

@push('scripts')
  <script type="module" src="{{ asset('assets/js/baca-pdf.js') }}?v={{ filemtime(public_path('assets/js/baca-pdf.js')) }}"></script>
@endpush
