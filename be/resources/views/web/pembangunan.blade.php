@extends('layouts.web')

@php
  use App\Models\Pembangunan;
  $rp = fn (int $n) => 'Rp '.number_format($n, 0, ',', '.');
  $saring = fn (array $ubah) => route('web.pembangunan', array_filter(array_merge(['q' => $q, 'tahun' => $tahunAktif, 'status' => $statusAktif], $ubah), fn ($v) => $v !== '' && $v !== null));
@endphp

@section('title', 'Pembangunan Desa')
@section('meta_description', 'Daftar kegiatan pembangunan desa beserta anggaran, sumber dana, lokasi, dan progresnya.')

@push('meta')
  <link href="{{ asset('assets/css/peta.css') }}?v={{ filemtime(public_path('assets/css/peta.css')) }}" rel="stylesheet" />
@endpush

@section('content')
  <section class="ws-band">
    <div class="container">
      <ol class="ws-crumb" aria-label="Breadcrumb">
        <li><a href="{{ route('web.beranda') }}">Beranda</a></li>
        <li>Pembangunan</li>
      </ol>
      <h1>Pembangunan Desa</h1>
      <p>Transparansi kegiatan pembangunan: anggaran, sumber dana, lokasi, dan perkembangan pekerjaannya.</p>
    </div>
  </section>

  <div class="container ws-tarik pb-5">
    <div class="pb-ringkas mb-4">
      <div class="pb-ringkas__item"><div class="pb-ringkas__nilai">{{ $ringkas['jumlah'] }}</div><div class="pb-ringkas__label">Kegiatan{{ $tahunAktif !== '' ? ' tahun '.$tahunAktif : '' }}</div></div>
      <div class="pb-ringkas__item"><div class="pb-ringkas__nilai">{{ $rp($ringkas['anggaran']) }}</div><div class="pb-ringkas__label">Total anggaran</div></div>
      <div class="pb-ringkas__item"><div class="pb-ringkas__nilai">{{ $ringkas['berjalan'] }}</div><div class="pb-ringkas__label">Sedang berjalan</div></div>
      <div class="pb-ringkas__item"><div class="pb-ringkas__nilai">{{ $ringkas['selesai'] }}</div><div class="pb-ringkas__label">Selesai</div></div>
    </div>

    <form class="ws-cari-bar mb-3 flex-wrap" action="{{ route('web.pembangunan') }}" method="get" role="search">
      @if ($statusAktif !== '')<input type="hidden" name="status" value="{{ $statusAktif }}" />@endif
      <label for="wsCariPb" class="visually-hidden">Cari kegiatan</label>
      <input type="search" class="form-control flex-grow-1" id="wsCariPb" name="q" value="{{ $q }}" placeholder="Cari nama kegiatan, pelaksana, atau lokasi…" maxlength="100" />
      <select class="form-select" name="tahun" aria-label="Tahun anggaran" style="max-width: 170px;">
        <option value="">Semua Tahun</option>
        @foreach ($daftarTahun as $th)
          <option value="{{ $th }}" @selected($tahunAktif === (string) $th)>{{ $th }}</option>
        @endforeach
      </select>
      <button type="submit" class="ws-btn ws-btn--primary"><i class="bi bi-search"></i> Cari</button>
    </form>

    <div class="ws-chips mb-4">
      <a href="{{ $saring(['status' => null]) }}" @class(['active' => $statusAktif === ''])>Semua Status</a>
      @foreach (array_keys(Pembangunan::STATUS) as $st)
        <a href="{{ $saring(['status' => $st]) }}" @class(['active' => $statusAktif === $st])>{{ $st }}</a>
      @endforeach
      <a href="{{ route('web.peta') }}"><i class="bi bi-map"></i> Lihat di Peta</a>
    </div>

    <div class="row g-4">
      @forelse ($kegiatan as $k)
        <div class="col-md-6 col-lg-4">
          <a class="ws-card text-reset text-decoration-none" href="{{ route('web.pembangunan.detail', $k->slug) }}">
            <div class="ws-card__img">
              @if ($k->foto_url)
                <img src="{{ $k->foto_url }}" alt="" loading="lazy" />
              @else
                <div class="pb-foto pb-foto--kosong h-100 rounded-0"><i class="bi bi-cone-striped"></i></div>
              @endif
            </div>
            <div class="ws-card__body">
              <div class="d-flex flex-wrap gap-2 mb-2">
                <span class="ws-chip ws-chip--solid">{{ $k->tahun_anggaran }}</span>
                <span class="badge {{ $k->status === 'Selesai' ? 'text-bg-success' : ($k->status === 'Berjalan' ? 'text-bg-warning' : 'text-bg-secondary') }}">{{ $k->status }}</span>
              </div>
              <h2 class="h6 fw-bold ws-clamp-2 mb-2">{{ $k->judul }}</h2>
              <div class="ws-meta mb-3">
                <span><i class="bi bi-cash-stack"></i> {{ $k->anggaran_teks }}</span>
                <span><i class="bi bi-geo-alt"></i> {{ $k->lokasi_teks }}</span>
              </div>
              <div class="mt-auto">
                <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Progres</span><strong>{{ $k->progres }}%</strong></div>
                <div class="pb-progres pb-progres--kecil" role="progressbar" aria-label="Progres {{ $k->judul }}" aria-valuenow="{{ $k->progres }}" aria-valuemin="0" aria-valuemax="100"><div class="pb-progres__isi" style="width: {{ $k->progres }}%"></div></div>
              </div>
            </div>
          </a>
        </div>
      @empty
        <div class="col-12">
          <div class="ws-kosong"><i class="bi bi-cone-striped"></i>{{ $q !== '' || $tahunAktif !== '' || $statusAktif !== '' ? 'Tidak ada kegiatan yang cocok dengan filter Anda.' : 'Belum ada kegiatan pembangunan yang dipublikasikan.' }}</div>
        </div>
      @endforelse
    </div>

    @if ($kegiatan->hasPages())
      <nav class="ws-paging mt-4 d-flex justify-content-center" aria-label="Halaman pembangunan">{{ $kegiatan->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
    @endif
  </div>
@endsection
