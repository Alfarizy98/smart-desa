@php
  $sistem = \App\Models\PengaturanSistem::ambil();
  $bagianNama = explode(' ', trim($sistem->nama_aplikasi ?: 'Smart Desa'), 2);
@endphp
<!DOCTYPE html>
<html lang="id">
<!-- Smart Desa — Masuk (konversi halaman FE login). Form POST → login.proses. -->
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="Smart Desa — Masuk ke Sistem Informasi Desa" />
  <meta name="robots" content="noindex" />
  <title>{{ $sistem->nama_aplikasi }} — Masuk</title>
  <link rel="icon" type="image/png" sizes="64x64" href="{{ $sistem->favicon_url }}" />
  <link rel="icon" type="image/x-icon" href="{{ $sistem->favicon ? $sistem->favicon_url : asset('favicon.ico') }}" />
  <link rel="apple-touch-icon" sizes="180x180" href="{{ $sistem->favicon ? $sistem->favicon_url : asset('assets/img/apple-touch-icon.png') }}" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" integrity="sha384-XGjxtQfXaH2tnPFa9x+ruJTuLE3Aa6LhHSWRr1XeTyhezb4abCG4ccI5AkVDxqC+" crossorigin="anonymous" />
  <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet" />
</head>

<body class="login-body">
  <main class="login" aria-label="Halaman masuk">

    <section class="login__brand-panel d-none d-lg-flex" aria-hidden="true">
      <div class="login__brand-inner">
        <div class="login__brand-logo"><img src="{{ $sistem->logo_url }}" alt="Logo {{ $sistem->nama_aplikasi }}" /></div>
        <h1 class="login__brand-title">{{ $sistem->nama_aplikasi }}</h1>
        <p class="login__brand-tagline">
          {{ $sistem->deskripsi_singkat ?: 'Sistem Informasi Desa modern untuk pelayanan administrasi kependudukan yang cepat, akurat, dan transparan.' }}
        </p>

        <ul class="login__features list-unstyled">
          <li>
            <span class="login__feature-icon"><i class="bi bi-people-fill"></i></span>
            <span><strong class="d-block">Data Kependudukan</strong><small>Penduduk, keluarga, mutasi, kelahiran &amp; kematian</small></span>
          </li>
          <li>
            <span class="login__feature-icon"><i class="bi bi-file-earmark-text-fill"></i></span>
            <span><strong class="d-block">Administrasi Surat</strong><small>Layanan surat-menyurat satu pintu</small></span>
          </li>
          <li>
            <span class="login__feature-icon"><i class="bi bi-bar-chart-fill"></i></span>
            <span><strong class="d-block">Laporan &amp; Statistik</strong><small>Pantau perkembangan desa secara real-time</small></span>
          </li>
        </ul>
      </div>
      <p class="login__brand-footer">&copy; {{ date('Y') }} {{ $sistem->teks_footer ?: $sistem->nama_aplikasi }}</p>
    </section>

    <section class="login__form-panel">
      <div class="login__card">

        <div class="login__mini-brand d-lg-none">
          <div class="sidebar__logo"><img src="{{ $sistem->logo_url }}" alt="Logo {{ $sistem->nama_aplikasi }}" /></div>
          <div class="sidebar__brand-text">
            <strong>{{ $bagianNama[0] }}@if(isset($bagianNama[1])) <span>{{ $bagianNama[1] }}</span>@endif</strong>
            <small class="d-block text-muted">{{ $sistem->tagline ?: 'Portal Web Desa Digital' }}</small>
          </div>
        </div>

        <h2 class="login__title">Selamat Datang 👋</h2>
        <p class="login__subtitle">Masuk untuk mengelola data dan layanan desa Anda.</p>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="status">
            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
            <span>{{ session('sukses') }}</span>
          </div>
        @endif

        <div class="alert alert-danger {{ $errors->any() ? 'd-flex' : 'd-none' }} align-items-center gap-2" id="loginAlert" role="alert">
          <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
          <span id="loginAlertMsg">{{ $errors->first() ?: 'Nama pengguna atau kata sandi salah.' }}</span>
        </div>

        <div class="alert alert-info d-none align-items-start gap-2" id="lupaInfo" role="status">
          <i class="bi bi-info-circle-fill mt-1" aria-hidden="true"></i>
          <span>Untuk mengatur ulang kata sandi, hubungi <strong>Super Admin</strong> desa. Super Admin dapat mereset kata sandi Anda dari menu Pengguna.</span>
        </div>

        <form id="loginForm" method="post" action="{{ route('login.proses') }}" novalidate>
          @csrf
          <div class="mb-3">
            <label class="form-label" for="username">Nama Pengguna</label>
            <div class="login__input-group">
              <i class="bi bi-person" aria-hidden="true"></i>
              <input type="text" class="form-control" id="username" name="username" value="{{ old('username') }}"
                     placeholder="mis. andi.baso" autocomplete="username" required @if(! old('username')) autofocus @endif />
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label" for="password">Kata Sandi</label>
            <div class="login__input-group">
              <i class="bi bi-lock" aria-hidden="true"></i>
              <input type="password" class="form-control" id="password" name="password"
                     placeholder="••••••••" autocomplete="current-password" required @if(old('username')) autofocus @endif />
              <button type="button" class="login__toggle-pass" id="togglePass"
                      aria-label="Tampilkan kata sandi" aria-pressed="false">
                <i class="bi bi-eye" aria-hidden="true"></i>
              </button>
            </div>
          </div>

          <div class="d-flex align-items-center justify-content-between mb-4">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="rememberMe" name="remember" value="1" @checked(old('remember')) />
              <label class="form-check-label" for="rememberMe">Ingat saya</label>
            </div>
            <a href="#" class="login__forgot" id="lupaSandi">Lupa kata sandi?</a>
          </div>

          <button type="submit" class="btn btn-primary w-100 login__submit" id="loginBtn">
            <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>
            Masuk
          </button>
        </form>

        @if (app()->environment('local'))
          {{-- Hanya di lingkungan lokal: akun dummy dari PenggunaSeeder --}}
          <div class="login__demo-hint">
            <i class="bi bi-info-circle" aria-hidden="true"></i>
            Demo: nama pengguna <code>andi.baso</code> &middot; kata sandi <code>{{ \Database\Seeders\PenggunaSeeder::KATA_SANDI_DUMMY }}</code>
          </div>
        @endif
      </div>

      <p class="login__form-footer d-lg-none">&copy; {{ date('Y') }} Smart Desa</p>
    </section>
  </main>

  <script @nonce>
    (function () {
      "use strict";
      var form = document.getElementById("loginForm");
      var alertBox = document.getElementById("loginAlert");
      var alertMsg = document.getElementById("loginAlertMsg");
      var userEl = document.getElementById("username");
      var passEl = document.getElementById("password");
      var btn = document.getElementById("loginBtn");
      var toggle = document.getElementById("togglePass");

      toggle.addEventListener("click", function () {
        var show = passEl.type === "password";
        passEl.type = show ? "text" : "password";
        toggle.setAttribute("aria-pressed", String(show));
        toggle.setAttribute("aria-label", show ? "Sembunyikan kata sandi" : "Tampilkan kata sandi");
        toggle.querySelector("i").className = show ? "bi bi-eye-slash" : "bi bi-eye";
        passEl.focus();
      });

      document.getElementById("lupaSandi").addEventListener("click", function (e) {
        e.preventDefault();
        var info = document.getElementById("lupaInfo");
        info.classList.toggle("d-none");
        info.classList.toggle("d-flex");
      });

      form.addEventListener("submit", function (e) {
        if (!userEl.value.trim() || !passEl.value) {
          e.preventDefault();
          alertMsg.textContent = "Nama pengguna dan kata sandi wajib diisi.";
          alertBox.classList.remove("d-none");
          alertBox.classList.add("d-flex");
          (userEl.value.trim() ? passEl : userEl).focus();
          return;
        }
        // cegah kirim ganda
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Memuat…';
      });
    })();
  </script>
</body>
</html>
