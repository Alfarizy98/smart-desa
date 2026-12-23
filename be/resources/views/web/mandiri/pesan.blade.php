@extends('web.mandiri._tata', ['lebar' => 'dasbor'])

@section('title', 'Pesan — Layanan Mandiri')

@section('isi')
  <h1 class="ws-judul-panel">Pesan</h1>
  <p class="ws-akun__ket">Kabar dari petugas tentang surat dan pengaduan Anda.</p>
  <div class="ws-daftar">
    @forelse ($pesan as $m)
      @include('web.mandiri._pesan-item')
    @empty
      <p class="ws-daftar__kosong">Belum ada pesan.</p>
    @endforelse
  </div>
@endsection
