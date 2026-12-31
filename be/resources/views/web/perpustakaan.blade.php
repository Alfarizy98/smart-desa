@extends('layouts.web')

@use('App\Models\PerpustakaanBuku', 'Buku')

@section('title', $q !== '' ? 'Pencarian Buku: '.$q : 'Perpustakaan Digital')
@section('meta_description', 'Perpustakaan digital desa: baca dan unduh buku secara gratis.')

@push('meta')
  <link href="{{ asset('assets/css/perpustakaan.css') }}?v={{ filemtime(public_path('assets/css/perpustakaan.css')) }}" rel="stylesheet" />
@endpush

@section('content')
  <section class="ws-band">
    <div class="container">
      <ol class="ws-crumb" aria-label="Breadcrumb">
        <li><a href="{{ route('web.beranda') }}">Beranda</a></li>
        <li>Perpustakaan</li>
      </ol>
      <h1>Perpustakaan Digital</h1>
      <p>{{ $jumlah->sum() }} buku tersedia untuk dibaca dan diunduh.</p>
    </div>
  </section>

  <div class="container ws-tarik pb-5">
    <form class="ws-cari-bar pp-cari mb-4" action="{{ route('web.perpustakaan') }}" method="get" role="search">
      <label for="ppCari" class="visually-hidden">Cari buku</label>
      <input type="search" class="form-control" id="ppCari" name="q" value="{{ $q }}" placeholder="Cari judul, penulis, atau penerbit…" maxlength="100" />
      {{-- tampilan dropdown dari web-dropdown.js (design system web publik) --}}
      <div class="pp-cari__kategori">
      <select class="form-select" name="kategori" aria-label="Kategori buku" data-kirim>
        <option value="">Semua kategori ({{ $jumlah->sum() }})</option>
        @foreach (Buku::KATEGORI as $k)
          @if ($jumlah->has($k) || $kategoriAktif === $k)
            <option value="{{ $k }}" @selected($kategoriAktif === $k)>{{ $k }} ({{ $jumlah[$k] ?? 0 }})</option>
          @endif
        @endforeach
      </select>
      </div>
      <div class="pp-cari__urut">
      <select class="form-select" name="urut" aria-label="Urutkan" data-kirim>
        <option value="terbaru" @selected($urut === 'terbaru')>Terbaru</option>
        <option value="populer" @selected($urut === 'populer')>Paling dibaca</option>
      </select>
      </div>
      <button type="submit" class="ws-btn ws-btn--primary"><i class="bi bi-search"></i> Cari</button>
    </form>

    @if ($buku->isEmpty())
      <div class="ws-kosong"><i class="bi bi-book"></i>{{ $q !== '' || $kategoriAktif !== '' ? 'Tidak ada buku yang cocok dengan pencarian.' : 'Belum ada buku di perpustakaan.' }}</div>
    @else
      <ul class="pp-rak">
        @foreach ($buku as $b)
          <li>
            <a class="pp-buku" href="{{ route('web.perpustakaan.detail', $b->slug) }}">
              @include('perpustakaan._sampul', ['b' => $b])
              <span class="pp-buku__kategori">{{ $b->kategori }}</span>
              <strong>{{ $b->judul }}</strong>
              <small>{{ $b->penulis ?: 'Tanpa nama penulis' }}</small>
            </a>
          </li>
        @endforeach
      </ul>
      @if ($buku->hasPages())
        <nav class="ws-paging mt-4 d-flex justify-content-center" aria-label="Halaman buku">{{ $buku->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
      @endif
    @endif
  </div>
@endsection

@push('scripts')
  <script @nonce>
    // memilih kategori/urutan langsung menampilkan hasilnya; tombol Cari tetap bekerja tanpa JavaScript
    document.querySelectorAll('.pp-cari [data-kirim]').forEach((s) => s.addEventListener('change', () => s.form.requestSubmit()));
  </script>
@endpush
