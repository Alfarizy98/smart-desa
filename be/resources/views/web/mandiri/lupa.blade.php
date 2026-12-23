@extends('web.mandiri._tata')

@section('title', 'Lupa Kata Sandi — Layanan Mandiri')

@section('isi')
  <h1>Lupa kata sandi</h1>
  <p class="ws-akun__ket">Kode OTP dikirim ke no. HP atau email yang Anda daftarkan.</p>
  <form method="post" action="{{ route('web.mandiri.lupa.proses') }}" class="ws-form" data-layanan-form>
    @csrf
    <div class="mb-4">
      <label class="form-label" for="wmNik">NIK atau no. HP</label>
      <input type="text" class="form-control @error('nik') is-invalid @enderror" id="wmNik" name="nik" value="{{ old('nik') }}" inputmode="numeric" maxlength="25" autocomplete="username" required />
      <x-ferr for="nik" />
    </div>
    <button type="submit" class="ws-btn ws-btn--primary">Minta Kode OTP</button>
  </form>
  <p class="ws-akun__lain small text-muted">Sudah menerima kode? <a class="ws-tautan" href="{{ route('web.mandiri.sandi') }}">Masukkan kode</a>. No. HP sudah berganti? Hubungi kantor desa.</p>
@endsection
