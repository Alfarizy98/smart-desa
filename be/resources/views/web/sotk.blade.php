@extends('layouts.web')

@section('title', 'Struktur Organisasi Pemerintah Desa')
@section('meta_description', 'Bagan Struktur Organisasi dan Tata Kerja (SOTK) Pemerintah Desa beserta perangkat desa dan kepala dusun.')

@push('meta')
  <link href="{{ asset('assets/css/sotk.css') }}?v={{ filemtime(public_path('assets/css/sotk.css')) }}" rel="stylesheet" />
@endpush

@section('content')
  <section class="ws-band">
    <div class="container">
      <ol class="ws-crumb" aria-label="Breadcrumb">
        <li><a href="{{ route('web.beranda') }}">Beranda</a></li>
        <li>Struktur Organisasi</li>
      </ol>
      <h1>Struktur Organisasi Pemerintah Desa</h1>
      <p>Susunan Organisasi dan Tata Kerja (SOTK) Pemerintah Desa. Klik kartu untuk melihat detail perangkat.</p>
    </div>
  </section>

  <div class="container-fluid pt-4 pb-5 px-3 px-lg-4">
    @include('sotk._bagan', ['slot' => $slot])
  </div>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/sotk-bagan.js') }}?v={{ filemtime(public_path('assets/js/sotk-bagan.js')) }}"></script>
@endpush
