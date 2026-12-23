@extends('web.mandiri._tata')

@section('title', $jenis->nama.' — Layanan Mandiri')

@section('isi')
  <h1>{{ $jenis->nama }}</h1>
  @include('web.mandiri._info-surat')
  @if (! $akun)
    <a class="ws-btn ws-btn--primary w-100" href="{{ route('web.mandiri.masuk') }}">Masuk untuk Mengajukan</a>
    <p class="mt-3 text-center small">Belum punya akun? <a class="ws-tautan" href="{{ route('web.mandiri.daftar') }}">Daftar</a></p>
  @elseif (! $akun->isAktif())
    <button type="button" class="ws-btn ws-btn--primary w-100" disabled>Ajukan</button>
    <p class="mt-2 small text-muted">Akun Anda berstatus {{ $akun->status }}. Surat bisa diajukan setelah akun aktif.</p>
  @else
    <a class="ws-btn ws-btn--primary w-100" href="{{ route('web.mandiri.surat.ajukan', ['jenis' => $jenis->id]) }}">Ajukan</a>
  @endif
  <p class="mt-3 mb-0 text-center"><a class="ws-tautan" href="{{ route('web.mandiri.surat') }}">Lihat surat lain</a></p>
@endsection
