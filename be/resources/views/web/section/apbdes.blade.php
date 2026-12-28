{{-- Transparansi APBDes: ringkasan + rincian anggaran vs realisasi --}}
@use('App\Models\WebSection', 'WS')
@php
  $rk = $d['rekap'] ?? $s->rekapApbdes();
  $tahun = $d['tahun'] ?? $s->o('tahun');
  $sumber = $d['sumber'] ?? $s->o('sumber');
  $kelompokData = [
      'pendapatan' => $d['pendapatan'] ?? $s->o('pendapatan'),
      'belanja' => $d['belanja'] ?? $s->o('belanja'),
  ];
  $kel = ['pendapatan' => ['Pendapatan', 'bi-arrow-down-left-circle', 'is-masuk'], 'belanja' => ['Belanja', 'bi-arrow-up-right-circle', 'is-keluar']];
@endphp
<section class="ws-section" id="sec-apbdes">
  <div class="container">
    @include('web.section._kepala', [
      'kpJudul' => $s->judul_tampil.($tahun ? ' '.$tahun : ''),
      'kpDesk' => 'Anggaran pendapatan dan belanja '.strtolower($desa->sebutan_desa).' beserta realisasinya, terbuka untuk seluruh warga.',
    ])

    <div class="row g-3 mb-4">
      @foreach ($kel as $k => [$label, $ikon, $kelas])
        <div class="col-md-4">
          <div class="ws-apb-ringkas {{ $kelas }}">
            <span class="ws-apb-ringkas__ikon"><i class="bi {{ $ikon }}"></i></span>
            <small>{{ $label }}</small>
            <strong title="{{ WS::rupiah($rk[$k]['anggaran']) }}">{{ WS::rupiahRingkas($rk[$k]['anggaran']) }}</strong>
            <div class="ws-apb-bar"><span style="width: {{ min(100, $rk[$k]['persen']) }}%"></span></div>
            <small>Realisasi {{ WS::rupiahRingkas($rk[$k]['realisasi']) }} · <b>{{ str_replace('.', ',', $rk[$k]['persen']) }}%</b></small>
          </div>
        </div>
      @endforeach
      <div class="col-md-4">
        <div class="ws-apb-ringkas {{ $rk['selisih'] >= 0 ? 'is-surplus' : 'is-defisit' }}">
          <span class="ws-apb-ringkas__ikon"><i class="bi bi-{{ $rk['selisih'] >= 0 ? 'plus' : 'dash' }}-circle"></i></span>
          <small>{{ $rk['selisih'] >= 0 ? 'Surplus' : 'Defisit' }}</small>
          <strong title="{{ WS::rupiah($rk['selisih']) }}">{{ WS::rupiahRingkas(abs($rk['selisih'])) }}</strong>
          <div class="ws-apb-bar ws-apb-bar--banding">
            @php $tot = max(1, $rk['pendapatan']['anggaran'] + $rk['belanja']['anggaran']); @endphp
            <span style="width: {{ round($rk['pendapatan']['anggaran'] / $tot * 100) }}%"></span>
          </div>
          <small>Pendapatan dikurangi belanja (anggaran)</small>
        </div>
      </div>
    </div>

    <div class="row g-4">
      @foreach ($kel as $k => [$label, $ikon, $kelas])
        @continue(empty($kelompokData[$k]))
        @php $maks = max(1, collect($kelompokData[$k])->max('anggaran')); @endphp
        <div class="col-lg-6">
          <div class="ws-kartu h-100">
            <h3><i class="bi {{ $ikon }}"></i> Rincian {{ $label }}</h3>
            <ul class="ws-apb-rinci {{ $kelas }}">
              @foreach ($kelompokData[$k] as $r)
                @php $p = $r['anggaran'] > 0 && $r['realisasi'] !== null ? round($r['realisasi'] / $r['anggaran'] * 100) : null; @endphp
                <li>
                  <div class="d-flex justify-content-between gap-2">
                    <span>{{ $r['uraian'] }}</span>
                    <strong title="{{ WS::rupiah($r['anggaran']) }}">{{ WS::rupiahRingkas($r['anggaran']) }}</strong>
                  </div>
                  <div class="ws-apb-rinci__bar" style="--lebar: {{ round($r['anggaran'] / $maks * 100) }}%">
                    <span style="width: {{ min(100, (int) $p) }}%"></span>
                  </div>
                  <small>{{ $p === null ? 'Realisasi belum dilaporkan' : 'Realisasi '.WS::rupiahRingkas((float) $r['realisasi']).' ('.$p.'%)' }}</small>
                </li>
              @endforeach
            </ul>
          </div>
        </div>
      @endforeach
    </div>
    @if ($sumber || ! empty($d['tautan']))
      <p class="ws-apb-sumber d-flex flex-wrap justify-content-between gap-2">
        @if ($sumber)<span><i class="bi bi-info-circle"></i> Sumber: {{ $sumber }}</span>@endif
        @if (! empty($d['tautan']))<a href="{{ $d['tautan'] }}" class="fw-semibold text-decoration-none">Lihat rincian lengkap <i class="bi bi-arrow-right"></i></a>@endif
      </p>
    @endif
  </div>
</section>
