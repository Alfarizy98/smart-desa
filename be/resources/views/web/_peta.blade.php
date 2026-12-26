{{-- Peta interaktif (MapLibre, assets/js/peta.js). $lat, $lng, $d = jarak pandang (derajat), $judul, $alamat, $penuh = tombol layar penuh + popup penanda.
     Tanpa JavaScript/WebGL atau peta gagal dimuat → iframe OpenStreetMap. --}}
@php
  $cadangan = 'https://www.openstreetmap.org/export/embed.html?bbox='.($lng - $d * 1.6).'%2C'.($lat - $d).'%2C'.($lng + $d * 1.6).'%2C'.($lat + $d).'&layer=mapnik&marker='.$lat.'%2C'.$lng;
@endphp
<div class="ws-maplibre" data-peta data-lat="{{ $lat }}" data-lng="{{ $lng }}" data-jarak="{{ $d }}" data-judul="{{ $judul }}" data-alamat="{{ $alamat ?? '' }}" data-cadangan="{{ $cadangan }}" @if ($penuh ?? false) data-penuh @endif></div>
<noscript><iframe src="{{ $cadangan }}" title="Peta {{ $judul }}" loading="lazy" referrerpolicy="no-referrer"></iframe></noscript>
@pushOnce('scripts')
  <script type="module" src="{{ asset('assets/js/peta.js') }}?v={{ filemtime(public_path('assets/js/peta.js')) }}"></script>
@endPushOnce
