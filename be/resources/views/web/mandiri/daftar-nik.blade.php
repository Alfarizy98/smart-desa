@extends('web.mandiri._tata', ['tahap' => 1])

@section('title', 'Daftar Layanan Mandiri')

@section('isi')
  <h1>Daftar akun</h1>
  <p class="ws-akun__ket">Untuk warga berusia 17 tahun ke atas yang tercatat di data desa. Siapkan KTP dan Kartu Keluarga.</p>
  <form method="post" action="{{ route('web.mandiri.daftar.nik') }}" class="ws-form" data-layanan-form>
    @csrf
    <div class="mb-4">
      <label class="form-label" for="wmNik">NIK</label>
      <input type="text" class="form-control @error('nik') is-invalid @enderror" id="wmNik" name="nik" value="{{ old('nik', $nik) }}" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" title="16 angka" autocomplete="off" required />
      <x-ferr for="nik" />
      <div class="form-text">16 angka, tertulis di bagian atas KTP.</div>
    </div>
    <button type="submit" class="ws-btn ws-btn--primary">Lanjut</button>
  </form>
  <p class="ws-akun__lain small text-muted">Sudah punya akun? <a class="ws-tautan" href="{{ route('web.mandiri') }}">Masuk</a>.</p>
@endsection
