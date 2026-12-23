@extends('web.mandiri._tata')

@section('title', 'Masuk Layanan Mandiri')

@section('isi')
  <h1>Masuk Layanan Mandiri</h1>
  <p class="ws-akun__ket">Gunakan NIK atau no. HP dan kata sandi Anda.</p>
  <form method="post" action="{{ route('web.mandiri.masuk.proses') }}" class="ws-form" data-layanan-form>
    @csrf
    <div class="mb-3">
      <label class="form-label" for="wmNik">NIK atau no. HP</label>
      <input type="text" class="form-control @error('nik') is-invalid @enderror" id="wmNik" name="nik" value="{{ old('nik') }}" inputmode="numeric" maxlength="25" autocomplete="username" required />
      <x-ferr for="nik" />
    </div>
    <div class="mb-4">
      <div class="d-flex justify-content-between"><label class="form-label" for="wmSandi">Kata sandi</label><a class="ws-tautan small" href="{{ route('web.mandiri.lupa') }}">Lupa kata sandi?</a></div>
      <input type="password" class="form-control @error('password') is-invalid @enderror" id="wmSandi" name="password" maxlength="72" autocomplete="current-password" required />
      <x-ferr for="password" />
    </div>
    <button type="submit" class="ws-btn ws-btn--primary">Masuk</button>
  </form>

  <div class="ws-akun__lain">
    <p class="mb-2"><strong>Belum punya akun?</strong></p>
    <a href="{{ route('web.mandiri.daftar') }}" class="ws-btn ws-btn--outline w-100">Daftar</a>
    <p class="small text-muted mt-3 mb-0">Sudah mendaftar tetapi belum memasukkan kode OTP? Masuk seperti biasa, lalu isi kodenya.</p>
  </div>
@endsection
