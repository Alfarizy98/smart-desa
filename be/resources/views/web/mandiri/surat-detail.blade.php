@extends('web.mandiri._tata')

@section('title', $jenis->nama.' — Layanan Mandiri')

@section('isi')
  <h1>{{ $jenis->nama }}</h1>
  <dl class="ws-ringkas mt-3">
    <dt>Estimasi proses</dt><dd>{{ $jenis->estimasi ?: 'Tanyakan ke petugas' }}</dd>
    @if ($jenis->biaya)<dt>Biaya</dt><dd>Rp{{ number_format($jenis->biaya, 0, ',', '.') }}</dd>@endif
    @if ($jenis->masa_berlaku)<dt>Masa berlaku</dt><dd>{{ $jenis->masa_berlaku }}</dd>@endif
  </dl>
  @if ($jenis->syarat->isNotEmpty())
    <div class="ws-syarat mb-4">
      <strong>Dibawa saat mengambil surat:</strong>
      <ul>@foreach ($jenis->syarat as $s)<li>{{ $s->nama }}@if (! $s->wajib) (opsional)@endif</li>@endforeach</ul>
    </div>
  @endif
  @if (! $akun)
    <a class="ws-btn ws-btn--primary w-100" href="{{ route('web.mandiri.masuk') }}">Masuk untuk Mengajukan</a>
    <p class="mt-3 text-center small">Belum punya akun? <a class="ws-tautan" href="{{ route('web.mandiri.daftar') }}">Daftar</a></p>
  @elseif (! $akun->isAktif())
    <button type="button" class="ws-btn ws-btn--primary w-100" disabled>Ajukan</button>
    <p class="mt-2 small text-muted">Akun Anda berstatus {{ $akun->status }}. Surat bisa diajukan setelah akun aktif.</p>
  @else
    <a class="ws-btn ws-btn--primary w-100" href="{{ route('web.mandiri.surat.isi', $jenis->id) }}">Ajukan</a>
  @endif
  <p class="mt-3 mb-0 text-center"><a class="ws-tautan" href="{{ route('web.mandiri.surat') }}">Lihat surat lain</a></p>
@endsection
