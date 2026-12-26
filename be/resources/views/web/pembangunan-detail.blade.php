@extends('layouts.web')

@section('title', $kegiatan->judul.' — Pembangunan')
@section('meta_description', \Illuminate\Support\Str::limit('Kegiatan pembangunan tahun '.$kegiatan->tahun_anggaran.' · '.$kegiatan->anggaran_teks.' · '.$kegiatan->lokasi_teks.'. '.($kegiatan->manfaat ?? ''), 160))

@push('meta')
  <link href="{{ asset('assets/css/peta.css') }}?v={{ filemtime(public_path('assets/css/peta.css')) }}" rel="stylesheet" />
  @if ($kegiatan->foto_url)<meta property="og:image" content="{{ $kegiatan->foto_url }}" />@endif
@endpush

@section('content')
  <section class="ws-band">
    <div class="container">
      <ol class="ws-crumb" aria-label="Breadcrumb">
        <li><a href="{{ route('web.beranda') }}">Beranda</a></li>
        <li><a href="{{ route('web.pembangunan') }}">Pembangunan</a></li>
        <li>{{ \Illuminate\Support\Str::limit($kegiatan->judul, 60) }}</li>
      </ol>
      <h1>{{ $kegiatan->judul }}</h1>
      <p>Tahun Anggaran {{ $kegiatan->tahun_anggaran }} · {{ $kegiatan->sumber_dana }}</p>
    </div>
  </section>

  <div class="container ws-tarik pb-5">
    <div class="row g-4">
      <div class="col-lg-8">
        <div class="card ws-card-polos mb-4">
          <div class="card-body p-4">
            @if ($kegiatan->foto_url)
              <img class="pb-foto mb-4" src="{{ $kegiatan->foto_url }}" alt="Foto {{ $kegiatan->judul }}" />
            @endif
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
              <span class="badge {{ $kegiatan->status === 'Selesai' ? 'text-bg-success' : ($kegiatan->status === 'Berjalan' ? 'text-bg-warning' : 'text-bg-secondary') }}"><i class="bi {{ $kegiatan->ikon_status }}"></i> {{ $kegiatan->status }}</span>
              <strong>{{ $kegiatan->progres }}%</strong>
            </div>
            <div class="pb-progres mb-4" role="progressbar" aria-label="Progres kegiatan" aria-valuenow="{{ $kegiatan->progres }}" aria-valuemin="0" aria-valuemax="100"><div class="pb-progres__isi" style="width: {{ $kegiatan->progres }}%"></div></div>
            <dl class="pb-dl">
              @foreach (array_filter([
                'Anggaran' => $kegiatan->anggaran_teks,
                'Sumber Dana' => $kegiatan->sumber_dana,
                'Bidang' => $kegiatan->bidang,
                'Sifat Proyek' => $kegiatan->sifat_proyek,
                'Volume' => $kegiatan->volume,
                'Pelaksana' => $kegiatan->pelaksana,
                'Mulai' => $kegiatan->tanggal_mulai?->translatedFormat('d F Y'),
                'Target Selesai' => $kegiatan->tanggal_selesai?->translatedFormat('d F Y'),
                'Lokasi' => $kegiatan->lokasi_teks !== '-' ? $kegiatan->lokasi_teks : null,
                'Manfaat' => $kegiatan->manfaat,
                'Keterangan' => $kegiatan->keterangan,
              ]) as $lbl => $isi)
                <dt>{{ $lbl }}</dt><dd>{{ $isi }}</dd>
              @endforeach
            </dl>
          </div>
        </div>

        <h2 class="ws-sidebar-title">Perkembangan Pekerjaan</h2>
        @forelse ($kegiatan->dokumentasi as $d)
          @if ($loop->first)<ol class="pb-linimasa">@endif
          <li class="pb-linimasa__item">
            <span class="pb-linimasa__angka @if($d->persentase >= 100) is-selesai @endif">{{ $d->persentase }}%</span>
            <div class="pb-linimasa__isi">
              <strong>{{ $d->tanggal->translatedFormat('d F Y') }}</strong>
              @if ($d->keterangan)<p class="mb-0 text-muted" style="white-space: pre-line;">{{ $d->keterangan }}</p>@endif
              @if ($d->foto_url)<img class="pb-linimasa__foto" src="{{ $d->foto_url }}" alt="Foto progres {{ $d->persentase }}% tanggal {{ $d->tanggal->translatedFormat('d F Y') }}" loading="lazy" />@endif
            </div>
          </li>
          @if ($loop->last)</ol>@endif
        @empty
          <div class="ws-kosong"><i class="bi bi-camera"></i>Belum ada dokumentasi perkembangan pekerjaan.</div>
        @endforelse
      </div>

      <aside class="col-lg-4">
        <div class="ws-sticky">
          @if ($peta)
            <h2 class="ws-sidebar-title">Lokasi</h2>
            <div class="ws-peta-besar mb-2" style="min-height: 280px;">
              @include('web._peta', $peta + ['judul' => $kegiatan->judul, 'alamat' => $kegiatan->lokasi_teks !== '-' ? $kegiatan->lokasi_teks : null, 'penuh' => true])
            </div>
            <a class="small fw-semibold d-inline-block mb-4" href="{{ route('web.peta') }}"><i class="bi bi-map"></i> Lihat di Peta Desa</a>
          @endif

          @if ($lain->isNotEmpty())
            <h2 class="ws-sidebar-title">Kegiatan Lain {{ $kegiatan->tahun_anggaran }}</h2>
            @foreach ($lain as $l)
              <a class="ws-populer" href="{{ route('web.pembangunan.detail', $l->slug) }}">
                <h4 class="ws-clamp-2">{{ $l->judul }}</h4>
                <div class="ws-meta"><span><i class="bi bi-cash-stack"></i>{{ $l->anggaran_teks }}</span><span>{{ $l->progres }}%</span></div>
              </a>
            @endforeach
          @endif
        </div>
      </aside>
    </div>
  </div>
@endsection
