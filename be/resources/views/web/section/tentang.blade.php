{{-- Serba serbi desa: sambutan (Pengaturan Web) + kategori berita + statistik penduduk --}}
@php $statistik = $d['statistik']; @endphp
<section class="ws-section ws-section--alt ws-latar ws-latar--desa" id="sec-tentang">
  <div class="container">
    <div class="row g-4 align-items-stretch">
      <div class="col-lg-4" data-animasi="kiri">
        <span class="ws-eyebrow"><i class="bi {{ $s->info(6) }}"></i> {{ $s->alis_tampil }}</span>
        <h2 class="ws-title">{{ $s->judul_tampil }}</h2>
        @if ($s->deskripsi || $web->sambutan)
          <p class="ws-lead">{!! nl2br(e($s->deskripsi ?: $web->sambutan)) !!}</p>
        @endif
        @if ($desa->nama_kepala_desa)
          <p class="mb-4"><strong>{{ $desa->nama_kepala_desa }}</strong><br /><small class="text-muted">Kepala {{ $desa->sebutan_desa }}</small></p>
        @endif
        <a href="{{ route('web.berita') }}" class="ws-btn ws-btn--primary">Jelajahi Kabar Desa <i class="bi bi-arrow-right"></i></a>
      </div>

      <div class="{{ $statistik ? 'col-md-6 col-lg-4' : 'col-lg-8' }}" data-animasi="naik" data-jeda="100">
        <div class="ws-kartu">
          <h3><i class="bi bi-tags"></i> Kategori Berita</h3>
          @if ($kategori->isEmpty())
            <p class="text-muted small mb-0">Belum ada kategori.</p>
          @else
            <ul class="ws-kat-list">
              @foreach ($kategori as $k)
                <li><a href="{{ route('web.kategori', $k->slug) }}">{{ $k->nama }} <span class="badge rounded-pill">{{ $k->tayang_count }}</span></a></li>
              @endforeach
            </ul>
          @endif
        </div>
      </div>

      @if ($statistik)
        @php $tot = max(1, $statistik['laki'] + $statistik['perempuan']); $pl = round($statistik['laki'] / $tot * 100); @endphp
        <div class="col-md-6 col-lg-4" data-animasi="naik" data-jeda="220">
          <div class="ws-kartu">
            <h3><i class="bi bi-bar-chart"></i> Statistik Desa</h3>
            <div class="ws-stat">
              <div><strong data-hitung="{{ $statistik['penduduk'] }}">{{ number_format($statistik['penduduk'], 0, ',', '.') }}</strong><small>Penduduk</small></div>
              <div><strong data-hitung="{{ $statistik['keluarga'] }}">{{ number_format($statistik['keluarga'], 0, ',', '.') }}</strong><small>Kepala Keluarga</small></div>
              <div><strong data-hitung="{{ $statistik['laki'] }}">{{ number_format($statistik['laki'], 0, ',', '.') }}</strong><small>Laki-laki</small></div>
              <div><strong data-hitung="{{ $statistik['perempuan'] }}">{{ number_format($statistik['perempuan'], 0, ',', '.') }}</strong><small>Perempuan</small></div>
            </div>
            <div class="ws-bar" role="img" aria-label="Laki-laki {{ $pl }} persen, perempuan {{ 100 - $pl }} persen">
              <span style="width: {{ $pl }}%"></span><span style="width: {{ 100 - $pl }}%"></span>
            </div>
            <div class="d-flex justify-content-between small text-muted mt-1">
              <span>Laki-laki {{ $pl }}%</span><span>Perempuan {{ 100 - $pl }}%</span>
            </div>
            @if ($statistik['dusun'])
              <p class="small text-muted mt-3 mb-0"><i class="bi bi-geo"></i> Terbagi dalam {{ $statistik['dusun'] }} dusun.</p>
            @endif
          </div>
        </div>
      @endif
    </div>
  </div>
</section>
