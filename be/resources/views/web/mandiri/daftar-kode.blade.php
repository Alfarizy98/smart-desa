@extends('web.mandiri._tata', ['tahap' => 3])

@section('title', 'Ajukan Kode OTP — Daftar Layanan Mandiri')

@section('isi')
  <h1>Ajukan kode OTP</h1>
  <p class="ws-akun__ket">Data Anda cocok. Periksa sekali lagi sebelum meminta kode.</p>
  <dl class="ws-ringkas">
    <dt>NIK</dt><dd>{{ $d['nik'] }}</dd>
    <dt>Nama</dt><dd>{{ $d['nama'] }}</dd>
    <dt>No. HP</dt><dd>{{ $d['no_hp'] }}</dd>
  </dl>
  <p>Permintaan masuk ke petugas desa. Setelah memastikan identitas Anda, petugas mengirim kode 6 angka ke no. HP di atas. Kode juga bisa diminta langsung di kantor desa dengan membawa KTP.</p>
  <form method="post" action="{{ route('web.mandiri.daftar.ajukan') }}" data-layanan-form>
    @csrf
    <button type="submit" class="ws-btn ws-btn--primary">Ajukan Kode OTP</button>
  </form>
  <p class="mt-3 mb-0 text-center"><a class="ws-tautan" href="{{ route('web.mandiri.data') }}">Ubah data</a></p>
@endsection
