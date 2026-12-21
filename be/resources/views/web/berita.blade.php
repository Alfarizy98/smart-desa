@extends('layouts.web')

@php
  $judul = $kategoriAktif ? $kategoriAktif->nama : 'Berita Desa';
@endphp

@section('title', $q !== '' ? 'Pencarian: '.$q : $judul)
@section('meta_description', $kategoriAktif?->deskripsi ?: 'Kumpulan berita, pengumuman, dan kegiatan terbaru desa.')

@section('content')
  <section class="ws-band">
    <div class="container">
      <ol class="ws-crumb" aria-label="Breadcrumb">
        <li><a href="{{ route('web.beranda') }}">Beranda</a></li>
        @if ($kategoriAktif)
          <li><a href="{{ route('web.berita') }}">Berita</a></li>
          <li>{{ $kategoriAktif->nama }}</li>
        @else
          <li>Berita</li>
        @endif
      </ol>
      <h1>{{ $judul }}</h1>
      <p>{{ $kategoriAktif?->deskripsi ?: 'Kabar kegiatan, pengumuman, dan informasi terbaru dari pemerintah desa.' }}</p>
    </div>
  </section>

  <div class="container ws-tarik pb-5">
    {{-- Slider sorotan --}}
    @if ($sorotan->isNotEmpty())
      <div class="mb-4">
        @include('web._slider', ['sorotan' => $sorotan, 'id' => 'sorotanBerita'])
      </div>
    @endif

    {{-- Pencarian + kategori --}}
    <form class="ws-cari-bar mb-3 {{ $sorotan->isEmpty() ? '' : 'mt-2' }}" action="{{ $kategoriAktif ? route('web.kategori', $kategoriAktif->slug) : route('web.berita') }}" method="get" role="search">
      <label for="wsCariBerita" class="visually-hidden">Cari berita</label>
      <input type="search" class="form-control" id="wsCariBerita" name="q" value="{{ $q }}" placeholder="Cari judul atau isi berita…" maxlength="100" />
      <button type="submit" class="ws-btn ws-btn--primary"><i class="bi bi-search"></i> Cari</button>
    </form>
    <div class="ws-chips mb-4">
      <a href="{{ route('web.berita') }}" @class(['active' => ! $kategoriAktif])>Semua</a>
      @foreach ($kategori as $k)
        <a href="{{ route('web.kategori', $k->slug) }}" @class(['active' => $kategoriAktif?->id === $k->id])>{{ $k->nama }}</a>
      @endforeach
    </div>

    <div class="row g-5">
      <div class="col-lg-8">
        <h2 class="ws-sidebar-title">
          @if ($q !== '')
            Hasil pencarian “{{ $q }}” <small class="text-muted fw-normal">({{ $artikel->total() }})</small>
          @else
            Berita Terbaru
          @endif
        </h2>

        @forelse ($artikel as $a)
          <article class="ws-baris">
            @if ($a->punya_sampul)
              <a class="ws-baris__img" href="{{ $a->url }}" tabindex="-1" aria-hidden="true"><img src="{{ $a->sampul_url }}" alt="" loading="lazy" /></a>
            @endif
            <div class="flex-grow-1">
              <span class="ws-chip" style="{{ $a->kategori->gaya_badge }}">{{ $a->kategori->nama }}</span>
              <h3><a href="{{ $a->url }}">{{ $a->judul }}</a></h3>
              <div class="ws-meta">
                <span><i class="bi bi-calendar3"></i>{{ $a->tanggal_terbit?->translatedFormat('d F Y') }}</span>
                <span><i class="bi bi-person"></i>{{ $a->penulis }}</span>
              </div>
              <p class="ws-clamp-2">{{ $a->cuplikan }}</p>
            </div>
          </article>
        @empty
          <div class="ws-kosong">
            <i class="bi bi-search"></i>
            {{ $q !== '' ? 'Tidak ada berita yang cocok dengan pencarian Anda.' : 'Belum ada berita pada kategori ini.' }}
          </div>
        @endforelse

        @if ($artikel->hasPages())
          <nav class="ws-paging mt-4 d-flex justify-content-center" aria-label="Halaman berita">
            {{ $artikel->onEachSide(1)->links('pagination::bootstrap-5') }}
          </nav>
        @endif
      </div>

      <aside class="col-lg-4">
        <div class="ws-sticky">
          <h2 class="ws-sidebar-title">Berita Terpopuler</h2>
          @forelse ($populer as $p)
            <a class="ws-populer" href="{{ $p->url }}">
              @if ($p->punya_sampul)
                <div class="ws-populer__img">
                  <img src="{{ $p->sampul_url }}" alt="" loading="lazy" />
                  <span class="ws-chip" style="{{ $p->kategori->gaya_badge }}">{{ $p->kategori->nama }}</span>
                  <span class="ws-populer__dilihat"><i class="bi bi-eye"></i> {{ number_format($p->dilihat, 0, ',', '.') }}</span>
                </div>
              @endif
              <h4 class="ws-clamp-2">{{ $p->judul }}</h4>
              <div class="ws-meta">
                @unless ($p->punya_sampul)<span><i class="bi bi-eye"></i>{{ number_format($p->dilihat, 0, ',', '.') }} kali dilihat</span>@endunless
                <span><i class="bi bi-calendar3"></i>{{ $p->tanggal_terbit?->translatedFormat('d M Y') }}</span>
                <span><i class="bi bi-person"></i>{{ $p->penulis }}</span>
              </div>
            </a>
          @empty
            <p class="text-muted small">Belum ada berita.</p>
          @endforelse
        </div>
      </aside>
    </div>
  </div>
@endsection
