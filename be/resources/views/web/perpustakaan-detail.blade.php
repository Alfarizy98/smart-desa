@extends('layouts.web')

@section('title', $buku->judul.' — Perpustakaan')
@section('meta_description', \Illuminate\Support\Str::limit($buku->deskripsi ?: 'Baca dan unduh '.$buku->judul, 150))

@push('meta')
  <link href="{{ asset('assets/css/perpustakaan.css') }}?v={{ filemtime(public_path('assets/css/perpustakaan.css')) }}" rel="stylesheet" />
@endpush

@section('content')
  <section class="ws-band">
    <div class="container">
      <ol class="ws-crumb" aria-label="Breadcrumb">
        <li><a href="{{ route('web.beranda') }}">Beranda</a></li>
        <li><a href="{{ route('web.perpustakaan') }}">Perpustakaan</a></li>
        <li>{{ \Illuminate\Support\Str::limit($buku->judul, 40) }}</li>
      </ol>
      <h1>{{ $buku->judul }}</h1>
      <p>{{ $buku->penulis ?: 'Tanpa nama penulis' }} · {{ $buku->kategori }}</p>
    </div>
  </section>

  <div class="container ws-tarik pb-5">
    <article class="card ws-card-polos">
      <div class="card-body p-4">
        <div class="pp-rinci">
          <div>@include('perpustakaan._sampul', ['b' => $buku])</div>
          <div>
            <div class="d-flex flex-wrap gap-2 mb-3">
              <a href="{{ route('web.perpustakaan.baca', $buku->slug) }}" class="btn btn-utama"><i class="bi bi-book-half"></i> Baca Online</a>
              <a href="{{ route('web.perpustakaan.berkas', ['slug' => $buku->slug, 'unduh' => 1]) }}" class="btn btn-ghost"><i class="bi bi-download"></i> Unduh PDF ({{ $buku->ukuran_label }})</a>
            </div>
            @if ($buku->deskripsi)
              <h2 class="h6 fw-bold">Ringkasan</h2>
              <p style="white-space: pre-line;">{{ $buku->deskripsi }}</p>
            @endif
            <dl class="pp-data">
              @foreach (array_filter(['Penulis' => $buku->penulis, 'Penerbit' => $buku->penerbit, 'Tahun terbit' => $buku->tahun, 'ISBN' => $buku->isbn, 'Kategori' => $buku->kategori, 'Dibaca' => $buku->dibaca.' kali']) as $label => $isi)
                <dt>{{ $label }}</dt><dd>{{ $isi }}</dd>
              @endforeach
            </dl>
          </div>
        </div>
      </div>
    </article>

    @if ($terkait->isNotEmpty())
      <h2 class="ws-sidebar-title mt-4">Buku lain di kategori ini</h2>
      <ul class="pp-rak">
        @foreach ($terkait as $b)
          <li><a class="pp-buku" href="{{ route('web.perpustakaan.detail', $b->slug) }}">@include('perpustakaan._sampul', ['b' => $b])<strong>{{ $b->judul }}</strong><small>{{ $b->penulis }}</small></a></li>
        @endforeach
      </ul>
    @endif
  </div>
@endsection
