{{-- Halaman masuk Layanan Mandiri: layar terbelah — foto desa (gambar hero situs) + kartu masuk NIK & PIN. --}}
@php
  use App\Models\IdentitasDesa;
  use App\Models\PengaturanSistem;
  use App\Models\PengaturanWeb;

  $desa = IdentitasDesa::ambil();
  $sistem = PengaturanSistem::ambil();
  $temaWeb = \App\Support\Tema\TemaAktif::sekarang();
  $cssTema = $temaWeb->tema->berkasCss();
  $namaDesa = $desa->nama_desa ? "{$desa->sebutan_desa} {$desa->nama_desa}" : ($sistem->nama_aplikasi ?: 'Smart Desa');
  $logoDesa = $desa->logo_url ?? asset('assets/img/logo-icon.png');
  $foto = PengaturanWeb::ambil()->gambar_hero_url;
  $wilayah = collect([
      $desa->nama_kecamatan ? 'Kecamatan '.$desa->nama_kecamatan : null,
      $desa->nama_kabupaten ? 'Kabupaten '.$desa->nama_kabupaten : null,
  ])->filter()->implode(' · ');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex" />
  <title>Masuk Layanan Mandiri — {{ $namaDesa }}</title>
  <link rel="icon" type="image/png" href="{{ $desa->logo_url ?? $sistem->favicon_url }}" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="{{ $temaWeb->urlFont() }}" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" integrity="sha384-XGjxtQfXaH2tnPFa9x+ruJTuLE3Aa6LhHSWRr1XeTyhezb4abCG4ccI5AkVDxqC+" crossorigin="anonymous" />
  <link href="{{ asset('assets/css/web.css') }}?v={{ filemtime(public_path('assets/css/web.css')) }}" rel="stylesheet" />
  @if ($cssTema)
    <link href="{{ route('web.tema.css', $temaWeb->tema->slug) }}?v={{ $temaWeb->tema->versi }}.{{ filemtime($cssTema) }}" rel="stylesheet" />
  @endif
  <style>:root { {!! $temaWeb->variabelCss() !!} }</style>
</head>
<body class="ws ws-masuk-body tema-{{ $temaWeb->tema->slug }}">
  <div class="ws-masuk">
    <aside @class(['ws-masuk__foto', 'is-polos' => ! $foto]) @if ($foto) style="--ws-masuk-foto: url('{{ $foto }}')" @endif>
      <div class="ws-masuk__merek">
        <span class="ws-masuk__logo"><img src="{{ $logoDesa }}" alt="Logo {{ $namaDesa }}" width="64" height="64" /></span>
        <p class="ws-masuk__label">Layanan Mandiri Warga</p>
        <p class="ws-masuk__desa">{{ $namaDesa }}</p>
        @if ($wilayah)<p class="ws-masuk__wilayah">{{ $wilayah }}</p>@endif
      </div>
    </aside>

    <main class="ws-masuk__isi" id="konten">
      <div class="ws-masuk__wadah">
        <div class="ws-masuk__kartu">
          <h1>Masuk ke akun Anda</h1>
          @if (session('sukses'))<div class="alert alert-success py-2 small" role="status">{{ session('sukses') }}</div>@endif
          @if (session('gagal'))<div class="alert alert-danger py-2 small" role="alert">{{ session('gagal') }}</div>@endif
          <form method="post" action="{{ route('web.mandiri.masuk.proses') }}" novalidate data-layanan-form>
            @csrf
            <div class="ws-masuk__isian">
              <label for="wmNik">NIK</label>
              <input type="text" class="form-control @error('nik') is-invalid @enderror" id="wmNik" name="nik" value="{{ old('nik') }}" inputmode="numeric" maxlength="16" placeholder="16 digit sesuai KTP" autocomplete="username" required autofocus />
              <x-ferr for="nik" pesan="Isi NIK 16 digit." />
            </div>
            <div class="ws-masuk__isian">
              <div class="ws-masuk__baris"><label for="wmSandi">PIN</label><a href="{{ route('web.mandiri.lupa') }}">Lupa PIN?</a></div>
              <div @class(['ws-masuk__pin', 'is-invalid' => $errors->has('password')])>
                <input type="password" class="form-control @error('password') is-invalid @enderror" id="wmSandi" name="password" inputmode="numeric" maxlength="72" placeholder="6 digit angka" autocomplete="current-password" required />
                <button type="button" class="ws-masuk__intip" data-intip="#wmSandi" aria-label="Tampilkan PIN" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
              </div>
              <x-ferr for="password" pesan="Masukkan PIN Anda." />
            </div>
            <button type="submit" class="ws-masuk__tombol">Masuk</button>
          </form>
        </div>

        <p class="ws-masuk__pisah"><span>Belum punya akun?</span></p>
        <a class="ws-masuk__daftar" href="{{ route('web.mandiri.daftar') }}">Daftar dengan NIK</a>

        <a class="ws-masuk__kembali" href="{{ route('web.beranda') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke situs desa</a>
        <p class="ws-masuk__hak">© {{ now()->year }} Pemerintah {{ $namaDesa }}</p>
      </div>
    </main>
  </div>
  <script src="{{ asset('assets/js/web-layanan.js') }}?v={{ filemtime(public_path('assets/js/web-layanan.js')) }}"></script>
</body>
</html>
