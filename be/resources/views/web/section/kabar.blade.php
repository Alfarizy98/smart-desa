{{-- Berita & Pengumuman: slider sorotan + daftar bernomor (Terbaru / Pengumuman) --}}
<section class="ws-section ws-latar ws-latar--kabar" id="sec-kabar">
  <div class="container">
    @include('web.section._kepala', ['kpAksi' => '<a href="'.e(route('web.berita')).'" class="ws-btn ws-btn--outline">Lihat Semua Berita <i class="bi bi-arrow-right"></i></a>'])

    @if ($d['sorotan']->isEmpty())
      <div class="ws-kosong"><i class="bi bi-newspaper"></i>Belum ada berita yang diterbitkan.</div>
    @else
      <div class="row g-4">
        <div class="col-lg-7" data-animasi="kiri">
          @include('web._slider', ['sorotan' => $d['sorotan'], 'id' => 'sorotanBeranda'])
        </div>
        <div class="col-lg-5" data-animasi="kanan" data-jeda="150">
          <div class="ws-tabs" data-tabs role="tablist">
            <button type="button" class="active" data-tab="#tabTerbaru" role="tab" aria-selected="true">Terbaru</button>
            @if ($d['kategoriPengumuman'])
              <button type="button" data-tab="#tabPengumuman" role="tab" aria-selected="false">{{ $d['kategoriPengumuman']->nama }}</button>
            @endif
          </div>
          <div id="tabTerbaru" role="tabpanel">
            @include('web._nomor', ['daftar' => $d['terbaru']])
          </div>
          @if ($d['kategoriPengumuman'])
            <div id="tabPengumuman" role="tabpanel" hidden>
              @include('web._nomor', ['daftar' => $d['pengumuman'], 'kosong' => 'Belum ada pengumuman.'])
            </div>
          @endif
        </div>
      </div>
    @endif
  </div>
</section>
