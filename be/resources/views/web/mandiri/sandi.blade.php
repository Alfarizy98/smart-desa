@extends('web.mandiri._tata')

@section('title', 'Kata Sandi Baru — Layanan Mandiri')

@section('isi')
  <h1>Buat kata sandi baru</h1>
  <p class="ws-akun__ket">Kode OTP berlaku {{ \App\Models\WargaAkun::OTP_JAM }} jam.@if (app(\App\Contracts\PengirimPesan::class)->lewatPetugas()) Kode dikirim oleh petugas desa, jadi bisa perlu waktu pada jam kerja.@endif</p>
  <form method="post" action="{{ route('web.mandiri.sandi.proses') }}" class="ws-form" data-layanan-form>
    @csrf
    <div class="mb-3">
      <label class="form-label" for="wmNik">NIK atau no. HP</label>
      <input type="text" class="form-control @error('nik') is-invalid @enderror" id="wmNik" name="nik" value="{{ old('nik', $nik) }}" inputmode="numeric" maxlength="25" autocomplete="username" required />
      <x-ferr for="nik" />
    </div>
    @include('web.mandiri._otp')
    @include('web.mandiri._sandi-baru')
    <button type="submit" class="ws-btn ws-btn--primary">Simpan Kata Sandi</button>
  </form>
  <p class="ws-akun__lain small text-muted"><a class="ws-tautan" href="{{ route('web.mandiri.lupa') }}">Minta kode baru</a></p>
@endsection
