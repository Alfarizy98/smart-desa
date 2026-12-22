@extends('web.mandiri._tata')

@section('title', 'Masukkan Kode OTP')

@section('isi')
  @if (session('terkirim'))
    <div class="alert alert-success" role="status">Permintaan terkirim ke petugas desa. Halaman ini boleh ditutup; setelah menerima kode, buka lagi lewat Layanan Mandiri, lalu "Masukkan kode".</div>
  @endif
  <h1>Masukkan kode OTP</h1>
  <p class="ws-akun__ket">Masukkan kode dari petugas, lalu buat PIN untuk masuk. Kode berlaku {{ \App\Models\WargaAkun::OTP_JAM }} jam.</p>
  <form method="post" action="{{ route('web.mandiri.aktivasi.proses') }}" class="ws-form" data-layanan-form>
    @csrf
    <div class="mb-3">
      <label class="form-label" for="wmNik">NIK</label>
      <input type="text" class="form-control @error('nik') is-invalid @enderror" id="wmNik" name="nik" value="{{ old('nik', $nik) }}" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" title="16 angka" autocomplete="username" required />
      <x-ferr for="nik" />
    </div>
    <div class="mb-3">
      <label class="form-label" for="wmOtp">Kode OTP</label>
      <input type="text" class="form-control ws-kode-isi @error('otp') is-invalid @enderror" id="wmOtp" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" title="6 angka" autocomplete="one-time-code" required />
      <x-ferr for="otp" />
    </div>
    <div class="mb-3">
      <label class="form-label" for="wmPin">PIN baru</label>
      <input type="password" class="form-control @error('pin') is-invalid @enderror" id="wmPin" name="pin" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" title="6 angka" autocomplete="new-password" required />
      <x-ferr for="pin" />
      <div class="form-text">6 angka. Jangan pakai tanggal lahir atau angka berurutan.</div>
    </div>
    <div class="mb-4">
      <label class="form-label" for="wmPin2">Ulangi PIN</label>
      <input type="password" class="form-control" id="wmPin2" name="pin_confirmation" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" title="6 angka" autocomplete="new-password" required />
    </div>
    <button type="submit" class="ws-btn ws-btn--primary">Aktifkan Akun</button>
  </form>
  <p class="ws-akun__lain small text-muted">Petugas tidak akan pernah menanyakan PIN Anda.</p>
@endsection
