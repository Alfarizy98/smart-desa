{{-- Grafik pertumbuhan (SVG, tanpa pustaka): kurva standar WHO −3/−2/0/+2/+3 SD + titik pengukuran anak.
     $g = ['judul', 'satuan', 'kurva' => [z => [[bulan, nilai], ...]], 'titik' => [[bulan, nilai], ...]] --}}
@php
  $W = 640; $H = 310; $kiri = 44; $kanan = 44; $atas = 24; $bawah = 34;
  $titik = $g['titik'];
  $umurMaks = collect($titik)->max(0) ?? 0;
  $xMaks = min(60, max(24, (int) (ceil(($umurMaks + 4) / 6) * 6)));
  $dalam = fn ($garis) => array_values(array_filter($garis, fn ($p) => $p[0] <= $xMaks));
  $kurva = array_map($dalam, $g['kurva']);
  $semua = array_merge(array_column($kurva[-3], 1), array_column($kurva[3], 1), array_column($titik, 1));
  $langkah = $g['satuan'] === 'kg' ? 2 : 10;
  $yMin = floor(min($semua) / $langkah) * $langkah;
  $yMaks = ceil(max($semua) / $langkah) * $langkah;
  $sx = fn ($b) => round($kiri + $b / $xMaks * ($W - $kiri - $kanan), 1);
  $sy = fn ($v) => round($H - $bawah - ($v - $yMin) / max(1, $yMaks - $yMin) * ($H - $atas - $bawah), 1);
  $garis = fn ($pts) => implode(' ', array_map(fn ($p) => $sx($p[0]) . ',' . $sy($p[1]), $pts));
  $pita = $garis($kurva[2]) . ' ' . $garis(array_reverse($kurva[-2]));
  $kelas = [-3 => 'kg-sd3', -2 => 'kg-sd2', 0 => 'kg-sd0', 2 => 'kg-sd2', 3 => 'kg-sd3'];
@endphp
<figure class="kg mb-0">
  <svg viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="{{ $g['judul'] }}: {{ count($titik) }} titik pengukuran dibanding standar WHO">
    @for ($y = $yMin; $y <= $yMaks; $y += $langkah)
      <line class="kg-grid" x1="{{ $kiri }}" x2="{{ $W - $kanan }}" y1="{{ $sy($y) }}" y2="{{ $sy($y) }}" />
      <text class="kg-label" x="{{ $kiri - 6 }}" y="{{ $sy($y) + 3 }}" text-anchor="end">{{ $y }}</text>
    @endfor
    @for ($b = 0; $b <= $xMaks; $b += ($xMaks > 36 ? 6 : 3))
      <line class="kg-grid" x1="{{ $sx($b) }}" x2="{{ $sx($b) }}" y1="{{ $atas }}" y2="{{ $H - $bawah }}" />
      <text class="kg-label" x="{{ $sx($b) }}" y="{{ $H - $bawah + 14 }}" text-anchor="middle">{{ $b }}</text>
    @endfor
    <text class="kg-label" x="{{ ($W - $kanan + $kiri) / 2 }}" y="{{ $H - 4 }}" text-anchor="middle">Umur (bulan)</text>
    <text class="kg-label" x="{{ $kiri - 6 }}" y="11" text-anchor="end">{{ $g['satuan'] }}</text>
    <polygon class="kg-pita" points="{{ $pita }}" />
    @foreach ($kurva as $z => $pts)
      <polyline class="{{ $kelas[$z] }}" points="{{ $garis($pts) }}" />
      @if ($pts)<text class="kg-label {{ $kelas[$z] }}-teks" x="{{ $sx(end($pts)[0]) + 4 }}" y="{{ $sy(end($pts)[1]) + 3 }}">{{ $z > 0 ? '+' . $z : $z }}</text>@endif
    @endforeach
    @if (count($titik) > 1)<polyline class="kg-anak" points="{{ $garis($titik) }}" />@endif
    @foreach ($titik as [$b, $v])
      <circle class="kg-titik" cx="{{ $sx($b) }}" cy="{{ $sy($v) }}" r="4"><title>{{ floor($b) }} bln: {{ $v }} {{ $g['satuan'] }}</title></circle>
    @endforeach
  </svg>
  <figcaption class="kg-legenda">
    <span><i class="kg-swatch kg-sd0"></i> Median</span>
    <span><i class="kg-swatch kg-sd2"></i> ±2 SD</span>
    <span><i class="kg-swatch kg-sd3"></i> ±3 SD</span>
    <span><i class="kg-swatch kg-anak"></i> Anak</span>
  </figcaption>
</figure>
