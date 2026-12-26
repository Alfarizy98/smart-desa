@extends('layouts.web')

@php $kantor = 'Kantor '.$desa->sebutan_desa.' '.$desa->nama_desa; @endphp
@section('title', 'Peta '.$kantor)
@section('meta_description', 'Peta lokasi '.$kantor.($desa->alamat_kantor ? ', '.$desa->alamat_kantor : '').'.')

@section('content')
  <section class="ws-band">
    <div class="container">
      <ol class="ws-crumb" aria-label="Breadcrumb">
        <li><a href="{{ route('web.beranda') }}">Beranda</a></li>
        <li>Peta</li>
      </ol>
      <h1>{{ $kantor }}</h1>
      @if ($desa->alamat_kantor)<p>{{ $desa->alamat_kantor }}</p>@endif
    </div>
  </section>

  <div class="container pt-4 pb-5">
    <div class="ws-peta-besar ws-peta-besar--halaman">
      @include('web._peta', $peta + ['judul' => $kantor, 'alamat' => $desa->alamat_kantor, 'penuh' => true])
    </div>
  </div>
@endsection
