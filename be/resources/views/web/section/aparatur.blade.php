{{-- Aparatur desa: perangkat aktif (Pemerintah Desa). Bergeser otomatis tiap 5 detik, berhenti saat kursor/fokus di daftar. --}}
@php
  $navAparatur = count($d['aparatur']) > 1
      ? '<div class="ws-aparatur-nav" data-slide-nav><button type="button" class="ws-aparatur-nav__tombol" data-slide-geser="-1" aria-controls="wsAparatur" aria-label="Aparatur sebelumnya"><i class="bi bi-chevron-left" aria-hidden="true"></i></button><button type="button" class="ws-aparatur-nav__tombol" data-slide-geser="1" aria-controls="wsAparatur" aria-label="Aparatur berikutnya"><i class="bi bi-chevron-right" aria-hidden="true"></i></button></div>'
      : null;
@endphp
<section class="ws-section" id="sec-aparatur">
  <div class="container">
    @include('web.section._kepala', [
      'kpJudul' => $s->judul ?: 'Aparatur '.$desa->sebutan_desa,
      'kpDesk' => 'Perangkat '.strtolower($desa->sebutan_desa).' yang siap melayani warga.',
      'kpAksi' => $navAparatur,
    ])
    <div class="ws-aparatur" id="wsAparatur" tabindex="0" role="region" aria-roledescription="carousel"
         aria-label="Daftar aparatur desa, bergeser otomatis; arahkan kursor untuk berhenti" data-slide data-jeda="5000">
      @foreach ($d['aparatur'] as $p)
        <figure class="ws-aparatur__item">
          <div class="ws-aparatur__foto"><img src="{{ $p->foto_url }}" alt="Foto {{ $p->nama_lengkap }}" loading="lazy" /></div>
          <figcaption>
            <strong>{{ $p->nama_lengkap }}</strong>
            <small>{{ $p->jabatan?->nama ?? 'Perangkat Desa' }}</small>
          </figcaption>
        </figure>
      @endforeach
    </div>
  </div>
</section>
