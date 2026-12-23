@extends('web.mandiri._tata', ['tahap' => 3])

@section('title', 'Kode OTP — Daftar Layanan Mandiri')

@section('isi')
  <h1>Masukkan kode OTP</h1>
  @php $petugas = app(\App\Contracts\PengirimPesan::class)->lewatPetugas(); @endphp
  <p class="ws-akun__ket">
    @if ($petugas)
      Permintaan Anda sudah masuk ke petugas desa. Petugas akan mengirim kode 6 angka ke <strong>{{ $akun->kontak_tersamar }}</strong>. Halaman ini boleh ditutup; setelah menerima kode, masuk dengan NIK dan kata sandi Anda untuk melanjutkan.
    @else
      Kode 6 angka dikirim ke <strong>{{ $akun->kontak_tersamar }}</strong>.
    @endif
    Kode berlaku {{ \App\Models\WargaAkun::OTP_JAM }} jam.
  </p>
  <form method="post" action="{{ route('web.mandiri.kode.proses') }}" class="ws-form" data-layanan-form>
    @csrf
    @include('web.mandiri._otp')
    <button type="submit" class="ws-btn ws-btn--primary">Verifikasi</button>
  </form>
  <form method="post" action="{{ route('web.mandiri.kode.ulang') }}" class="ws-akun__lain" data-layanan-form>
    @csrf
    <p class="small text-muted mb-2">Kode belum diterima?</p>
    <button type="submit" class="ws-btn ws-btn--outline" @if ($sisa = $akun->sisaJeda()) data-jeda="{{ $sisa }}" @endif>Minta kode baru</button>
  </form>
  <p class="small text-muted mt-3 mb-0">No. HP atau email salah? <a class="ws-tautan" href="{{ route('web.mandiri.daftar') }}">Daftar ulang</a>.</p>
@endsection
