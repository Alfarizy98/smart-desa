{{-- Kerangka area akun warga: sidebar (laci di HP) + isi. Dipakai _tata bila warga sedang masuk. --}}
@php
  use App\Models\IdentitasDesa;
  use App\Models\PengaturanSistem;

  $desa = IdentitasDesa::ambil();
  $sistem = PengaturanSistem::ambil();
  $temaWeb = \App\Support\Tema\TemaAktif::sekarang();
  $cssTema = $temaWeb->tema->berkasCss();
  $namaDesa = $desa->nama_desa ? "{$desa->sebutan_desa} {$desa->nama_desa}" : ($sistem->nama_aplikasi ?: 'Smart Desa');
  $logoDesa = $desa->logo_url ?? asset('assets/img/logo-icon.png');
  $akun = \Illuminate\Support\Facades\Auth::guard('warga')->user();
  $aktif = $akun->isAktif();
  $kata = preg_split('/\s+/', trim($akun->nama));
  $inisial = mb_strtoupper(mb_substr($kata[0], 0, 1).mb_substr($kata[1] ?? '', 0, 1));
  // Balasan petugas yang belum dibuka warga → lencana di menu Pesan
  $pesanBaru = $aktif ? \App\Models\Pesan::where('warga_akun_id', $akun->id)->where('dari', \App\Models\Pesan::PETUGAS)->whereNull('dibaca_at')->count() : 0;
  $siaga = \App\Models\PeringatanWarga::berlakuUrut();
  // [route, ikon, label, pola route yang ikut menandai menu ini aktif, lencana]
  $menu = array_values(array_filter([
      ['web.mandiri.beranda', 'bi-house-door', 'Beranda', ['web.mandiri.beranda']],
      ['web.mandiri.cuaca', 'bi-cloud-lightning-rain', 'Cuaca', ['web.mandiri.cuaca'], $siaga->count()],
      $aktif ? ['web.mandiri.surat.saya', 'bi-file-earmark-text', 'Surat', ['web.mandiri.surat', 'web.mandiri.surat.*']] : ['web.mandiri.surat', 'bi-file-earmark-text', 'Jenis Surat', ['web.mandiri.surat', 'web.mandiri.surat.*']],
      $aktif ? ['web.mandiri.dokumen', 'bi-folder2-open', 'Dokumen', ['web.mandiri.dokumen', 'web.mandiri.dokumen.tambah']] : null,
      $aktif ? ['web.mandiri.biodata', 'bi-person-vcard', 'Biodata', ['web.mandiri.biodata', 'web.mandiri.koreksi']] : null,
      $aktif ? ['web.mandiri.pesan', 'bi-envelope-open', 'Pesan', ['web.mandiri.pesan', 'web.mandiri.pesan.*'], $pesanBaru] : null,
      $aktif ? ['web.mandiri.pengaturan', 'bi-gear', 'Pengaturan', ['web.mandiri.pengaturan']] : null,
  ]));
  $judulHalaman = trim($__env->yieldContent('title'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>{{ $judulHalaman !== '' ? $judulHalaman.' — '.$namaDesa : $namaDesa }}</title>
  @stack('meta')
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
  <link href="{{ asset('assets/css/bmkg.css') }}?v={{ filemtime(public_path('assets/css/bmkg.css')) }}" rel="stylesheet" />
  <style>:root { {!! $temaWeb->variabelCss() !!} }</style>
</head>
<body class="ws ws-panel-body tema-{{ $temaWeb->tema->slug }}">
  <a class="visually-hidden-focusable ws-skip" href="#konten">Lewati ke konten</a>

  <header class="ws-panel-atas d-lg-none">
    <button class="ws-panel-atas__tombol" type="button" data-bs-toggle="offcanvas" data-bs-target="#wmSisi" aria-controls="wmSisi" aria-label="Buka menu"><i class="bi bi-list" aria-hidden="true"></i></button>
    <a class="ws-panel-merek" href="{{ route('web.mandiri.beranda') }}"><img src="{{ $logoDesa }}" alt="" width="32" height="32" /><span>{{ $namaDesa }}</span></a>
  </header>

  <div class="ws-panel">
    <aside class="ws-sisi offcanvas-lg offcanvas-start" tabindex="-1" id="wmSisi" aria-labelledby="wmSisiJudul">
      <div class="ws-sisi__kepala">
        <a class="ws-panel-merek" href="{{ route('web.mandiri.beranda') }}" id="wmSisiJudul">
          <img src="{{ $logoDesa }}" alt="" width="38" height="38" />
          <span>{{ $namaDesa }}<small>Layanan Mandiri</small></span>
        </a>
        <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#wmSisi" aria-label="Tutup menu"></button>
      </div>
      {{-- Profil akun: di bawah brand, di atas menu --}}
      <a class="ws-sisi__saya" href="{{ $aktif ? route('web.mandiri.pengaturan') : route('web.mandiri.beranda') }}" title="Pengaturan profil">
        <span class="ws-sisi__inisial" aria-hidden="true">{{ $inisial }}</span>
        <span><strong>{{ \Illuminate\Support\Str::title(mb_strtolower($akun->nama)) }}</strong><small>NIK {{ \App\Models\Penduduk::samarkanNik($akun->nik) }}</small></span>
      </a>
      <nav aria-label="Menu Layanan Mandiri">
        <p class="ws-sisi__judul" aria-hidden="true">Menu</p>
        <ul class="ws-sisi__menu">
          @foreach ($menu as $m)
            @php [$rute, $ikon, $label, $pola] = $m; $lencana = $m[4] ?? 0; @endphp
            @php $kini = request()->routeIs(...$pola); @endphp
            <li><a @class(['is-kini' => $kini]) href="{{ route($rute) }}" @if ($kini) aria-current="page" @endif><i class="bi {{ $ikon }}" aria-hidden="true"></i>{{ $label }}@if ($lencana)<span class="ws-sisi__lencana" title="{{ $lencana }} baru">{{ $lencana > 99 ? '99+' : $lencana }}<span class="visually-hidden"> baru</span></span>@endif</a></li>
          @endforeach
        </ul>
        <p class="ws-sisi__judul ws-sisi__judul--lain" aria-hidden="true">Lainnya</p>
        <ul class="ws-sisi__menu ws-sisi__menu--lain">
          @if ($aktif)<li><a href="{{ route('web.pengaduan') }}"><i class="bi bi-megaphone" aria-hidden="true"></i>Pengaduan</a></li>@endif
          <li><a href="{{ route('web.perpustakaan') }}" target="_blank" rel="noopener"><i class="bi bi-book" aria-hidden="true"></i>Perpustakaan</a></li>
          <li><a href="{{ route('web.beranda') }}"><i class="bi bi-globe2" aria-hidden="true"></i>Situs Desa</a></li>
        </ul>
      </nav>
      <div class="ws-sisi__kaki">
        <form method="post" action="{{ route('web.mandiri.keluar') }}">
          @csrf
          <button type="submit" class="ws-sisi__keluar"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Keluar</button>
        </form>
      </div>
    </aside>

    <main class="ws-panel__isi" id="konten">
      @if ($aktif && session('mandiri.perlu_pin') && ! request()->routeIs('web.mandiri.pengaturan'))
        <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2" role="status"><i class="bi bi-shield-exclamation" aria-hidden="true"></i> Login kini memakai PIN 6 digit angka. Ganti kata sandi lama Anda menjadi PIN. <a class="alert-link" href="{{ route('web.mandiri.pengaturan') }}">Ganti PIN sekarang</a></div>
      @endif
      @if ($siaga->isNotEmpty() && ! request()->routeIs('web.mandiri.cuaca'))
        @include('web.mandiri._peringatan-pita', ['p' => $siaga->first(), 'lainnya' => $siaga->count() - 1])
      @endif
      @yield('content')
      <footer class="ws-panel__kaki">© {{ now()->year }} Pemerintah {{ $namaDesa }}</footer>
    </main>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous" @nonce></script>
  <script src="{{ asset('assets/js/web-dropdown.js') }}?v={{ filemtime(public_path('assets/js/web-dropdown.js')) }}"></script>
  @stack('scripts')
</body>
</html>
