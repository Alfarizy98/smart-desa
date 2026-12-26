@extends('layouts.web')

@php $kantor = 'Kantor '.$desa->sebutan_desa.' '.$desa->nama_desa; @endphp
@section('title', 'Peta '.($desa->sebutan_desa ?: 'Desa').' '.$desa->nama_desa)
@section('meta_description', 'Peta '.($desa->sebutan_desa ?: 'desa').' '.$desa->nama_desa.': lokasi kantor, fasilitas umum, wilayah, dan titik pembangunan.'.($desa->alamat_kantor ? ' '.$desa->alamat_kantor.'.' : ''))

@push('meta')
  <link href="{{ asset('assets/css/peta.css') }}?v={{ filemtime(public_path('assets/css/peta.css')) }}" rel="stylesheet" />
@endpush

@php
  $d = $peta['d'];
  $cadangan = 'https://www.openstreetmap.org/export/embed.html?bbox='.($peta['lng'] - $d * 1.6).'%2C'.($peta['lat'] - $d).'%2C'.($peta['lng'] + $d * 1.6).'%2C'.($peta['lat'] + $d).'&layer=mapnik&marker='.$peta['lat'].'%2C'.$peta['lng'];
@endphp

@section('content')
  <section class="ws-band">
    <div class="container">
      <ol class="ws-crumb" aria-label="Breadcrumb">
        <li><a href="{{ route('web.beranda') }}">Beranda</a></li>
        <li>Peta</li>
      </ol>
      <h1>Peta {{ $desa->sebutan_desa ?: 'Desa' }} {{ $desa->nama_desa }}</h1>
      <p>{{ $desa->alamat_kantor ?: 'Lokasi kantor, fasilitas umum, wilayah, dan titik pembangunan.' }}</p>
    </div>
  </section>

  <div class="container pt-4 pb-5">
    <div class="pd-wadah" data-pd-wadah>
      <div class="pd-peta pd-peta--tinggi" data-peta-desa data-sumber="#petaDesaData" data-judul="{{ $kantor }}" data-cadangan="{{ $cadangan }}" data-kooperatif role="region" aria-label="Peta interaktif {{ $desa->sebutan_desa }} {{ $desa->nama_desa }}"></div>
      @include('peta._legenda', ['lapisan' => $petaDesa['lapisan']])
    </div>
    <noscript><div class="ws-peta-besar ws-peta-besar--halaman mt-3"><iframe src="{{ $cadangan }}" title="Peta {{ $kantor }}" loading="lazy" referrerpolicy="no-referrer"></iframe></div></noscript>
  </div>
  <script type="application/json" id="petaDesaData">@json($petaDesa)</script>
@endsection

@push('scripts')
  <script type="module" src="{{ asset('assets/js/peta-desa.js') }}?v={{ filemtime(public_path('assets/js/peta-desa.js')) }}"></script>
@endpush
