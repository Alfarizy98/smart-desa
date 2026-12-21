{{-- Peta & wilayah: peta OSM dari koordinat Identitas Desa + rekap dusun/RW/RT/KK/jiwa --}}
@php $w = $d['wilayah']; @endphp
<section class="ws-section ws-section--alt ws-latar ws-latar--peta" id="sec-peta">
  <div class="container">
    @include('web.section._kepala', ['kpDesk' => 'Letak kantor '.strtolower($desa->sebutan_desa).' dan sebaran wilayah administratif.'])
    <div class="row g-4 align-items-stretch">
      @if ($d['peta'])
        <div class="{{ $w ? 'col-lg-7' : 'col-12' }}" data-animasi="kiri">
          <div class="ws-peta-besar">
            <iframe src="{{ $d['peta'] }}" title="Peta {{ $desa->sebutan_desa }} {{ $desa->nama_desa }}" loading="lazy" referrerpolicy="no-referrer"></iframe>
            <a class="ws-peta-besar__buka" href="{{ $d['petaBesar'] }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Buka peta</a>
          </div>
          @if ($desa->alamat_kantor)
            <p class="ws-peta-alamat"><i class="bi bi-building"></i> {{ $desa->alamat_kantor }}</p>
          @endif
        </div>
      @endif
      @if ($w)
        <div class="{{ $d['peta'] ? 'col-lg-5' : 'col-12' }}" data-animasi="kanan" data-jeda="120">
          <div class="ws-kartu h-100">
            <div class="ws-wil-angka">
              @if ($desa->luas_wilayah)
                <div><strong>{{ rtrim(rtrim(number_format((float) $desa->luas_wilayah, 2, ',', '.'), '0'), ',') }}</strong><small>km² luas</small></div>
              @endif
              <div><strong data-hitung="{{ $w['dusun'] }}">{{ $w['dusun'] }}</strong><small>Dusun</small></div>
              <div><strong data-hitung="{{ $w['rw'] }}">{{ $w['rw'] }}</strong><small>RW</small></div>
              <div><strong data-hitung="{{ $w['rt'] }}">{{ $w['rt'] }}</strong><small>RT</small></div>
            </div>
            @if ($w['daftar'])
              <h3 class="mt-3"><i class="bi bi-signpost-split"></i> Sebaran Penduduk per Dusun</h3>
              <ul class="ws-wil-daftar">
                @foreach ($w['daftar'] as $r)
                  <li>
                    <div class="d-flex justify-content-between gap-2"><strong>{{ $r['nama'] }}</strong><span>{{ number_format($r['jiwa'], 0, ',', '.') }} jiwa · {{ number_format($r['kk'], 0, ',', '.') }} KK</span></div>
                    <div class="ws-wil-bar"><span style="width: {{ $w['maks'] ? round($r['jiwa'] / $w['maks'] * 100) : 0 }}%"></span></div>
                    <small>{{ $r['rw'] }} RW · {{ $r['rt'] }} RT</small>
                  </li>
                @endforeach
              </ul>
            @endif
          </div>
        </div>
      @endif
    </div>
  </div>
</section>
