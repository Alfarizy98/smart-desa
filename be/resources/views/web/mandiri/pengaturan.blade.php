{{-- Pengaturan profil akun Layanan Mandiri: ringkasan akun + ganti PIN login. --}}
@extends('web.mandiri._tata', ['lebar' => 'dasbor'])

@section('title', 'Pengaturan — Layanan Mandiri')

@section('isi')
  <h1 class="ws-judul-panel">Pengaturan</h1>

  <div class="ws-atur">
    <section class="ws-biodata-panel" aria-labelledby="atAkun">
      <div class="ws-biodata-panel__kepala">
        <span class="ws-ikon-kotak" aria-hidden="true"><i class="bi bi-person-circle"></i></span>
        <div>
          <h2 id="atAkun">Profil akun</h2>
          <span class="ws-biodata-panel__sub">Data akun dipakai untuk masuk ke Layanan Mandiri.</span>
        </div>
      </div>
      <dl class="ws-atur__data">
        <div><dt>Nama</dt><dd>{{ \Illuminate\Support\Str::title(mb_strtolower($akun->nama)) }}</dd></div>
        <div><dt>NIK</dt><dd>{{ \App\Models\Penduduk::samarkanNik($akun->nik) }}</dd></div>
        <div><dt>No. HP</dt><dd>{{ $akun->no_hp ? \App\Models\WargaAkun::samarkanHp($akun->no_hp) : '-' }}</dd></div>
        <div><dt>Status akun</dt><dd><span class="ws-status is-selesai">{{ $akun->status }}</span></dd></div>
        <div><dt>Masuk terakhir</dt><dd>{{ $akun->login_terakhir?->translatedFormat('d F Y H:i') ?? '-' }}</dd></div>
      </dl>
      <p class="ws-biodata-panel__ket mb-0">Nama dan NIK mengikuti data desa. Ada yang salah? <a class="ws-tautan" href="{{ route('web.mandiri.koreksi') }}">Ajukan koreksi</a>.</p>
    </section>

    <section class="ws-biodata-panel" aria-labelledby="atPin">
      <div class="ws-biodata-panel__kepala">
        <span class="ws-ikon-kotak" aria-hidden="true"><i class="bi bi-shield-lock"></i></span>
        <div>
          <h2 id="atPin">Ganti PIN login</h2>
          <span class="ws-biodata-panel__sub">PIN 6 digit dipakai bersama NIK saat masuk.</span>
        </div>
      </div>

      <form method="post" action="{{ route('web.mandiri.pengaturan.pin') }}" class="ws-atur__form" novalidate data-layanan-form>
        @csrf @method('PUT')
        <div class="ws-ajukan__isian">
          <label for="atPinLama">PIN lama</label>
          <input type="password" class="form-control @error('pin_lama') is-invalid @enderror" id="atPinLama" name="pin_lama" maxlength="72" autocomplete="current-password" required />
          <x-ferr for="pin_lama" pesan="Masukkan PIN yang Anda pakai sekarang." />
        </div>
        <div class="ws-ajukan__isian">
          <label for="atPinBaru">PIN baru</label>
          <input type="password" class="form-control @error('password') is-invalid @enderror" id="atPinBaru" name="password" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="new-password" aria-describedby="atPinKet" required />
          <x-ferr for="password" pesan="Masukkan PIN baru." />
          <small id="atPinKet">6 digit angka. Hindari angka berurutan/berulang, tanggal lahir, atau potongan NIK dan no. HP.</small>
        </div>
        <div class="ws-ajukan__isian">
          <label for="atPinUlang">Ulangi PIN baru</label>
          <input type="password" class="form-control" id="atPinUlang" name="password_confirmation" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="new-password" required />
        </div>
        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" id="atTampil" data-tampil-pin />
          <label class="form-check-label small" for="atTampil">Tampilkan PIN</label>
        </div>
        <button type="submit" class="ws-ajukan__lanjut ws-pesan-kirim mt-0"><i class="bi bi-check-lg" aria-hidden="true"></i> Simpan PIN baru</button>
        <p class="ws-biodata-panel__ket">Setelah PIN diganti, perangkat lain yang masih masuk dengan akun ini otomatis keluar.</p>
      </form>
    </section>
  </div>
@endsection
