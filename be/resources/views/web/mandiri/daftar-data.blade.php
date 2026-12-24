@extends('web.mandiri._tata', ['tahap' => 2])

@section('title', 'Data Diri — Daftar Layanan Mandiri')

@push('meta')
  <link href="https://cdn.jsdelivr.net/npm/@eonasdan/tempus-dominus@6.7.7/dist/css/tempus-dominus.min.css" rel="stylesheet" />
@endpush
@push('scripts')
  <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/@eonasdan/tempus-dominus@6.7.7/dist/js/tempus-dominus.min.js"></script>
@endpush

@section('isi')
  <h1>Data diri</h1>
  <p class="ws-akun__ket">Isi sesuai KTP. NIK, nama, tempat dan tanggal lahir dicocokkan dengan data desa. NIK Anda <strong>{{ $nik }}</strong>. <a class="ws-tautan" href="{{ route('web.mandiri.daftar') }}">Ubah NIK</a></p>
  <form method="post" action="{{ route('web.mandiri.daftar.data') }}" class="ws-form" data-layanan-form>
    @csrf
    <div class="mb-3">
      <label class="form-label" for="wmNama">Nama lengkap sesuai KTP</label>
      <input type="text" class="form-control @error('nama') is-invalid @enderror" id="wmNama" name="nama" value="{{ old('nama') }}" maxlength="150" autocomplete="name" required />
      <x-ferr for="nama" />
    </div>
    <div class="mb-3">
      <label class="form-label" for="wmTempat">Tempat lahir</label>
      <input type="text" class="form-control @error('tempat_lahir') is-invalid @enderror" id="wmTempat" name="tempat_lahir" value="{{ old('tempat_lahir') }}" maxlength="100" required />
      <x-ferr for="tempat_lahir" />
    </div>
    <div class="mb-3">
      <label class="form-label" for="wmLahir">Tanggal lahir</label>
      <div class="input-group has-validation ws-tanggal" id="wmLahirGrup" data-tanggal-lahir data-td-target-input="nearest" data-td-target-toggle="nearest">
        <input type="text" class="form-control @error('tanggal_lahir') is-invalid @enderror" id="wmLahir" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" data-td-target="#wmLahirGrup" inputmode="numeric" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" maxlength="10" placeholder="dd/mm/yyyy" title="dd/mm/yyyy, contoh 17/08/1990" autocomplete="off" required />
        <button type="button" class="input-group-text" data-td-target="#wmLahirGrup" data-td-toggle="datetimepicker" aria-label="Buka kalender"><i class="bi bi-calendar3" aria-hidden="true"></i></button>
        <x-ferr for="tanggal_lahir" />
      </div>
    </div>
    <div class="mb-3">
      <label class="form-label" for="wmHp">No. HP</label>
      <input type="tel" class="form-control @error('no_hp') is-invalid @enderror" id="wmHp" name="no_hp" value="{{ old('no_hp') }}" maxlength="20" autocomplete="tel" placeholder="08…" required />
      <x-ferr for="no_hp" />
    </div>
    <fieldset class="mb-3">
      <legend class="form-label">Kirim kode OTP ke</legend>
      <div class="form-check"><input class="form-check-input" type="radio" name="kanal" id="wmKanalHp" value="hp" @checked(old('kanal', 'hp') === 'hp') /><label class="form-check-label" for="wmKanalHp">WhatsApp (ke no. HP)</label></div>
      <div class="form-check"><input class="form-check-input" type="radio" name="kanal" id="wmKanalEmail" value="email" @checked(old('kanal') === 'email') /><label class="form-check-label" for="wmKanalEmail">Email</label></div>
    </fieldset>
    <div class="mb-3">
      <label class="form-label" for="wmEmail">Email</label>
      <input type="email" class="form-control @error('email') is-invalid @enderror" id="wmEmail" name="email" value="{{ old('email') }}" maxlength="150" autocomplete="email" required />
      <x-ferr for="email" />
    </div>
    @include('web.mandiri._sandi-baru')
    <div class="form-check mb-4">
      <input class="form-check-input @error('setuju') is-invalid @enderror" type="checkbox" name="setuju" id="wmSetuju" value="1" @checked(old('setuju')) required />
      <label class="form-check-label" for="wmSetuju">Saya setuju data pribadi saya diproses pemerintah desa untuk verifikasi akun dan layanan surat, sesuai UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.</label>
      <x-ferr for="setuju" />
    </div>
    @error('otp')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
    <button type="submit" class="ws-btn ws-btn--primary">Daftar &amp; Minta Kode OTP</button>
  </form>

  @if (session('tidak_cocok'))
    <div class="modal fade" id="wmTidakCocok" tabindex="-1" aria-labelledby="wmTidakCocokJudul" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title h5" id="wmTidakCocokJudul">Data Anda belum cocok</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <p class="mb-0">Data yang Anda isi tidak sama dengan data di desa, jadi kode OTP belum dikirim. Periksa kembali isian Anda, atau ajukan verifikasi agar petugas memeriksanya.</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="ws-btn ws-btn--outline" data-bs-dismiss="modal">Perbaiki Data</button>
            <form method="post" action="{{ route('web.mandiri.daftar.verifikasi') }}">
              @csrf
              <button type="submit" class="ws-btn ws-btn--primary">Ajukan Verifikasi</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  @endif
@endsection

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const el = document.getElementById('wmTidakCocok');
      if (el && window.bootstrap) bootstrap.Modal.getOrCreateInstance(el).show();
    });
  </script>
@endpush
