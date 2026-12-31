@php $sistem = \App\Models\PengaturanSistem::ambil(); @endphp
<!DOCTYPE html>
<html lang="id">
<!-- ==========================================================================
     Smart Desa — Data Penduduk (Kependudukan)
     Halaman daftar penduduk lengkap dengan filter & aksi (benchmark OpenSID)
     Bootstrap 5.3 + Bootstrap Icons · Vanilla JS · Light mode · Data dummy
     ========================================================================== -->
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="Smart Desa — Data Penduduk" />
  <title>@yield('title', $sistem->nama_aplikasi ?: 'Smart Desa')</title>
  <link rel="icon" type="image/png" sizes="64x64" href="{{ $sistem->favicon_url }}" />
  <link rel="icon" type="image/x-icon" href="{{ $sistem->favicon ? $sistem->favicon_url : asset('favicon.ico') }}" />
  <link rel="apple-touch-icon" sizes="180x180" href="{{ $sistem->favicon ? $sistem->favicon_url : asset('assets/img/apple-touch-icon.png') }}" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" integrity="sha384-XGjxtQfXaH2tnPFa9x+ruJTuLE3Aa6LhHSWRr1XeTyhezb4abCG4ccI5AkVDxqC+" crossorigin="anonymous" />
  <!-- Tempus Dominus (date picker) — samakan versi dgn FE -->
  <link href="https://cdn.jsdelivr.net/npm/@eonasdan/tempus-dominus@6.7.7/dist/css/tempus-dominus.min.css" rel="stylesheet" integrity="sha384-l66rSL7gUubrdJxFRbXUo/tO7eNPAcCiZXFs/Xl147146xNqQ1qt4oPW6jlVezsS" crossorigin="anonymous" />
  {{-- Tom Select: dropdown kustom semua <select class="form-select"> (select.js) --}}
  <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet" integrity="sha384-piG3EtH1fBnPi68q4spy+Qgpb0dHK1D1dwk0GaHwFkvmUxYi526bBlk3xJcjEBsD" crossorigin="anonymous" />
  @stack('styles')
  <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet" />
</head>

<body>
  <div class="app" id="app">

    <!-- ====================================================================
         SIDEBAR (identik lintas halaman; state aktif menyesuaikan)
         ==================================================================== -->
    <aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
      <div class="sidebar__brand">
        <div class="sidebar__logo"><img src="{{ $sistem->logo_url }}" alt="Logo {{ $sistem->nama_aplikasi }}" /></div>
        <div class="sidebar__brand-text">
          @php
            $bagianNama = explode(' ', trim($sistem->nama_aplikasi ?: 'Smart Desa'), 2);
          @endphp
          <strong>{{ $bagianNama[0] }}@if(isset($bagianNama[1])) <span>{{ $bagianNama[1] }}</span>@endif</strong>
          <small>{{ $sistem->tagline ?: 'Portal Web Desa Digital' }}</small>
        </div>
      </div>

      @php
        // Menu disembunyikan bila peran tidak punya izin 'lihat' (server tetap memeriksa lewat middleware izin).
        $saya = auth()->user();
        $bisa = fn (string $modul) => (bool) $saya?->boleh($modul, 'lihat');
      @endphp
      <nav class="sidebar__nav">
        <ul class="list-unstyled m-0">
          <li class="sidebar__section-label">Utama</li>
          <li class="sidebar__item">
            <a href="{{ route('beranda') }}" class="sidebar__link @if(($activeKey ?? '') === 'beranda') active @endif" @if(($activeKey ?? '') === 'beranda') aria-current="page" @endif>
              <i class="bi bi-grid-1x2-fill" aria-hidden="true"></i>
              <span class="sidebar__link-text">Beranda</span>
            </a>
          </li>

          <li class="sidebar__section-label">Layanan</li>
          @if($bisa('penduduk') || $bisa('kk') || $bisa('mutasi') || $bisa('peristiwa'))
          <li class="sidebar__item">
            {{-- Grup terbuka hanya saat modulnya aktif (dulu selalu terbuka → menu Info Desa tertutup kartu bantuan) --}}
            @php $pendudukAktif = in_array($activeKey ?? '', ['penduduk', 'kartu-keluarga', 'mutasi', 'kelahiran', 'kematian', 'calon-pemilih'], true) || empty($activeKey); @endphp
            <a href="#popMenu" class="sidebar__link" data-bs-toggle="collapse" role="button"
               aria-expanded="{{ $pendudukAktif ? 'true' : 'false' }}" aria-controls="popMenu">
              <i class="bi bi-people-fill" aria-hidden="true"></i>
              <span class="sidebar__link-text">Kependudukan</span>
              <i class="bi bi-chevron-down sidebar__caret" aria-hidden="true"></i>
            </a>
            <ul class="sidebar__submenu collapse @if($pendudukAktif) show @endif" id="popMenu">
              @if($bisa('penduduk'))<li class="sidebar__item"><a href="{{ route('penduduk.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'penduduk') active @endif" @if(($activeKey ?? '') === 'penduduk') aria-current="page" @endif><span class="sidebar__link-text">Data Penduduk</span></a></li>@endif
              @if($bisa('kk'))<li class="sidebar__item"><a href="{{ route('kartu-keluarga.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'kartu-keluarga') active @endif" @if(($activeKey ?? '') === 'kartu-keluarga') aria-current="page" @endif><span class="sidebar__link-text">Data Keluarga</span></a></li>@endif
              @if($bisa('mutasi'))<li class="sidebar__item"><a href="{{ route('mutasi.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'mutasi') active @endif" @if(($activeKey ?? '') === 'mutasi') aria-current="page" @endif><span class="sidebar__link-text">Mutasi Penduduk</span></a></li>@endif
              @if($bisa('peristiwa'))<li class="sidebar__item"><a href="{{ route('kelahiran.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'kelahiran') active @endif" @if(($activeKey ?? '') === 'kelahiran') aria-current="page" @endif><span class="sidebar__link-text">Kelahiran</span></a></li>@endif
              @if($bisa('peristiwa'))<li class="sidebar__item"><a href="{{ route('kematian.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'kematian') active @endif" @if(($activeKey ?? '') === 'kematian') aria-current="page" @endif><span class="sidebar__link-text">Kematian</span></a></li>@endif
              @if($bisa('penduduk'))<li class="sidebar__item"><a href="{{ route('calon-pemilih.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'calon-pemilih') active @endif" @if(($activeKey ?? '') === 'calon-pemilih') aria-current="page" @endif><span class="sidebar__link-text">Calon Pemilih</span></a></li>@endif
            </ul>
          </li>
          @endif

          <!-- Grup LAYANAN SURAT (pola OpenSID) — menu lain menyusul tiap langkah modul Surat -->
          @php
            $suratAktif = in_array($activeKey ?? '', ['jenis-surat', 'cetak-surat', 'surat', 'permohonan-surat', 'persyaratan-surat'], true);
            $menuSurat = [
                ['jenis-surat', 'jenis-surat.index', 'Pengaturan Surat', 'surat_pengaturan'],
                ['cetak-surat', 'cetak-surat.index', 'Cetak Surat', 'surat_cetak'],
                ['permohonan-surat', 'permohonan-surat.index', 'Permohonan Surat', 'surat_permohonan'],
                ['surat', 'surat.index', 'Arsip Layanan', 'surat_arsip'],
                ['persyaratan-surat', 'persyaratan-surat.index', 'Daftar Persyaratan', 'surat_arsip'],
            ];
            $menuSurat = array_values(array_filter($menuSurat, fn ($m) => $bisa($m[3])));
          @endphp
          @if($menuSurat)
          <li class="sidebar__item">
            <a href="#suratMenu" class="sidebar__link" data-bs-toggle="collapse" role="button"
               aria-expanded="{{ $suratAktif ? 'true' : 'false' }}" aria-controls="suratMenu">
              <i class="bi bi-envelope-paper-fill" aria-hidden="true"></i>
              <span class="sidebar__link-text">Layanan Surat</span>
              <i class="bi bi-chevron-down sidebar__caret" aria-hidden="true"></i>
            </a>
            <ul class="sidebar__submenu collapse @if($suratAktif) show @endif" id="suratMenu">
              @foreach ($menuSurat as [$key, $rute, $label])
                <li class="sidebar__item"><a href="{{ $rute ? route($rute) : '#' }}" class="sidebar__link @if($key && ($activeKey ?? '') === $key) active @endif" @if($key && ($activeKey ?? '') === $key) aria-current="page" @endif><span class="sidebar__link-text">{{ $label }}</span></a></li>
              @endforeach
            </ul>
          </li>
          @endif

          @if($bisa('wilayah') || $bisa('pemdes') || $bisa('lembaga'))
          <li class="sidebar__item">
            @php $infoAktif = in_array($activeKey ?? '', ['identitas-desa', 'wilayah', 'pemerintah-desa', 'jabatan', 'sotk', 'lembaga'], true); @endphp
            <a href="#infoMenu" class="sidebar__link" data-bs-toggle="collapse" role="button" aria-expanded="{{ $infoAktif ? 'true' : 'false' }}" aria-controls="infoMenu">
              <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
              <span class="sidebar__link-text">Info Desa</span>
              <i class="bi bi-chevron-down sidebar__caret" aria-hidden="true"></i>
            </a>
            <ul class="sidebar__submenu collapse @if($infoAktif) show @endif" id="infoMenu">
              @if($bisa('wilayah'))<li class="sidebar__item"><a href="{{ route('identitas-desa.edit') }}" class="sidebar__link @if(($activeKey ?? '') === 'identitas-desa') active @endif" @if(($activeKey ?? '') === 'identitas-desa') aria-current="page" @endif><span class="sidebar__link-text">Identitas Desa</span></a></li>@endif
              @if($bisa('wilayah'))<li class="sidebar__item"><a href="{{ route('wilayah.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'wilayah') active @endif" @if(($activeKey ?? '') === 'wilayah') aria-current="page" @endif><span class="sidebar__link-text">Wilayah Administratif</span></a></li>@endif
              @if($bisa('pemdes'))<li class="sidebar__item"><a href="{{ route('pemerintah-desa.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'pemerintah-desa') active @endif" @if(($activeKey ?? '') === 'pemerintah-desa') aria-current="page" @endif><span class="sidebar__link-text">Pemerintah Desa</span></a></li>@endif
              @if($bisa('pemdes'))<li class="sidebar__item"><a href="{{ route('jabatan.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'jabatan') active @endif" @if(($activeKey ?? '') === 'jabatan') aria-current="page" @endif><span class="sidebar__link-text">Jabatan</span></a></li>@endif
              @if($bisa('pemdes'))<li class="sidebar__item"><a href="{{ route('sotk.edit') }}" class="sidebar__link @if(($activeKey ?? '') === 'sotk') active @endif" @if(($activeKey ?? '') === 'sotk') aria-current="page" @endif><span class="sidebar__link-text">SOTK</span></a></li>@endif
              @if($bisa('lembaga'))<li class="sidebar__item"><a href="{{ route('lembaga.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'lembaga') active @endif" @if(($activeKey ?? '') === 'lembaga') aria-current="page" @endif><span class="sidebar__link-text">Lembaga</span></a></li>@endif
            </ul>
          </li>
          @endif
          <!-- Grup APLIKASI WEB (pengaturan web publik) -->
          @if($bisa('artikel') || $bisa('web_menu'))
          <li class="sidebar__item">
            @php
              $webAktif = in_array($activeKey ?? '', ['artikel', 'kategori-artikel', 'halaman-statis', 'menu-web', 'pengaturan-web', 'section-beranda'], true);
              $webItem = fn (string $key, string $rute, string $label) => '<li class="sidebar__item"><a href="'.e(route($rute)).'" class="sidebar__link'.(($activeKey ?? '') === $key ? ' active" aria-current="page' : '').'"><span class="sidebar__link-text">'.e($label).'</span></a></li>';
            @endphp
            <a href="#webMenu" class="sidebar__link" data-bs-toggle="collapse" role="button" aria-expanded="{{ $webAktif ? 'true' : 'false' }}" aria-controls="webMenu">
              <i class="bi bi-globe2" aria-hidden="true"></i>
              <span class="sidebar__link-text">Aplikasi Web</span>
              <i class="bi bi-chevron-down sidebar__caret" aria-hidden="true"></i>
            </a>
            <ul class="sidebar__submenu collapse @if($webAktif) show @endif" id="webMenu">
              @if($bisa('artikel')){!! $webItem('artikel', 'artikel.index', 'Artikel') !!}{!! $webItem('kategori-artikel', 'kategori-artikel.index', 'Kategori Artikel') !!}@endif
              @if($bisa('web_menu')){!! $webItem('halaman-statis', 'halaman-statis.index', 'Halaman Statis') !!}{!! $webItem('menu-web', 'menu-web.index', 'Menu Navbar') !!}{!! $webItem('section-beranda', 'section-beranda.index', 'Section Beranda') !!}{!! $webItem('pengaturan-web', 'pengaturan-web.edit', 'Pengaturan Web') !!}@endif
              <li class="sidebar__item"><a href="{{ route('web.beranda') }}" class="sidebar__link" target="_blank" rel="noopener"><span class="sidebar__link-text">Lihat Situs Publik <i class="bi bi-box-arrow-up-right small"></i></span></a></li>
            </ul>
          </li>
          @endif

          @if($bisa('artikel'))
          <li class="sidebar__item">
            <a href="{{ route('media.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'media') active @endif" @if(($activeKey ?? '') === 'media') aria-current="page" @endif>
              <i class="bi bi-collection-fill" aria-hidden="true"></i>
              <span class="sidebar__link-text">Media &amp; Library</span>
            </a>
          </li>
          @endif

          @if($bisa('pengaduan'))
          <li class="sidebar__item">
            <a href="{{ route('pengaduan.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'pengaduan') active @endif" @if(($activeKey ?? '') === 'pengaduan') aria-current="page" @endif>
              <i class="bi bi-megaphone-fill" aria-hidden="true"></i>
              <span class="sidebar__link-text">Pengaduan</span>
            </a>
          </li>
          @endif
          @if($bisa('warga_akun'))
          <li class="sidebar__item">
            <a href="{{ route('warga-akun.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'warga-akun') active @endif" @if(($activeKey ?? '') === 'warga-akun') aria-current="page" @endif>
              <i class="bi bi-person-badge-fill" aria-hidden="true"></i>
              <span class="sidebar__link-text">Akun Warga</span>
            </a>
          </li>
          @endif
          @if($bisa('pesan_warga'))
          <li class="sidebar__item">
            <a href="{{ route('pesan-warga.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'pesan-warga') active @endif" @if(($activeKey ?? '') === 'pesan-warga') aria-current="page" @endif>
              <i class="bi bi-chat-dots-fill" aria-hidden="true"></i>
              <span class="sidebar__link-text">Pesan Warga</span>
            </a>
          </li>
          @endif
          @if($bisa('bmkg'))
          <li class="sidebar__item">
            <a href="{{ route('bmkg.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'bmkg') active @endif" @if(($activeKey ?? '') === 'bmkg') aria-current="page" @endif>
              <i class="bi bi-cloud-lightning-rain-fill" aria-hidden="true"></i>
              <span class="sidebar__link-text">Cuaca & Peringatan</span>
            </a>
          </li>
          @endif
          @if($bisa('perpustakaan'))
          <li class="sidebar__item">
            <a href="{{ route('perpustakaan.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'perpustakaan') active @endif" @if(($activeKey ?? '') === 'perpustakaan') aria-current="page" @endif>
              <i class="bi bi-book-half" aria-hidden="true"></i>
              <span class="sidebar__link-text">Perpustakaan</span>
            </a>
          </li>
          @endif
          @if($bisa('jdih'))
          <li class="sidebar__item">
            <a href="{{ route('jdih.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'jdih') active @endif" @if(($activeKey ?? '') === 'jdih') aria-current="page" @endif>
              <i class="bi bi-bank2" aria-hidden="true"></i>
              <span class="sidebar__link-text">JDIH</span>
            </a>
          </li>
          @endif
          @if($bisa('pembangunan'))
          <li class="sidebar__item">
            <a href="{{ route('pembangunan.index') }}" class="sidebar__link @if(in_array($activeKey ?? '', ['pembangunan'], true)) active @endif" @if(in_array($activeKey ?? '', ['pembangunan'], true)) aria-current="page" @endif>
              <i class="bi bi-cone-striped" aria-hidden="true"></i>
              <span class="sidebar__link-text">Pembangunan</span>
            </a>
          </li>
          @endif
          @if($bisa('peta'))
          <li class="sidebar__item">
            <a href="{{ route('peta.index') }}" class="sidebar__link @if(in_array($activeKey ?? '', ['peta', 'peta-kategori'], true)) active @endif" @if(in_array($activeKey ?? '', ['peta', 'peta-kategori'], true)) aria-current="page" @endif>
              <i class="bi bi-map-fill" aria-hidden="true"></i>
              <span class="sidebar__link-text">Peta Desa</span>
            </a>
          </li>
          @endif
          @if($bisa('buku_administrasi'))
          <li class="sidebar__item">
            <a href="{{ route('inventaris.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'inventaris') active @endif" @if(($activeKey ?? '') === 'inventaris') aria-current="page" @endif>
              <i class="bi bi-journals" aria-hidden="true"></i>
              <span class="sidebar__link-text">Buku Inventaris Desa</span>
            </a>
          </li>
          @endif
          @if($bisa('kesehatan'))
          <li class="sidebar__item">
            @php $sehatAktif = in_array($activeKey ?? '', ['kesehatan', 'kesehatan-balita', 'kesehatan-hamil'], true); @endphp
            <a href="#kesehatanMenu" class="sidebar__link" data-bs-toggle="collapse" role="button" aria-expanded="{{ $sehatAktif ? 'true' : 'false' }}" aria-controls="kesehatanMenu">
              <i class="bi bi-heart-pulse-fill" aria-hidden="true"></i>
              <span class="sidebar__link-text">Kesehatan</span>
              <i class="bi bi-chevron-down sidebar__caret" aria-hidden="true"></i>
            </a>
            <ul class="sidebar__submenu collapse @if($sehatAktif) show @endif" id="kesehatanMenu">
              <li class="sidebar__item"><a href="{{ route('kesehatan.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'kesehatan') active @endif" @if(($activeKey ?? '') === 'kesehatan') aria-current="page" @endif><span class="sidebar__link-text">Dasbor Kesehatan</span></a></li>
              <li class="sidebar__item"><a href="{{ route('kesehatan.balita.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'kesehatan-balita') active @endif" @if(($activeKey ?? '') === 'kesehatan-balita') aria-current="page" @endif><span class="sidebar__link-text">Pemantauan Balita</span></a></li>
              <li class="sidebar__item"><a href="{{ route('kesehatan.ibu-hamil.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'kesehatan-hamil') active @endif" @if(($activeKey ?? '') === 'kesehatan-hamil') aria-current="page" @endif><span class="sidebar__link-text">Ibu Hamil</span></a></li>
            </ul>
          </li>
          @endif
          @if($bisa('keuangan'))
          <li class="sidebar__item">
            <a href="{{ route('keuangan.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'keuangan') active @endif" @if(($activeKey ?? '') === 'keuangan') aria-current="page" @endif>
              <i class="bi bi-cash-coin" aria-hidden="true"></i>
              <span class="sidebar__link-text">Keuangan Desa</span>
            </a>
          </li>
          @endif
          @if($bisa('bantuan'))
          <li class="sidebar__item">
            <a href="{{ route('bantuan.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'bantuan-sosial') active @endif" @if(($activeKey ?? '') === 'bantuan-sosial') aria-current="page" @endif>
              <i class="bi bi-box2-heart-fill" aria-hidden="true"></i>
              <span class="sidebar__link-text">Bantuan Sosial</span>
            </a>
          </li>
          @endif
          @if($bisa('laporan'))
          <li class="sidebar__item">
            <a href="{{ route('laporan.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'laporan') active @endif" @if(($activeKey ?? '') === 'laporan') aria-current="page" @endif>
              <i class="bi bi-bar-chart-fill" aria-hidden="true"></i>
              <span class="sidebar__link-text">Laporan</span>
            </a>
          </li>
          @endif
          @if($bisa('statistik'))
          <li class="sidebar__item">
            <a href="{{ route('statistik.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'statistik') active @endif" @if(($activeKey ?? '') === 'statistik') aria-current="page" @endif>
              <i class="bi bi-pie-chart-fill" aria-hidden="true"></i>
              <span class="sidebar__link-text">Statistik</span>
            </a>
          </li>
          @endif

          <li class="sidebar__section-label">Sistem</li>
          @if($bisa('pengaturan'))
          <li class="sidebar__item">
            @php $aturAktif = in_array($activeKey ?? '', ['pengaturan', 'tema'], true); @endphp
            <a href="#pengaturanMenu" class="sidebar__link" data-bs-toggle="collapse" role="button"
               aria-expanded="{{ $aturAktif ? 'true' : 'false' }}" aria-controls="pengaturanMenu">
              <i class="bi bi-gear-fill" aria-hidden="true"></i>
              <span class="sidebar__link-text">Pengaturan</span>
              <i class="bi bi-chevron-down sidebar__caret" aria-hidden="true"></i>
            </a>
            <ul class="sidebar__submenu collapse @if($aturAktif) show @endif" id="pengaturanMenu">
              <li class="sidebar__item"><a href="{{ route('pengaturan.edit') }}" class="sidebar__link @if(($activeKey ?? '') === 'pengaturan') active @endif" @if(($activeKey ?? '') === 'pengaturan') aria-current="page" @endif><span class="sidebar__link-text">Pengaturan Umum</span></a></li>
              <li class="sidebar__item"><a href="{{ route('tema.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'tema') active @endif" @if(($activeKey ?? '') === 'tema') aria-current="page" @endif><span class="sidebar__link-text">Tema Web</span></a></li>
            </ul>
          </li>
          @endif
          @if($bisa('pengguna'))
          <li class="sidebar__item">
            @php $penggunaAktif = in_array($activeKey ?? '', ['pengguna', 'hak-akses'], true); @endphp
            <a href="#penggunaMenu" class="sidebar__link" data-bs-toggle="collapse" role="button"
               aria-expanded="{{ $penggunaAktif ? 'true' : 'false' }}" aria-controls="penggunaMenu">
              <i class="bi bi-person-badge-fill" aria-hidden="true"></i>
              <span class="sidebar__link-text">Pengguna</span>
              <i class="bi bi-chevron-down sidebar__caret" aria-hidden="true"></i>
            </a>
            <ul class="sidebar__submenu collapse @if($penggunaAktif) show @endif" id="penggunaMenu">
              <li class="sidebar__item"><a href="{{ route('pengguna.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'pengguna') active @endif" @if(($activeKey ?? '') === 'pengguna') aria-current="page" @endif><span class="sidebar__link-text">Daftar Pengguna</span></a></li>
              <li class="sidebar__item"><a href="{{ route('hak-akses.index') }}" class="sidebar__link @if(($activeKey ?? '') === 'hak-akses') active @endif" @if(($activeKey ?? '') === 'hak-akses') aria-current="page" @endif><span class="sidebar__link-text">Hak Akses</span></a></li>
            </ul>
          </li>
          @endif
          <li class="sidebar__item">
            <a href="{{ route('akun.edit') }}" class="sidebar__link @if(($activeKey ?? '') === 'akun') active @endif" @if(($activeKey ?? '') === 'akun') aria-current="page" @endif>
              <i class="bi bi-person-circle" aria-hidden="true"></i>
              <span class="sidebar__link-text">Profil</span>
            </a>
          </li>
        </ul>
      </nav>

      <div class="sidebar__foot">
        <div class="sidebar__promo">
          <i class="bi bi-life-preserver" aria-hidden="true"></i>
          <p>{{ $sistem->kontak_bantuan ?: 'Butuh bantuan mengelola data desa Anda?' }}</p>
          @if ($sistem->tautan_bantuan)
            <a href="{{ $sistem->tautan_bantuan }}" target="_blank" rel="noopener" class="btn btn-light btn-sm w-100 fw-semibold">Pusat Bantuan</a>
          @else
            <a href="{{ route('info.bantuan') }}" class="btn btn-light btn-sm w-100 fw-semibold">Pusat Bantuan</a>
          @endif
        </div>
      </div>
    </aside>

    <div class="sidebar-backdrop" id="sidebarBackdrop" tabindex="-1" aria-hidden="true"></div>

    <!-- ====================================================================
         MAIN
         ==================================================================== -->
    <div class="app__main">

      <!-- ================= TOP NAVBAR ================= -->
      <header class="topbar">
        <button class="topbar__toggle" id="sidebarToggle" type="button"
                aria-label="Alihkan sidebar" aria-controls="sidebar">
          <i class="bi bi-list" aria-hidden="true"></i>
        </button>

        <div class="topbar__breadcrumb d-none d-md-block">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="{{ route('beranda') }}" class="text-decoration-none text-muted-2">Beranda</a></li>
              @php
                // Breadcrumb dari menu aktif: activeKey → [grup, halaman]. Tambah entri tiap modul baru.
                $crumbs = [
                    'penduduk' => ['Kependudukan', 'Data Penduduk'],
                    'kartu-keluarga' => ['Kependudukan', 'Kartu Keluarga'],
                    'mutasi' => ['Kependudukan', 'Mutasi Penduduk'],
                    'kelahiran' => ['Kependudukan', 'Kelahiran'],
                    'kematian' => ['Kependudukan', 'Kematian'],
                    'calon-pemilih' => ['Kependudukan', 'Calon Pemilih'],
                    'identitas-desa' => ['Info Desa', 'Identitas Desa'],
                    'wilayah' => ['Info Desa', 'Wilayah Administratif'],
                    'pemerintah-desa' => ['Info Desa', 'Pemerintah Desa'],
                    'jabatan' => ['Info Desa', 'Jabatan'],
                    'sotk' => ['Info Desa', 'SOTK'],
                    'lembaga' => ['Info Desa', 'Lembaga'],
                    'pembangunan' => ['Pembangunan', 'Kegiatan'],
                    'peta' => ['Peta Desa', 'Objek Peta'],
                    'peta-kategori' => ['Peta Desa', 'Kategori Peta'],
                    'jdih' => ['JDIH', 'Produk Hukum'],
                    'perpustakaan' => ['Perpustakaan', 'Koleksi Buku'],
                    'laporan' => ['Laporan', 'Laporan & Rekap'],
                    'inventaris' => ['Buku Inventaris', 'Aset Desa'],
                    'kesehatan' => ['Kesehatan', 'Dasbor'],
                    'kesehatan-balita' => ['Kesehatan', 'Balita'],
                    'kesehatan-hamil' => ['Kesehatan', 'Ibu Hamil'],
                    'keuangan' => ['Keuangan', 'APBDes'],
                    'bantuan-sosial' => ['Bansos', 'Program Bantuan'],
                    'jenis-surat' => ['Layanan Surat', 'Pengaturan Surat'],
                    'cetak-surat' => ['Layanan Surat', 'Cetak Surat'],
                    'surat' => ['Layanan Surat', 'Arsip Layanan'],
                    'permohonan-surat' => ['Layanan Surat', 'Permohonan Surat'],
                    'persyaratan-surat' => ['Layanan Surat', 'Daftar Persyaratan'],
                    'statistik' => ['Statistik', 'Indeks Desa'],
                    'pengaduan' => ['Layanan Mandiri', 'Pengaduan Warga'],
                    'warga-akun' => ['Layanan Mandiri', 'Akun Warga'],
                    'pesan-warga' => ['Layanan Mandiri', 'Pesan Warga'],
                    'bmkg' => ['Layanan Mandiri', 'Cuaca & Peringatan Dini'],
                    'pengguna' => ['Sistem', 'Pengguna'],
                    'tema' => ['Pengaturan', 'Tema Web'],
                    'pengaturan' => ['Pengaturan', 'Pengaturan Umum'],
                    'akun' => ['Sistem', 'Profil Saya'],
                    'notifikasi' => ['Sistem', 'Notifikasi'],
                    'artikel' => ['Aplikasi Web', 'Artikel'],
                    'kategori-artikel' => ['Aplikasi Web', 'Kategori Artikel'],
                    'media' => ['Media', 'Media Library'],
                    'halaman-statis' => ['Aplikasi Web', 'Halaman Statis'],
                    'menu-web' => ['Aplikasi Web', 'Menu Navbar'],
                    'pengaturan-web' => ['Aplikasi Web', 'Pengaturan Web'],
                    'section-beranda' => ['Aplikasi Web', 'Section Beranda'],
                    'privasi' => ['Informasi', 'Kebijakan Privasi'],
                    'ketentuan' => ['Informasi', 'Ketentuan Penggunaan'],
                    'bantuan' => ['Informasi', 'Bantuan'],
                ];
                [$crumbGrup, $crumbHalaman] = $crumbs[$activeKey ?? ''] ?? [null, null];
              @endphp
              @if (($activeKey ?? '') === 'beranda')
                <li class="breadcrumb-item active" aria-current="page">Dasbor</li>
              @elseif ($crumbGrup)
                <li class="breadcrumb-item"><span class="text-muted-2">{{ $crumbGrup }}</span></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $crumbHalaman }}</li>
              @endif
            </ol>
          </nav>
        </div>

        <div class="topbar__search d-none d-sm-block ms-auto">
          <i class="bi bi-search" aria-hidden="true"></i>
          <input type="search" class="form-control" placeholder="Cari penduduk, surat, NIK…" aria-label="Pencarian" />
        </div>

        <div class="d-flex align-items-center gap-2 ms-auto ms-sm-0">
          <div class="topbar__date">
            <i class="bi bi-calendar3" aria-hidden="true"></i>
            <span id="currentDate">Memuat…</span>
          </div>

          @php
            // Notifikasi = pekerjaan tertunda dari data (App\Support\Notifikasi), bukan dummy layout.js.
            $notifSemua = $saya ? \App\Support\Notifikasi::untuk($saya) : collect();
            $notifBaru = $notifSemua->where('baru', true)->count();
          @endphp
          <div class="dropdown">
            <button class="topbar__icon-btn" type="button" id="notifBtn"
                    data-bs-toggle="dropdown" data-bs-auto-close="outside"
                    aria-expanded="false" aria-label="Notifikasi{{ $notifBaru ? " ($notifBaru belum dibaca)" : '' }}">
              <i class="bi bi-bell" aria-hidden="true"></i>
              @if ($notifBaru)
                <span class="topbar__badge" aria-hidden="true">{{ $notifBaru > 99 ? '99+' : $notifBaru }}</span>
              @endif
            </button>
            <div class="dropdown-menu dropdown-menu-end" style="width: 340px;" aria-labelledby="notifBtn">
              <div class="d-flex align-items-center justify-content-between px-2 py-1">
                <strong class="small">Notifikasi</strong>
                @if ($notifBaru)
                  <form method="post" action="{{ route('notifikasi.dibaca') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-link p-0 small text-decoration-none" style="font-size:.8rem">Tandai dibaca</button>
                  </form>
                @endif
              </div>
              <div class="dropdown-divider"></div>
              <div id="notifServer">
                @forelse ($notifSemua->take(5) as $n)
                  <a href="{{ $n['url'] }}" class="notif text-decoration-none">
                    <span class="notif__icon {{ $n['tint'] }}"><i class="bi {{ $n['ikon'] }}"></i></span>
                    <div class="notif__body">
                      <p>{{ $n['teks'] }}</p>
                      <small>{{ \App\Support\Notifikasi::relatif($n['waktu']) }}@if ($n['baru']) · <span class="text-primary fw-semibold">Baru</span>@endif</small>
                    </div>
                  </a>
                @empty
                  <div class="text-center text-muted-2 small py-3">
                    <i class="bi bi-check2-circle d-block fs-4 mb-1"></i>
                    Tidak ada pekerjaan tertunda.
                  </div>
                @endforelse
              </div>
              <div class="dropdown-divider"></div>
              <a href="{{ route('notifikasi.index') }}" class="dropdown-item text-center small text-primary fw-semibold">
                Lihat semua notifikasi @if ($notifSemua->count() > 5)({{ $notifSemua->count() }})@endif
              </a>
            </div>
          </div>

          <div class="dropdown">
            <button class="topbar__user" type="button" id="userBtn"
                    data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu pengguna">
              @php
                $inisialSaya = $saya?->inisial ?? '?';
                $peranSaya = $saya?->hakAkses?->nama ?? 'Pengguna';
              @endphp
              <img class="topbar__avatar"
                   src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='80' height='80'><defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='%23198754'/><stop offset='1' stop-color='%2334b877'/></linearGradient></defs><rect width='80' height='80' rx='40' fill='url(%23g)'/><text x='50%' y='54%' font-family='Arial' font-size='30' fill='white' text-anchor='middle' dominant-baseline='middle'>{{ $inisialSaya }}</text></svg>"
                   alt="Foto {{ $saya?->name }}" />
              <div class="topbar__user-meta d-none d-lg-block">
                <strong>{{ $saya?->name }}</strong>
                <small>{{ $peranSaya }}</small>
              </div>
              <i class="bi bi-chevron-down d-none d-lg-block text-soft small" aria-hidden="true"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end" style="width: 240px;" aria-labelledby="userBtn">
              <div class="px-2 py-2">
                <strong class="d-block small">{{ $saya?->name }}</strong>
                <small class="text-muted-2">{{ $saya?->email }}</small>
              </div>
              <div class="dropdown-divider"></div>
              <a class="dropdown-item" href="{{ route('akun.edit') }}"><i class="bi bi-person"></i> Profil Saya</a>
              <a class="dropdown-item" href="{{ route('akun.edit') }}#sandiForm"><i class="bi bi-key"></i> Ganti Kata Sandi</a>
              @if ($bisa('pengguna'))
                <a class="dropdown-item" href="{{ route('hak-akses.index') }}"><i class="bi bi-shield-check"></i> Hak Akses</a>
              @endif
              <div class="dropdown-divider"></div>
              <form method="post" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right"></i> Keluar</button>
              </form>
            </div>
          </div>
        </div>
      </header>

      <!-- ================= CONTENT ================= -->
      <main class="app__content animate-in">
        @if ($sistem->mode_pemeliharaan)
          <div class="alert alert-warning d-flex align-items-center gap-2 mb-3" role="status">
            <i class="bi bi-tools"></i>
            <span>{{ $sistem->pesan_pemeliharaan ?: 'Sistem sedang dalam pemberitahuan pemeliharaan rutin.' }}</span>
          </div>
        @endif
@yield('content')
      </main>

      <!-- ================= FOOTER ================= -->
      <footer class="app-footer">
        <span>© {{ date('Y') }} <strong class="text-dark">{{ $sistem->teks_footer ?: $sistem->nama_aplikasi }}</strong>. Hak cipta dilindungi.</span>
        <span class="d-none d-md-inline">
          <a href="{{ route('info.privasi') }}">Privasi</a> <span class="dot-sep"></span>
          <a href="{{ route('info.ketentuan') }}">Ketentuan</a> <span class="dot-sep"></span>
          <a href="{{ route('info.bantuan') }}">Bantuan</a>
        </span>
        <span>Versi 1.0.0</span>
      </footer>
    </div>
  </div>

  {{-- Modal WAJIB di level body (di luar .app) — ancestor ber-transform/animasi
       membuat stacking context yang menjebak modal di bawah backdrop --}}
  @stack('modals')

  {{-- Error server → popup otomatis (SD.alert di layout.js). Berlaku semua modul:
       validasi FormRequest ($errors) & flash 'gagal' dari controller. --}}
  @php
    $sdServerError = null;
    if ($errors->any()) {
        $sdServerError = [
            'title' => 'Data gagal disimpan',
            'message' => 'Periksa kembali isian berikut:',
            'items' => $errors->all(),
            'confirmText' => 'Periksa isian',
        ];
    } elseif (session('gagal')) {
        $sdServerError = ['title' => 'Terjadi kesalahan', 'message' => session('gagal')];
    }
  @endphp
  @if ($sdServerError)
    <script type="application/json" id="sdServerErrors">@json($sdServerError)</script>
  @endif

  <!-- Bootstrap + shared layout + UX kecil (pemilihan baris / bulk bar) -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous" @nonce></script>
  <!-- Popper + Tempus Dominus + init date picker (urutan wajib; sebelum script form) -->
  <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" integrity="sha384-I7E8VVD/ismYTF4hNIPjVp/Zjvgyol6VFvRkX/vR+Vc4jQkC+hVqc2pM8ODewa9r" crossorigin="anonymous" @nonce></script>
  <script src="https://cdn.jsdelivr.net/npm/@eonasdan/tempus-dominus@6.7.7/dist/js/tempus-dominus.min.js" integrity="sha384-MxHp+/TqTjbku1jSTIe1e/4l6CZTLhACLDbWyxYaFRgD3AM4oh99AY8bxsGhIoRc" crossorigin="anonymous" @nonce></script>
  <script src="{{ asset('assets/js/datepicker.js') }}"></script>
  <script src="{{ asset('assets/js/layout.js') }}?v={{ filemtime(public_path('assets/js/layout.js')) }}"></script>
  <style>.app.is-collapsed .sidebar__segera { display: none; }</style>
  <script @nonce>
    /* Menu sidebar yang halamannya BELUM dibangun di Laravel (href="#") → tanda "Segera"
       + popup saat diklik, supaya tidak terkesan rusak. Hilang sendiri begitu href diisi route. */
    document.querySelectorAll('.sidebar a.sidebar__link[href="#"]:not([data-bs-toggle])').forEach((a) => {
      const teks = a.querySelector('.sidebar__link-text');
      if (teks) teks.insertAdjacentHTML('afterend', '<span class="badge-soft is-inactive ms-auto sidebar__segera" style="font-size:.65rem">Segera</span>');
      a.setAttribute('aria-disabled', 'true');
      a.addEventListener('click', (e) => {
        e.preventDefault();
        window.SD.alert({
          title: 'Belum tersedia',
          message: 'Halaman ini sedang dibangun dan akan segera hadir.',
          detail: (teks || a).textContent.trim(),
          icon: 'bi-hourglass-split', tint: 'tint-amber', confirmText: 'Mengerti', confirmClass: 'btn-primary',
        });
      });
    });
  </script>
  <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js" integrity="sha384-cnROoUgVILyibe3J0zhzWoJ9p2WmdnK7j/BOTSWqVDbC1pVw2d+i6Q/1ESKJKCYf" crossorigin="anonymous" @nonce></script>
  @stack('scripts')
  {{-- Paling akhir: setelah skrip halaman (opsi/nilai sudah final) --}}
  <script src="{{ asset('assets/js/select.js') }}"></script>
</body>
</html>
