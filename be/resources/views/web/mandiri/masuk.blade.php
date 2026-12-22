@extends('web.mandiri._tata')

@section('title', 'Masuk Layanan Mandiri')

@section('isi')
  <h1>Masuk Layanan Mandiri</h1>
  <p class="ws-akun__ket">Gunakan NIK dan PIN yang Anda buat saat mendaftar.</p>
  <form method="post" action="{{ route('web.mandiri.masuk') }}" class="ws-form" data-layanan-form>
    @csrf
    <div class="mb-3">
      <label class="form-label" for="wmNik">NIK</label>
      <input type="text" class="form-control @error('nik') is-invalid @enderror" id="wmNik" name="nik" value="{{ old('nik') }}" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" title="16 angka" autocomplete="username" required />
      <x-ferr for="nik" />
    </div>
    <div class="mb-4">
      <label class="form-label" for="wmPin">PIN</label>
      <input type="password" class="form-control @error('pin') is-invalid @enderror" id="wmPin" name="pin" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" title="6 angka" autocomplete="current-password" required />
      <x-ferr for="pin" />
    </div>
    <button type="submit" class="ws-btn ws-btn--primary">Masuk</button>
  </form>

  <div class="ws-akun__lain">
    <p class="mb-2"><strong>Belum punya akun?</strong></p>
    <a href="{{ route('web.mandiri.daftar') }}" class="ws-btn ws-btn--outline w-100">Daftar dengan NIK</a>
    <p class="small text-muted mt-3 mb-0">Sudah menerima kode OTP? <a class="ws-tautan" href="{{ route('web.mandiri.aktivasi') }}">Masukkan kode</a>.<br />Lupa PIN? Minta kode baru ke petugas di kantor desa.</p>
  </div>
@endsection
