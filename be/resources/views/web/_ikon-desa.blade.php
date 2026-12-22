{{--
  Ikon pintasan bertema desa (SVG buatan sendiri, gaya duotone: garis + isian tipis).
  Pakai: @include('web._ikon-desa', ['nama' => 'profil-desa', 'warna' => '#e8590c'])
  Warna lewat currentColor; isian tipis = currentColor dengan fill-opacity.
--}}
@php
  $t = 'fill="currentColor" fill-opacity=".16"';
  $ikonDesa = [
    // Rumah panggung di tepi sawah
    'profil-desa' => '<path d="M8 22 24 9l16 13" '.$t.'/><rect x="13" y="21" width="22" height="12" rx="1" '.$t.'/><rect x="21" y="25" width="6" height="8"/><path d="M15 33v4M33 33v4"/><path d="M5 40c6-3 13-3 19 0s13 3 19 0"/><path d="M10 44.5c5-2 10-2 14 0s9 2 14 0"/>',
    // Gulungan naskah (lontar) riwayat desa
    'sejarah-desa' => '<rect x="12" y="10" width="24" height="28" rx="1" '.$t.'/><rect x="9" y="7" width="30" height="6" rx="3" fill="#fff"/><rect x="9" y="35" width="30" height="6" rx="3" fill="#fff"/><path d="M17 19h14M17 24h14M17 29h8"/>',
    // Bendera merah putih di puncak bukit, matahari terbit
    'visi-misi' => '<circle cx="12" cy="14" r="4" '.$t.'/><path d="M4 41 17 23l8 9 6-8 13 17Z" '.$t.'/><path d="M31 24V7"/><rect x="31" y="7" width="11" height="8" rx=".5" fill="#fff"/><path d="M31 7h11v4H31z" fill="currentColor"/>',
    // Papan pengumuman desa beratap
    'arsip-berita' => '<path d="M6 14 24 7l18 7"/><rect x="9" y="14" width="30" height="17" rx="1.5" '.$t.'/><path d="M13 31v11M35 31v11M8 42h32"/><rect x="13" y="18" width="9" height="9" rx=".5" fill="#fff"/><path d="M26 19h9M26 23h9M26 27h6"/>',
    // Kepala desa & perangkat desa
    'struktur-organisasi' => '<circle cx="24" cy="10" r="4.2" fill="currentColor"/><path d="M17 22a7 6.5 0 0 1 14 0Z" fill="currentColor"/><path d="M24 22v5M11 27h26M11 27v3M24 27v3M37 27v3"/><circle cx="11" cy="34" r="3" '.$t.'/><circle cx="24" cy="34" r="3" '.$t.'/><circle cx="37" cy="34" r="3" '.$t.'/><path d="M6 43a5 4.5 0 0 1 10 0M19 43a5 4.5 0 0 1 10 0M32 43a5 4.5 0 0 1 10 0"/>',
    // Surat desa berstempel
    'layanan' => '<path d="M12 6h17l7 7v29H12Z" '.$t.'/><path d="M29 6v7h7"/><path d="M17 18h12M17 23h12M17 28h6"/><circle cx="28" cy="33" r="6" fill="#fff"/><path d="m25.2 33 2 2 3.8-3.8"/>',
    // Foto pemandangan: gunung, matahari, sawah terasering
    'galeri' => '<rect x="5" y="9" width="38" height="30" rx="3" '.$t.'/><circle cx="34" cy="17" r="3"/><path d="m10 27 7-8 7 7"/><path d="M5 30.5c10-3.5 26-3.5 38-1"/><path d="M10 35c7-2.5 21-2.5 28 0"/>',
    // Kentongan: alat komunikasi khas desa
    'kontak' => '<path d="M12 8h24M24 8v5"/><rect x="18" y="13" width="12" height="27" rx="6" '.$t.'/><path d="M24 19.5v14" stroke-width="3.2"/><path d="m33 31 7.5-7.5"/><circle cx="41.5" cy="22.5" r="2.2" fill="currentColor"/><path d="M13 22c-2 2.4-2 5.6 0 8M8.5 19c-3.5 4.2-3.5 9.8 0 14"/>',
    // Pengeras suara
    'pengaduan' => '<path d="M8 19h9l17-9v28l-17-9H8Z" '.$t.'/><path d="M13 29l3 11h5l-3-10"/><path d="M39 19c2 3 2 7 0 10"/>',
    // Cadangan: lembar halaman
    'dokumen' => '<path d="M12 6h17l7 7v29H12Z" '.$t.'/><path d="M29 6v7h7M17 20h14M17 26h14M17 32h9"/>',
  ];
@endphp
<svg class="ws-ikon-desa" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" style="color: {{ $warna }}" aria-hidden="true" focusable="false">{!! $ikonDesa[$nama] ?? $ikonDesa['dokumen'] !!}</svg>
