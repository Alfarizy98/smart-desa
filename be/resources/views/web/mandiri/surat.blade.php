@extends('web.mandiri._tata', ['lebar' => true])

@section('title', 'Jenis Surat — Layanan Mandiri')

@section('isi')
  <h1>Pilih jenis surat</h1>
  <form method="get" action="{{ route('web.mandiri.surat') }}" role="search" class="ws-form ws-cari-surat">
    <input type="search" class="form-control" name="q" value="{{ $q }}" placeholder="Cari nama surat" aria-label="Cari nama surat" maxlength="60" />
    <button type="submit" class="ws-btn ws-btn--primary">Cari</button>
  </form>
  @if ($jenisList->isEmpty())
    <p class="text-muted">{{ $q !== '' ? 'Tidak ada surat yang cocok dengan "'.$q.'".' : 'Belum ada surat yang bisa diajukan online.' }} Surat lain dilayani di kantor desa.</p>
  @else
    @include('web.mandiri._kartu-surat')
  @endif
  <p class="mt-4 mb-0"><a class="ws-tautan" href="{{ $akun ? route('web.mandiri.beranda') : route('web.mandiri.masuk') }}">Kembali</a></p>
@endsection
