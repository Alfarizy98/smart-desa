@extends('web.mandiri._tata', ['tahap' => 2])

@section('title', 'Data Diri — Daftar Layanan Mandiri')

@section('isi')
  <h1>Data diri</h1>
  <p class="ws-akun__ket">Isi sesuai KTP dan Kartu Keluarga. Data ini dicocokkan dengan data desa untuk NIK <strong>{{ $d['nik'] }}</strong>. <a class="ws-tautan" href="{{ route('web.mandiri.daftar') }}">Ubah NIK</a></p>
  <form method="post" action="{{ route('web.mandiri.daftar.data') }}" class="ws-form" data-layanan-form>
    @csrf
    <div class="mb-3">
      <label class="form-label" for="wmNama">Nama lengkap</label>
      <input type="text" class="form-control @error('nama') is-invalid @enderror" id="wmNama" name="nama" value="{{ old('nama', $d['nama'] ?? '') }}" maxlength="150" autocomplete="name" required />
      <x-ferr for="nama" />
    </div>
    <div class="mb-3">
      <label class="form-label" for="wmLahir">Tanggal lahir</label>
      <input type="date" class="form-control @error('tanggal_lahir') is-invalid @enderror" id="wmLahir" name="tanggal_lahir" value="{{ old('tanggal_lahir', $d['tanggal_lahir'] ?? '') }}" max="{{ now()->toDateString() }}" autocomplete="bday" required />
      <x-ferr for="tanggal_lahir" />
    </div>
    <div class="mb-3">
      <label class="form-label" for="wmKk">No. Kartu Keluarga</label>
      <input type="text" class="form-control @error('no_kk') is-invalid @enderror" id="wmKk" name="no_kk" value="{{ old('no_kk', $d['no_kk'] ?? '') }}" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" title="16 angka" autocomplete="off" required />
      <x-ferr for="no_kk" />
    </div>
    <div class="mb-4">
      <label class="form-label" for="wmHp">No. HP</label>
      <input type="tel" class="form-control @error('no_hp') is-invalid @enderror" id="wmHp" name="no_hp" value="{{ old('no_hp', $d['no_hp'] ?? '') }}" maxlength="20" autocomplete="tel" placeholder="08…" required />
      <x-ferr for="no_hp" />
      <div class="form-text">Petugas mengirim kode OTP ke nomor ini. Pakai nomor yang terhubung WhatsApp bila ada.</div>
    </div>
    <button type="submit" class="ws-btn ws-btn--primary">Lanjut</button>
  </form>
@endsection
