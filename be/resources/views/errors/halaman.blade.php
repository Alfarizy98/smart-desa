{{-- ==========================================================================
     Kerangka halaman error Smart Desa (konversi 403/404/500/503.html FE).
     Dipakai lewat @include('errors.halaman', [...]) dari errors/<kode>.blade.php.

     Parameter:
       kode      int    kode HTTP (404)
       judul     string judul besar
       pesan     string penjelasan untuk pengguna (Bahasa Indonesia)
       ikon      string kelas Bootstrap Icon (bi-compass)
       tint      string tint-green | tint-amber | tint-rose
       varian    string '' | 'warning' | 'danger' (warna kode besar)
       aksi      array  urutan tombol: beranda | kembali | muat-ulang | masuk
                         (tombol pertama = primer, sisanya ghost)

     Halaman ini SENGAJA mandiri: tanpa layout, query DB, atau session,
     supaya tetap tampil walau sumber error-nya ada di DB/layout.
     ========================================================================== --}}
@php
  $teks = [419 => 'Page Expired'][$kode] ?? \Symfony\Component\HttpFoundation\Response::$statusTexts[$kode] ?? 'Error';
  $kodeTeks = $kode.'_'.strtoupper(preg_replace('/[^A-Za-z]+/', '_', $teks));
  // Di area admin → dasbor; selain itu → beranda situs publik
  $beranda = request()->is('admin', 'admin/*') ? url('/admin') : url('/');
  $varian = $varian ?? '';
  $aksi = array_values(array_filter($aksi ?? ['beranda'], fn ($a) => $a !== 'masuk' || \Illuminate\Support\Facades\Route::has('login')));
  $tombol = [
      'beranda' => ['bi-house-door', 'Kembali ke Beranda'],
      'kembali' => ['bi-arrow-left', 'Halaman Sebelumnya'],
      'muat-ulang' => ['bi-arrow-clockwise', $kode === 503 ? 'Coba Lagi' : 'Muat Ulang'],
      'masuk' => ['bi-box-arrow-in-right', $kode === 401 ? 'Masuk' : 'Masuk dengan Akun Lain'],
  ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex" />
  <meta name="description" content="Smart Desa — {{ $judul }}" />
  <title>{{ $kode }} — {{ $judul }} · Smart Desa</title>
  <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('assets/img/favicon.png') }}" />
  <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}" />
  <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/img/apple-touch-icon.png') }}" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" integrity="sha384-XGjxtQfXaH2tnPFa9x+ruJTuLE3Aa6LhHSWRr1XeTyhezb4abCG4ccI5AkVDxqC+" crossorigin="anonymous" />
  <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet" />
</head>

<body class="error-body">
  <main class="error @if($varian) error--{{ $varian }} @endif" aria-labelledby="errTitle">

    <div class="error__brand">
      <div class="sidebar__logo"><img src="{{ asset('assets/img/logo-icon.png') }}" alt="Logo Smart Desa" /></div>
      <div class="sidebar__brand-text">
        <strong>Smart <span>Desa</span></strong>
        <small>Portal Web Desa Digital</small>
      </div>
    </div>

    <div class="error__card">
      <div class="error__code" aria-hidden="true">{{ $kode }}</div>
      <div class="error__icon {{ $tint }}" aria-hidden="true"><i class="bi {{ $ikon }}"></i></div>

      <h1 class="error__title" id="errTitle">{{ $judul }}</h1>
      <p class="error__desc">{{ $pesan }}</p>

      <div class="error__actions">
        @foreach ($aksi as $a)
          @php [$ik, $label] = $tombol[$a]; $kelas = 'btn '.($loop->first ? 'btn-primary' : 'btn-ghost').' d-inline-flex align-items-center gap-2'; @endphp
          @if ($a === 'beranda')
            <a href="{{ $beranda }}" class="{{ $kelas }}"><i class="bi {{ $ik }}" aria-hidden="true"></i> {{ $label }}</a>
          @elseif ($a === 'masuk')
            <a href="{{ route('login') }}" class="{{ $kelas }}"><i class="bi {{ $ik }}" aria-hidden="true"></i> {{ $label }}</a>
          @else
            <button type="button" class="{{ $kelas }}" data-err-aksi="{{ $a }}"><i class="bi {{ $ik }}" aria-hidden="true"></i> {{ $label }}</button>
          @endif
        @endforeach
      </div>

      <p class="error__meta">
        Kode kesalahan: <code>{{ $kodeTeks }}</code> ·
        Butuh bantuan? Hubungi operator desa.
      </p>
    </div>

    <p class="error__footer">&copy; {{ date('Y') }} Smart Desa — Sistem Informasi Desa</p>
  </main>

  <script @nonce>
    // UX saja: tombol kembali / muat ulang
    document.querySelectorAll("[data-err-aksi]").forEach(function (b) {
      b.addEventListener("click", function () {
        if (b.dataset.errAksi === "muat-ulang") { window.location.reload(); return; }
        if (history.length > 1) { history.back(); } else { window.location.href = @json($beranda); }
      });
    });
  </script>
</body>
</html>
