{{-- Aparatur desa: perangkat aktif (Pemerintah Desa) --}}
<section class="ws-section ws-section--dark ws-latar ws-latar--pemerintahan" id="sec-aparatur">
  <div class="container">
    @include('web.section._kepala', [
      'kpJudul' => $s->judul ?: 'Aparatur '.$desa->sebutan_desa,
      'kpDesk' => 'Perangkat '.strtolower($desa->sebutan_desa).' yang siap melayani warga.',
    ])
    <div class="ws-aparatur" data-animasi-anak tabindex="0" aria-label="Daftar aparatur desa, geser untuk melihat semua">
      @foreach ($d['aparatur'] as $p)
        <div class="ws-aparatur__item">
          <img src="{{ $p->foto_url }}" alt="Foto {{ $p->nama_lengkap }}" loading="lazy" />
          <div>
            <strong>{{ $p->nama_lengkap }}</strong>
            <small>{{ $p->jabatan?->nama ?? 'Perangkat Desa' }}</small>
          </div>
        </div>
      @endforeach
    </div>
  </div>
</section>
