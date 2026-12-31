@extends('layouts.app')

@section('title', 'Profil Saya — Smart Desa')

@php
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
  $hak = $user->hakAkses;
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Profil <span>Saya</span></h1>
            <p>Perbarui data akun dan kata sandi yang Anda pakai untuk masuk.</p>
          </div>
          <a href="{{ route('beranda') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        <div class="row g-3">
          <div class="col-12 col-xl-7">
            <form id="profilForm" method="post" action="{{ route('akun.update') }}" novalidate>
              @csrf @method('PUT')
              <section class="card form-section mb-3">
                <div class="card-header"><span class="form-section__icon tint-green"><i class="bi bi-person"></i></span><div class="form-section__meta"><strong>Data Akun</strong><small>Nama &amp; email yang tampil di aplikasi</small></div></div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-md-6">
                      <label class="form-label" for="akUsername">Username</label>
                      <input type="text" class="form-control" id="akUsername" value="{{ $user->username }}" readonly disabled />
                      <div class="form-hint mt-1">Dipakai untuk masuk. Hubungi Super Admin untuk mengganti.</div>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="akHak">Hak Akses</label>
                      <div class="form-control-plaintext" id="akHak">
                        @if ($hak)<span class="badge-soft {{ $hak->badge }}">{{ $hak->nama }}</span>@else<span class="text-soft">-</span>@endif
                      </div>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label req" for="akNama">Nama Lengkap</label>
                      <input type="text" class="form-control {{ $err('nama') }}" id="akNama" name="nama" value="{{ old('nama', $user->name) }}" maxlength="100" required />
                      <x-ferr for="nama" pesan="Nama lengkap wajib diisi." />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label req" for="akEmail">Email</label>
                      <input type="email" class="form-control {{ $err('email') }}" id="akEmail" name="email" value="{{ old('email', $user->email) }}" maxlength="150" required />
                      <x-ferr for="email" pesan="Masukkan email yang valid." />
                    </div>
                  </div>
                  <div class="text-muted-2 small mt-3">
                    <i class="bi bi-clock-history"></i>
                    Login terakhir: {{ $user->login_terakhir?->translatedFormat('d M Y H:i') ?? 'Belum pernah' }}
                  </div>
                </div>
                <div class="card-footer d-flex justify-content-end">
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> Simpan Profil</button>
                </div>
              </section>
            </form>
          </div>

          <div class="col-12 col-xl-5">
            <form id="sandiForm" method="post" action="{{ route('akun.password') }}" novalidate>
              @csrf @method('PUT')
              <section class="card form-section mb-3">
                <div class="card-header"><span class="form-section__icon tint-amber"><i class="bi bi-key"></i></span><div class="form-section__meta"><strong>Ganti Kata Sandi</strong><small>Sesi di perangkat lain akan diakhiri</small></div></div>
                <div class="card-body">
                  <div class="mb-3">
                    <label class="form-label req" for="akLama">Kata Sandi Lama</label>
                    <input type="password" class="form-control {{ $err('password_lama') }}" id="akLama" name="password_lama" autocomplete="current-password" required />
                    <x-ferr for="password_lama" pesan="Kata sandi lama wajib diisi." />
                  </div>
                  <div class="mb-3">
                    <label class="form-label req" for="akBaru">Kata Sandi Baru</label>
                    <input type="password" class="form-control {{ $err('password') }}" id="akBaru" name="password" minlength="8" autocomplete="new-password" required />
                    <x-ferr for="password" pesan="Minimal 8 karakter." />
                  </div>
                  <div class="mb-1">
                    <label class="form-label req" for="akKonfirmasi">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" class="form-control" id="akKonfirmasi" name="password_confirmation" autocomplete="new-password" required />
                    <div class="invalid-feedback">Konfirmasi tidak cocok.</div>
                  </div>
                </div>
                <div class="card-footer d-flex justify-content-end">
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-key"></i> Ganti Kata Sandi</button>
                </div>
              </section>
            </form>
          </div>
        </div>
@endsection

@push('scripts')
  <script @nonce>
    document.addEventListener("DOMContentLoaded", () => {
      if (!window.SD || !window.SD.formGuard) return;
      const $ = (s) => document.querySelector(s);
      window.SD.formGuard($("#profilForm"), { entity: "profil", isEdit: true });
      window.SD.formGuard($("#sandiForm"), {
        entity: "kata sandi", isEdit: true,
        beforeValidate: () => {
          const k = $("#akKonfirmasi");
          k.setCustomValidity(k.value === $("#akBaru").value ? "" : "Konfirmasi tidak cocok.");
        },
      });
    });
  </script>
@endpush
