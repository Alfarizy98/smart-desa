{{-- Editor lokasi (assets/js/peta-editor.js). Parameter:
     $mode titik|area|garis · $warna · $tengah ['lat','lng','ada'] · $inLat/$inLng = selector isian koordinat
     · $inGeo = selector input GeoJSON (area/garis) · $acuan = selector <script> JSON fitur acuan · $kecuali = id objek. --}}
<div class="pe" data-peta-editor data-mode="{{ $mode }}" data-warna="{{ $warna ?? '#198754' }}"
     data-lat="{{ $tengah['lat'] }}" data-lng="{{ $tengah['lng'] }}" data-ada-tengah="{{ $tengah['ada'] ? 1 : 0 }}"
     data-in-lat="{{ $inLat ?? '' }}" data-in-lng="{{ $inLng ?? '' }}" data-geo="{{ $inGeo ?? '' }}"
     @isset($acuan) data-acuan="{{ $acuan }}" @endisset @isset($kecuali) data-kecuali="{{ $kecuali }}" @endisset>
  <div class="pe__peta" role="application" aria-label="Peta penentu lokasi: klik untuk menaruh titik"></div>
  <div class="pe__alat">
    <span class="pe__info" data-pe-info aria-live="polite">Memuat peta…</span>
    <button type="button" class="btn btn-ghost btn-sm" data-pe-urung hidden><i class="bi bi-arrow-counterclockwise"></i> Urungkan titik</button>
    <button type="button" class="btn btn-ghost btn-sm" data-pe-hapus disabled><i class="bi bi-eraser"></i> Hapus</button>
    <button type="button" class="btn btn-soft btn-sm" data-pe-satelit aria-pressed="false"><i class="bi bi-globe-asia-australia"></i> Citra satelit</button>
  </div>
</div>
@unless ($tengah['ada'])
  <div class="form-hint mt-1"><i class="bi bi-info-circle"></i> Koordinat kantor desa belum diisi di <strong>Identitas Desa</strong>, jadi peta dimulai dari titik bawaan. Geser/perbesar peta ke wilayah desa.</div>
@endunless
@pushOnce('styles')
  <link href="{{ asset('assets/css/peta.css') }}?v={{ filemtime(public_path('assets/css/peta.css')) }}" rel="stylesheet" />
@endPushOnce
@pushOnce('scripts')
  <script type="module" src="{{ asset('assets/js/peta-editor.js') }}?v={{ filemtime(public_path('assets/js/peta-editor.js')) }}"></script>
@endPushOnce
