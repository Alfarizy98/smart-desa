{{-- Galeri kegiatan: foto Media Library (folder pilihan), klik → lightbox (web.js) --}}
<section class="ws-section ws-latar ws-latar--galeri" id="sec-galeri">
  <div class="container">
    @include('web.section._kepala', ['kpTengah' => true, 'kpDesk' => 'Potret kegiatan dan suasana '.strtolower($desa->sebutan_desa).' kami.'])
    @php
      // Kisi 4 kolom: foto pertama 2×2; beberapa foto terakhir dilebarkan agar tidak ada sel kosong
      $n = $d['foto']->count();
      $defisit = $n >= 3 ? (4 - ((3 + $n) % 4)) % 4 : 0;
    @endphp
    <div class="ws-galeri ws-galeri--n{{ min($n, 3) }}" data-galeri data-animasi-anak>
      @foreach ($d['foto'] as $i => $m)
        <button type="button" class="ws-galeri__item {{ $i > 0 && $i >= $n - $defisit ? 'is-lebar' : '' }}" data-src="{{ $m->url }}" data-judul="{{ $m->judul }}" aria-label="Perbesar foto {{ $m->judul }}">
          <img src="{{ $m->url }}" alt="{{ $m->alt ?: $m->judul }}" loading="lazy" />
          <span class="ws-galeri__ket"><i class="bi bi-arrows-fullscreen"></i> {{ $m->judul }}</span>
        </button>
      @endforeach
    </div>
  </div>
</section>
