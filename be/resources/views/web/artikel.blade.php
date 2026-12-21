@extends('layouts.web')

@php
  $tautan = $artikel->url;
  $teksBagi = rawurlencode($artikel->judul.' — '.$tautan);
@endphp

@section('title', ($pratinjau ?? false ? '[Pratinjau] ' : '').$artikel->judul_seo)
@section('meta_description', $artikel->deskripsi_seo)

@push('meta')
  <meta property="og:type" content="article" />
  <meta property="og:url" content="{{ $tautan }}" />
  <meta property="og:title" content="{{ $artikel->judul_seo }}" />
  <meta property="og:description" content="{{ $artikel->deskripsi_seo }}" />
  @if ($artikel->kata_kunci || $artikel->tag)<meta name="keywords" content="{{ collect([$artikel->kata_kunci, ...($artikel->tag ?? [])])->filter()->implode(', ') }}" />@endif
  @if ($pratinjau ?? false)<meta name="robots" content="noindex, nofollow" />@endif
  @if ($artikel->gambar)<meta property="og:image" content="{{ $artikel->sampul_url }}" />@endif
  <link rel="canonical" href="{{ $tautan }}" />
@endpush

@section('content')
  @if ($pratinjau ?? false)
    <div class="ws-pratinjau" role="status">
      <i class="bi bi-eye"></i> <strong>Mode Pratinjau</strong> — tampilan ini belum disimpan dan tidak terlihat pengunjung.
      <button type="button" onclick="window.close()">Tutup Pratinjau</button>
    </div>
  @endif
  <section class="ws-band ws-band--ringkas">
    <div class="container">
      <ol class="ws-crumb" aria-label="Breadcrumb">
        <li><a href="{{ route('web.beranda') }}">Beranda</a></li>
        <li><a href="{{ route('web.berita') }}">Berita</a></li>
        @if (strcasecmp($artikel->kategori->nama, 'Berita') !== 0)
          <li><a href="{{ route('web.kategori', $artikel->kategori->slug) }}">{{ $artikel->kategori->nama }}</a></li>
        @endif
        <li>Detail Berita</li>
      </ol>
    </div>
  </section>

  <div class="container ws-tarik pb-5">
    <div class="row g-5">
      <article class="col-lg-8 ws-artikel">
        {{-- Tanpa foto: info kategori/tanggal tampil sebagai baris meta biasa (tanpa gambar pengganti) --}}
        <div @class(['ws-artikel__gambar', 'is-polos' => ! $artikel->punya_sampul])>
          @if ($artikel->punya_sampul)
            <img src="{{ $artikel->sampul_url }}" alt="{{ $artikel->keterangan_gambar ?: 'Gambar: '.$artikel->judul }}" />
          @endif
          @if ($artikel->gambar)
            <a class="ws-artikel__lihat" href="{{ $artikel->sampul_url }}" target="_blank" rel="noopener"><i class="bi bi-arrows-fullscreen"></i> Lihat Gambar</a>
          @endif
          <div class="ws-artikel__overlay">
            <span class="ws-chip ws-chip--solid">{{ $artikel->kategori->nama }}</span>
            <span><i class="bi bi-calendar3"></i> {{ $artikel->tanggal_terbit?->translatedFormat('l, d F Y') }}</span>
            <span><i class="bi bi-person"></i> {{ $artikel->penulis }}</span>
            <span><i class="bi bi-clock"></i> {{ $artikel->menit_baca }} menit baca</span>
          </div>
        </div>

        @if ($artikel->keterangan_gambar && ($artikel->gambar || $artikel->sampulPratinjau))
          <p class="ws-artikel__ket"><i class="bi bi-camera"></i> {{ $artikel->keterangan_gambar }}</p>
        @endif

        <h1>{{ $artikel->judul }}</h1>
        {{-- Lead: ringkasan yang ditulis di editor (sama dengan Pratinjau Live) --}}
        @if (filled($artikel->ringkasan))
          <p class="ws-artikel__lead">{{ $artikel->ringkasan }}</p>
        @endif
        <div class="ws-artikel__oleh">Oleh <strong>{{ $artikel->penulis }}</strong> · {{ $artikel->menit_baca }} menit baca</div>

        {{-- Isi sudah dibersihkan (HtmlBersih) saat disimpan --}}
        <div class="ws-isi">{!! $artikel->isi !!}</div>

        <div class="ws-tag">
          <i class="bi bi-tag"></i> Kategori:
          <a href="{{ route('web.kategori', $artikel->kategori->slug) }}" class="ws-chip" style="{{ $artikel->kategori->gaya_badge }}">{{ $artikel->kategori->nama }}</a>
        </div>
        @if ($artikel->tag)
          <div class="ws-tag ws-tag--daftar">
            <i class="bi bi-hash"></i> Tag:
            @foreach ($artikel->tag as $t)
              <a href="{{ route('web.berita', ['q' => $t]) }}" class="ws-chip">#{{ $t }}</a>
            @endforeach
          </div>
        @endif
      </article>

      <aside class="col-lg-4">
        <div class="ws-sticky">
          <div class="ws-statbox">
            <div><i class="bi bi-eye"></i><span><small>Dilihat</small><strong>{{ number_format($artikel->dilihat, 0, ',', '.') }} kali</strong></span></div>
            <div><i class="bi bi-clock-history"></i><span><small>Waktu baca</small><strong>{{ $artikel->menit_baca }} menit</strong></span></div>
          </div>

          <div class="ws-kartu mb-4" style="height:auto">
            <h3><i class="bi bi-share"></i> Bagikan Berita</h3>
            <div class="ws-bagikan">
              <button type="button" class="is-salin" data-salin="{{ $tautan }}"><i class="bi bi-link-45deg"></i> Salin Tautan</button>
              <a class="is-fb" href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($tautan) }}" target="_blank" rel="noopener"><i class="bi bi-facebook"></i> Facebook</a>
              <a class="is-wa" href="https://wa.me/?text={{ $teksBagi }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> WhatsApp</a>
              <a class="is-x" href="https://twitter.com/intent/tweet?url={{ rawurlencode($tautan) }}&text={{ rawurlencode($artikel->judul) }}" target="_blank" rel="noopener"><i class="bi bi-twitter-x"></i> X</a>
            </div>
          </div>

          <div class="ws-tabs" data-tabs role="tablist">
            <button type="button" class="active" data-tab="#tabTerkait" role="tab" aria-selected="true">Berita Terkait</button>
            <button type="button" data-tab="#tabTerkini" role="tab" aria-selected="false">Berita Terkini</button>
          </div>
          <div id="tabTerkait" role="tabpanel">
            @include('web._nomor', ['daftar' => $terkait, 'kosong' => 'Belum ada berita lain di kategori ini.'])
          </div>
          <div id="tabTerkini" role="tabpanel" hidden>
            @include('web._nomor', ['daftar' => $terkini])
          </div>
        </div>
      </aside>
    </div>
  </div>
@endsection
