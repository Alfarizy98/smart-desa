@extends('layouts.web')

@section('title', $halaman->judul)
@section('meta_description', \Illuminate\Support\Str::limit($halaman->ringkasan ?: \App\Support\HtmlBersih::teks($halaman->isi), 160))

@section('content')
  <section class="ws-band">
    <div class="container">
      <ol class="ws-crumb" aria-label="Breadcrumb">
        <li><a href="{{ route('web.beranda') }}">Beranda</a></li>
        <li>{{ $halaman->judul }}</li>
      </ol>
      <h1>{{ $halaman->judul }}</h1>
      @if ($halaman->ringkasan)<p>{{ $halaman->ringkasan }}</p>@endif
    </div>
  </section>

  <div class="container ws-tarik pb-5">
    <div class="row g-5">
      <div class="col-lg-8">
        <div class="ws-kartu" style="height:auto">
          {{-- Isi sudah dibersihkan (HtmlBersih) saat disimpan --}}
          <div class="ws-isi">{!! $halaman->isi !!}</div>
          <div class="ws-tag mt-4"><i class="bi bi-clock-history"></i> Diperbarui {{ $halaman->updated_at?->translatedFormat('d F Y') }}</div>
        </div>
      </div>
      <aside class="col-lg-4 ws-sisi-turun">
        <div class="ws-sticky">
          <h2 class="ws-sidebar-title">Berita Terkini</h2>
          @include('web._nomor', ['daftar' => $terkini])
          <a href="{{ route('web.berita') }}" class="ws-btn ws-btn--outline w-100 justify-content-center mt-3">Lihat Semua Berita <i class="bi bi-arrow-right"></i></a>
        </div>
      </aside>
    </div>
  </div>
@endsection
