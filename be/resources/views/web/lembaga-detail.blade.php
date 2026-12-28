@extends('layouts.web')

@section('title', $lembaga->nama)
@section('meta_description', \Illuminate\Support\Str::limit($lembaga->deskripsi ?: $lembaga->kategori . ' — ' . $lembaga->nama, 155))

@push('meta')
  <link href="{{ asset('assets/css/web-data.css') }}?v={{ filemtime(public_path('assets/css/web-data.css')) }}" rel="stylesheet" />
@endpush

@section('content')
  <section class="ws-band">
    <div class="container">
      <ol class="ws-crumb" aria-label="Breadcrumb">
        <li><a href="{{ route('web.beranda') }}">Beranda</a></li>
        <li><a href="{{ route('web.lembaga') }}">Lembaga Desa</a></li>
        <li>{{ $lembaga->nama }}</li>
      </ol>
      <h1>{{ $lembaga->nama }}</h1>
      <p>{{ $lembaga->kategori }}</p>
    </div>
  </section>

  <div class="container ws-tarik pb-5">
    <div class="row g-4">
      <div class="col-lg-8">
        <div class="ws-kartu h-auto mb-4">
          <div class="d-flex flex-wrap gap-3 align-items-start">
            <div class="wd-logo wd-logo--besar">
              @if ($lembaga->logo_url)<img src="{{ $lembaga->logo_url }}" alt="Logo {{ $lembaga->nama }}" />@else<i class="bi bi-diagram-3"></i>@endif
            </div>
            <div class="flex-grow-1" style="min-width: 220px;">
              <h3 class="mb-2"><i class="bi bi-info-circle"></i> Tentang Lembaga</h3>
              <p class="mb-0" style="white-space: pre-line;">{{ $lembaga->deskripsi ?: 'Belum ada deskripsi.' }}</p>
            </div>
          </div>
        </div>

        <div class="ws-kartu h-auto">
          <h3><i class="bi bi-person-badge"></i> Pengurus</h3>
          @if ($pengurus->isEmpty())
            <p class="text-muted small mb-0">Susunan pengurus belum diumumkan.</p>
          @else
            <ul class="wd-pengurus">
              @foreach ($pengurus as $a)
                <li>
                  <span class="wd-inisial" aria-hidden="true">{{ $a->penduduk->inisial }}</span>
                  <span><strong>{{ $a->penduduk->nama }}</strong><span>{{ $a->jabatan }}</span></span>
                </li>
              @endforeach
            </ul>
          @endif
        </div>
      </div>

      <div class="col-lg-4">
        <div class="ws-kartu h-auto mb-4">
          <h3><i class="bi bi-card-list"></i> Profil</h3>
          <dl class="row small mb-0">
            @foreach ([
              ['Kategori', $lembaga->kategori],
              ['Nomor SK', $lembaga->no_sk],
              ['Tanggal SK', $lembaga->tanggal_sk?->translatedFormat('d F Y')],
              ['Sekretariat', $lembaga->alamat],
              ['Telepon', $lembaga->telepon],
            ] as [$lbl, $isi])
              @continue(! $isi)
              <dt class="col-5 text-muted fw-normal">{{ $lbl }}</dt><dd class="col-7">{{ $isi }}</dd>
            @endforeach
            <dt class="col-5 text-muted fw-normal">Anggota</dt>
            <dd class="col-7">{{ $jumlah['anggota'] }} orang <span class="text-muted">({{ $jumlah['l'] }} L · {{ $jumlah['p'] }} P)</span></dd>
          </dl>
        </div>

        @if ($lain->isNotEmpty())
          <div class="ws-kartu h-auto">
            <h3><i class="bi bi-diagram-3"></i> {{ $lembaga->kategori }} Lainnya</h3>
            <ul class="list-unstyled mb-0 d-grid gap-2">
              @foreach ($lain as $l)
                <li><a href="{{ route('web.lembaga.detail', $l) }}" class="text-decoration-none">{{ $l->nama }}</a></li>
              @endforeach
            </ul>
          </div>
        @endif
      </div>
    </div>
  </div>
@endsection
