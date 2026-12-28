@extends('layouts.web')

@section('title', 'Lembaga Desa')
@section('meta_description', 'Lembaga kemasyarakatan desa: BPD, LPM, PKK, Karang Taruna, Posyandu, dan kelompok warga lainnya beserta pengurusnya.')

@push('meta')
  <link href="{{ asset('assets/css/web-data.css') }}?v={{ filemtime(public_path('assets/css/web-data.css')) }}" rel="stylesheet" />
@endpush

@section('content')
  <section class="ws-band">
    <div class="container">
      <ol class="ws-crumb" aria-label="Breadcrumb">
        <li><a href="{{ route('web.beranda') }}">Beranda</a></li>
        <li>Lembaga Desa</li>
      </ol>
      <h1>Lembaga {{ $desa->sebutan_desa ?? 'Desa' }}</h1>
      <p>Lembaga kemasyarakatan dan kelompok warga yang menjadi mitra pemerintah {{ strtolower($desa->sebutan_desa ?? 'desa') }}.</p>
    </div>
  </section>

  <div class="container ws-tarik pb-5">
    @if ($daftarKategori->count() > 1)
      <div class="ws-chips mb-4">
        <a href="{{ route('web.lembaga') }}" @class(['active' => $kategoriAktif === ''])>Semua</a>
        @foreach ($daftarKategori as $k)
          <a href="{{ route('web.lembaga', ['kategori' => $k]) }}" @class(['active' => $kategoriAktif === $k])>{{ $k }}</a>
        @endforeach
      </div>
    @endif

    <div class="row g-3">
      @forelse ($lembaga as $l)
        <div class="col-md-6 col-lg-4">
          <a class="wd-lembaga" href="{{ route('web.lembaga.detail', $l) }}">
            <div class="wd-logo">
              @if ($l->logo_url)<img src="{{ $l->logo_url }}" alt="" loading="lazy" />@else<i class="bi bi-diagram-3"></i>@endif
            </div>
            <div>
              <h2>{{ $l->nama }}</h2>
              <small class="d-block mb-2">{{ $l->kategori }}</small>
              <small class="d-block"><i class="bi bi-person-badge"></i> Ketua: {{ $l->ketua?->penduduk?->nama ?? '-' }}</small>
              <small class="d-block"><i class="bi bi-people"></i> {{ $l->anggota_count }} anggota</small>
            </div>
          </a>
        </div>
      @empty
        <div class="col-12"><div class="ws-kosong"><i class="bi bi-diagram-3"></i>Belum ada lembaga yang ditampilkan.</div></div>
      @endforelse
    </div>
  </div>
@endsection
