{{-- Berita desa: kisi kartu artikel + chip kategori --}}
<section class="ws-section" id="sec-artikel">
  <div class="container">
    @include('web.section._kepala', ['kpTengah' => true])
    @if ($kategori->isNotEmpty())
      <div class="ws-chips justify-content-center mb-4">
        <a href="{{ route('web.berita') }}" target="_blank" rel="noopener" class="active">Semua</a>
        @foreach ($kategori as $k)
          <a href="{{ route('web.kategori', $k->slug) }}" target="_blank" rel="noopener">{{ $k->nama }}</a>
        @endforeach
      </div>
    @endif
    @if ($d['grid']->isEmpty())
      <div class="ws-kosong"><i class="bi bi-journal-x"></i>Belum ada berita.</div>
    @else
      <div class="row g-4">
        @foreach ($d['grid'] as $a)
          <div class="col-md-6 col-lg-4">@include('web._kartu', ['a' => $a])</div>
        @endforeach
      </div>
      <div class="text-center mt-5">
        <a href="{{ route('web.berita') }}" target="_blank" rel="noopener" class="ws-btn ws-btn--primary">Lihat Semua Berita <i class="bi bi-arrow-right"></i></a>
      </div>
    @endif
  </div>
</section>
