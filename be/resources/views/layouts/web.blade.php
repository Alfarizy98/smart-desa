@php
  use App\Models\IdentitasDesa;
  use App\Models\PengaturanSistem;
  use App\Models\PengaturanWeb;
  use App\Models\WebMenu;

  $desa = IdentitasDesa::ambil();
  $sistem = PengaturanSistem::ambil();
  $web = PengaturanWeb::ambil();
  $menuNav = WebMenu::navbar();
  $temaWeb = \App\Support\Tema\TemaAktif::sekarang();
  $cssTema = $temaWeb->tema->berkasCss();
  $sebutan = $desa->sebutan_desa;
  $namaDesa = $desa->nama_desa ? "{$sebutan} {$desa->nama_desa}" : ($sistem->nama_aplikasi ?: 'Smart Desa');
  $logoDesa = $desa->logo_url ?? asset('assets/img/logo-icon.png');
  $wilayahDesa = collect([
      $desa->nama_kecamatan ? 'Kec. '.$desa->nama_kecamatan : null,
      $desa->nama_kabupaten ? 'Kab. '.$desa->nama_kabupaten : null,
      $desa->nama_provinsi ? 'Prov. '.$desa->nama_provinsi : null,
  ])->filter()->implode(' · ');
  $jalur = '/'.ltrim(request()->path(), '/');
  $aktifMenu = function (WebMenu $m) use ($jalur): bool {
      if ($m->tipe_tautan === WebMenu::LUAR) {
          return false;
      }
      $t = $m->target ?: '/';

      return $t === '/' ? $jalur === '/' : str_starts_with($jalur, $t);
  };
  $judulHalaman = trim($__env->yieldContent('title'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>{{ $judulHalaman !== '' ? $judulHalaman.' — '.$namaDesa : 'Website Resmi '.$namaDesa }}</title>
  <meta name="description" content="@yield('meta_description', 'Website resmi '.$namaDesa.($wilayahDesa ? ', '.$wilayahDesa : '').'. Berita, pengumuman, dan informasi layanan desa.')" />
  <meta property="og:site_name" content="{{ $namaDesa }}" />
  <meta property="og:title" content="{{ $judulHalaman !== '' ? $judulHalaman : $namaDesa }}" />
  @stack('meta')
  <link rel="icon" type="image/png" href="{{ $desa->logo_url ?? $sistem->favicon_url }}" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="{{ $temaWeb->urlFont() }}" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
  <link href="{{ asset('assets/css/web.css') }}?v={{ filemtime(public_path('assets/css/web.css')) }}" rel="stylesheet" />
  <link href="{{ asset('assets/css/konten.css') }}" rel="stylesheet" />
  {{-- Tema web (Pengaturan → Tema Web): CSS paket tema + token warna/font hasil penyesuaian --}}
  @if ($cssTema)
    <link href="{{ route('web.tema.css', $temaWeb->tema->slug) }}?v={{ $temaWeb->tema->versi }}.{{ filemtime($cssTema) }}" rel="stylesheet" />
  @endif
  <style>:root { {!! $temaWeb->variabelCss() !!} }</style>
  {{-- Pasang kelas animasi sebelum render pertama agar elemen tidak "berkedip" tampil dulu --}}
  <script>if (!matchMedia("(prefers-reduced-motion: reduce)").matches && "IntersectionObserver" in window) document.documentElement.classList.add("ws-anim");</script>
</head>
<body class="ws tema-{{ $temaWeb->tema->slug }} @yield('body_class')" @if ($web->gambar_hero_url) style="--ws-hero-gambar: url('{{ $web->gambar_hero_url }}')" @endif>
  <a class="visually-hidden-focusable ws-skip" href="#konten">Lewati ke konten</a>
  @if ($temaWeb->pratinjau)
    <div class="ws-pratinjau ws-pratinjau--tema" role="status">
      <i class="bi bi-palette"></i> <span>Pratinjau tema <strong>{{ $temaWeb->tema->nama }}</strong>@if ($temaWeb->tema->premium) <span class="ws-pratinjau__lencana">Premium</span>@endif — hanya Anda yang melihat tampilan ini.</span>
      <a href="{{ route('tema.index') }}#tema-{{ $temaWeb->tema->slug }}">Kelola Tema</a>
      <a href="{{ route('tema.pratinjau-selesai') }}">Akhiri Pratinjau</a>
    </div>
  @endif


  {{-- ===== Navbar: menu di tengah, Beranda = ikon rumah, chevron pada dropdown ===== --}}
  <header class="ws-nav" id="wsNav">
    <nav class="navbar navbar-expand-lg navbar-dark p-0" aria-label="Navigasi utama">
      <div class="container-fluid px-0">
        {{-- Identitas ringkas hanya di layar kecil (di desktop navbar murni menu) --}}
        <a class="navbar-brand ws-brand d-lg-none" href="{{ route('web.beranda') }}">
          <img src="{{ $logoDesa }}" alt="Logo {{ $namaDesa }}" width="36" height="36" />
          <span><strong>{{ $namaDesa }}</strong></span>
        </a>
        <button class="navbar-toggler me-3" type="button" data-bs-toggle="collapse" data-bs-target="#wsMenu" aria-controls="wsMenu" aria-expanded="false" aria-label="Buka menu">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-center" id="wsMenu">
          <ul class="navbar-nav ws-menu">
            @foreach ($menuNav as $m)
              @php
                $tab = $m->buka_tab_baru ? 'target=_blank rel=noopener' : '';
                $rumah = $m->isTetap();
              @endphp
              @if ($m->anak->isNotEmpty())
                @php $aktif = $aktifMenu($m) || $m->anak->contains(fn ($a) => $aktifMenu($a)); @endphp
                <li class="nav-item dropdown">
                  <a class="nav-link {{ $aktif ? 'active' : '' }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"
                     @if (! $rumah && $m->tipe_tautan !== WebMenu::TANPA) data-ke="{{ $m->href }}" @if ($m->buka_tab_baru) data-ke-tab="1" @endif @endif>{{ $m->judul }} <i class="bi bi-chevron-down ws-chev" aria-hidden="true"></i></a>
                  <ul class="dropdown-menu ws-kaca">
                    {{-- Menu induk tidak diulang di dropdown. Desktop: klik menu induk membuka halamannya (web.js).
                         HP (tanpa hover): tautan induk hanya muncul di dalam daftar agar halamannya tetap terjangkau. --}}
                    @if (! $rumah && $m->tipe_tautan !== WebMenu::TANPA)
                      <li class="d-lg-none"><a class="dropdown-item {{ $aktifMenu($m) ? 'active' : '' }}" href="{{ $m->href }}" {!! $tab !!}>{{ $m->judul }}</a></li>
                    @endif
                    @foreach ($m->anak as $a)
                      <li><a class="dropdown-item {{ $aktifMenu($a) ? 'active' : '' }}" href="{{ $a->href }}" {!! $a->buka_tab_baru ? 'target=_blank rel=noopener' : '' !!}>{{ $a->judul }}@if ($a->buka_tab_baru) <i class="bi bi-box-arrow-up-right small"></i>@endif</a></li>
                    @endforeach
                  </ul>
                </li>
              @elseif ($rumah)
                <li class="nav-item">
                  <a class="nav-link ws-menu__rumah {{ $aktifMenu($m) ? 'active' : '' }}" href="{{ $m->href }}" title="{{ $m->judul }}" @if ($aktifMenu($m)) aria-current="page" @endif>
                    <i class="bi bi-house-door-fill" aria-hidden="true"></i><span class="d-lg-none ms-2">{{ $m->judul }}</span><span class="visually-hidden">{{ $m->judul }}</span>
                  </a>
                </li>
              @else
                <li class="nav-item">
                  <a class="nav-link {{ $aktifMenu($m) ? 'active' : '' }}" href="{{ $m->href }}" {!! $tab !!} @if ($aktifMenu($m)) aria-current="page" @endif>{{ $m->judul }}</a>
                </li>
              @endif
            @endforeach
          </ul>
        </div>
      </div>
    </nav>
  </header>

  <main id="konten">
    @yield('content')
  </main>

  {{-- ===== Footer ===== --}}
  <footer class="ws-footer">
    <div class="container">
      <div class="row g-4">
        <div class="col-lg-4">
          <div class="ws-footer__brand">
            <img src="{{ $logoDesa }}" alt="" width="56" height="56" />
            <div>
              <strong>{{ $namaDesa }}</strong>
              @if ($wilayahDesa)<small>{{ $wilayahDesa }}</small>@endif
            </div>
          </div>
          <p class="ws-footer__text">{{ $web->subjudul_hero ?: 'Website resmi pemerintah desa.' }}</p>
          @if ($sosmed = $web->mediaSosial())
            <div class="ws-sosmed">
              @foreach ($sosmed as $nama => [$url, $ikon])
                <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="{{ $nama }}" title="{{ $nama }}"><i class="bi {{ $ikon }}"></i></a>
              @endforeach
            </div>
          @endif
        </div>

        <div class="col-sm-6 col-lg-4">
          <h2 class="ws-footer__title">Hubungi Kami</h2>
          <ul class="ws-footer__kontak">
            @if ($desa->alamat_kantor)
              <li><i class="bi bi-geo-alt"></i> <span>{{ $desa->alamat_kantor }}@if ($desa->kode_pos), {{ $desa->kode_pos }}@endif</span></li>
            @endif
            @if ($desa->telepon)
              <li><i class="bi bi-telephone"></i> <a href="tel:{{ preg_replace('/[^0-9+]/', '', $desa->telepon) }}">{{ $desa->telepon }}</a></li>
            @endif
            @if ($desa->email)
              <li><i class="bi bi-envelope"></i> <a href="mailto:{{ $desa->email }}">{{ $desa->email }}</a></li>
            @endif
            <li><i class="bi bi-clock"></i> <span>Senin–Jumat, 08.00–15.00</span></li>
          </ul>
        </div>

        <div class="col-sm-6 col-lg-4">
          @if ($web->tampil_peta && $desa->latitude && $desa->longitude)
            @php
              $lat = (float) $desa->latitude; $lng = (float) $desa->longitude; $d = 0.01;
              $peta = 'https://www.openstreetmap.org/export/embed.html?bbox='.($lng - $d).'%2C'.($lat - $d).'%2C'.($lng + $d).'%2C'.($lat + $d).'&layer=mapnik&marker='.$lat.'%2C'.$lng;
            @endphp
            <h2 class="ws-footer__title">Lokasi Kantor</h2>
            <div class="ws-peta">
              <iframe src="{{ $peta }}" title="Peta lokasi kantor {{ $namaDesa }}" loading="lazy" referrerpolicy="no-referrer"></iframe>
            </div>
            <a class="ws-footer__link" href="https://www.openstreetmap.org/?mlat={{ $lat }}&mlon={{ $lng }}#map=16/{{ $lat }}/{{ $lng }}" target="_blank" rel="noopener"><i class="bi bi-map"></i> Buka peta lebih besar</a>
          @else
            <h2 class="ws-footer__title">Tautan</h2>
            <ul class="ws-footer__tautan">
              @foreach ($menuNav->take(6) as $m)
                <li><a href="{{ $m->href }}">{{ $m->judul }}</a></li>
              @endforeach
            </ul>
          @endif
        </div>
      </div>
    </div>
    <div class="ws-footer__bawah">
      <div class="container d-flex flex-column flex-md-row justify-content-between gap-2">
        <span>&copy; {{ now()->year }} Pemerintah {{ $namaDesa }}. Hak cipta dilindungi.</span>
        <span>Dikelola dengan {{ $sistem->nama_aplikasi ?: 'Smart Desa' }}</span>
      </div>
    </div>
  </footer>

  <button type="button" class="ws-naik" id="wsNaik" aria-label="Kembali ke atas"><i class="bi bi-arrow-up"></i></button>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="{{ asset('assets/js/web.js') }}"></script>
  @stack('scripts')
</body>
</html>
