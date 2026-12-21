@extends('layouts.web')

@php
  $desa = \App\Models\IdentitasDesa::ambil();
  $web = \App\Models\PengaturanWeb::ambil();
  $namaDesa = $desa->nama_desa ? $desa->sebutan_desa.' '.$desa->nama_desa : 'Smart Desa';
  $info = $web->daftarInfo();
@endphp

@section('body_class', 'ws-beranda')

@section('content')
  {{-- ===== Hero: logo, judul (efek ketik), wilayah, cari ringkas, pintasan kartu putih ===== --}}
  @php
    $judulHero = trim(($web->judul_hero ?: 'Sistem Informasi Desa').' '.($desa->nama_desa ?: ''));
    $wilayahHero = collect([$desa->nama_kecamatan ? 'Kec. '.$desa->nama_kecamatan : null, $desa->nama_kabupaten ? 'Kab. '.$desa->nama_kabupaten : null])->filter()->implode(' ');
  @endphp
  <section class="ws-hero">
    @if ($web->gambar_hero_url)
      <img class="ws-hero__bg" src="{{ $web->gambar_hero_url }}" alt="" />
    @endif
    <div class="ws-hero__isi">
      <div class="container">
        <img class="ws-hero__logo ws-masuk" style="--i:0" src="{{ $desa->logo_url ?? asset('assets/img/logo-icon.png') }}" alt="Logo {{ $namaDesa }}" />
        <h1 class="ws-hero__judul ws-masuk" style="--i:1" aria-label="{{ $judulHero }}"><span data-ketik aria-hidden="true">{{ $judulHero }}</span><span class="ws-kursor" aria-hidden="true">|</span></h1>
        @if ($wilayahHero)
          <div class="ws-hero__wilayah ws-masuk" style="--i:2">{{ $wilayahHero }}</div>
        @endif

        <form class="ws-cari ws-masuk" style="--i:3" action="{{ route('web.berita') }}" method="get" role="search">
          <label for="wsCari" class="visually-hidden">Cari berita</label>
          <input type="search" id="wsCari" name="q" placeholder="Cari..." maxlength="100" />
          <button type="submit" aria-label="Cari"><i class="bi bi-search"></i></button>
        </form>

        <nav class="ws-pintas" aria-label="Pintasan" data-animasi-anak="masuk" data-jeda-awal="550">
          @foreach ($pintasan as [$judul, $url, $ikon, $warna])
            <a href="{{ $url }}">@include('web._ikon-desa', ['nama' => $ikon, 'warna' => $warna])<span>{{ $judul }}</span></a>
          @endforeach
        </nav>
      </div>
    </div>
  </section>

  {{-- ===== Sekilas info ===== --}}
  @if ($info)
    <div class="ws-ticker" role="region" aria-label="Sekilas info">
      <div class="ws-ticker__label"><i class="bi bi-megaphone-fill"></i> Sekilas Info</div>
      <div class="ws-ticker__jalur">
        <div class="ws-ticker__isi">
          @foreach ($info as $baris)
            <span>{{ $baris }}</span>
          @endforeach
        </div>
      </div>
    </div>
  @endif

  {{-- ===== Section beranda: urutan & aktif diatur di Aplikasi Web → Section Beranda ===== --}}
  @foreach ($section as $s)
    @include('web.section.'.$s->kunci, ['s' => $s, 'd' => $data[$s->kunci] ?? []])
  @endforeach
@endsection
