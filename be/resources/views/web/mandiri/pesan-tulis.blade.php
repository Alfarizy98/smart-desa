{{-- Tulis pesan baru ke petugas kantor desa. --}}
@extends('web.mandiri._tata', ['lebar' => 'dasbor'])

@section('title', 'Tulis Pesan — Layanan Mandiri')

@section('isi')
  <a class="ws-kembali" href="{{ route('web.mandiri.pesan', ['tab' => 'terkirim']) }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Pesan Keluar</a>

  <form method="post" action="{{ route('web.mandiri.pesan.kirim') }}" class="ws-ajukan" novalidate data-layanan-form>
    @csrf
    <div class="ws-ajukan__kartu">
      <h1>Tulis pesan</h1>

      <div class="ws-ajukan__isian">
        <label for="wmSubjek">Subjek</label>
        <input type="text" class="form-control @error('subjek') is-invalid @enderror" id="wmSubjek" name="subjek" value="{{ old('subjek') }}" maxlength="100" placeholder="Contoh: Pertanyaan syarat SKCK" required />
        <x-ferr for="subjek" pesan="Tulis subjek pesan." />
      </div>

      <div class="ws-ajukan__isian mb-0">
        <label for="wmIsiPesan">Isi pesan</label>
        <textarea class="form-control @error('isi') is-invalid @enderror" id="wmIsiPesan" name="isi" rows="7" maxlength="2000" placeholder="Tulis pesan Anda" required>{{ old('isi') }}</textarea>
        <x-ferr for="isi" pesan="Tulis isi pesan." />
        <small>Petugas kantor desa membalas pada jam kerja. Jangan menuliskan kata sandi atau kode OTP.</small>
      </div>
    </div>

    <button type="submit" class="ws-ajukan__lanjut ws-pesan-kirim"><i class="bi bi-send" aria-hidden="true"></i> Kirim pesan</button>
  </form>
@endsection
