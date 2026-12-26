@extends('layouts.web')

@section('title', $s->judul_tampil)
@section('meta_description', $s->deskripsi ?: 'Produk unggulan UMKM warga desa. Pesan langsung ke pemiliknya lewat WhatsApp.')

@section('content')
  <section class="ws-band">
    <div class="container">
      <ol class="ws-crumb" aria-label="Breadcrumb">
        <li><a href="{{ route('web.beranda') }}">Beranda</a></li>
        <li>UMKM</li>
      </ol>
      <h1>{{ $s->judul_tampil }}</h1>
      <p>{{ $s->deskripsi ?: 'Dukung usaha warga: pesan langsung ke pemiliknya lewat WhatsApp.' }}</p>
    </div>
  </section>

  <div class="container pt-4 pb-5">
    @if (! $item)
      <div class="ws-kosong"><i class="bi bi-shop"></i>Belum ada produk UMKM.</div>
    @else
      <div class="row g-4">
        @foreach ($item as $p)
          <div class="col-sm-6 col-lg-3">@include('web._umkm', ['p' => $p])</div>
        @endforeach
      </div>
    @endif
  </div>
@endsection
