<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>{{ $judul }} — Smart Desa</title>
  <style>
    * { font-family: Helvetica, sans-serif; }
    body { font-size: 9px; color: #1f2933; margin: 20px; }
    h1 { font-size: 14px; margin: 0 0 3px; color: #16202b; }
    .sub { color: #6c757d; margin: 0 0 12px; font-size: 9.5px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: .5px solid #cfd6dd; padding: 5px 6px; text-align: left; vertical-align: top; }
    th { background: #e8f5ee; color: #14532d; font-size: 8.5px; text-transform: uppercase; }
    tr:nth-child(even) td { background: #f8f9fa; }
    tr.total td { background: #eef4f0; font-weight: bold; }
    .num { text-align: right; }
  </style>
</head>
<body>
  <h1>{{ $judul }} — {{ $desa->sebutan_desa }} {{ $desa->nama_desa }}</h1>
  <p class="sub">Periode: {{ $periodeLabel }} · Dicetak {{ $dicetak }}</p>
  <table>
    <thead>
      <tr>
        @foreach ($headings as $idx => $h)
          @php $angka = $idx === 0 || in_array($h, ['Laki-laki', 'Perempuan', 'Jumlah', 'Persentase', 'Selesai', 'Diproses/Menunggu', 'Diproses', 'Baru', 'Ditolak', 'Total'], true); @endphp
          <th class="{{ $angka ? 'num' : '' }}">{{ $h }}</th>
        @endforeach
      </tr>
    </thead>
    <tbody>
      @forelse ($baris as $row)
        @php $isTotal = ($row[0] === '' || str_starts_with((string) ($row[1] ?? ''), 'Penduduk Hidup Aktif')); @endphp
        <tr class="{{ $isTotal ? 'total' : '' }}">
          @foreach ($row as $idx => $sel)
            @php
              $h = $headings[$idx] ?? '';
              $angka = $idx === 0 || in_array($h, ['Laki-laki', 'Perempuan', 'Jumlah', 'Persentase', 'Selesai', 'Diproses/Menunggu', 'Diproses', 'Baru', 'Ditolak', 'Total'], true);
            @endphp
            <td class="{{ $angka ? 'num' : '' }}">{{ is_int($sel) ? number_format($sel, 0, ',', '.') : $sel }}</td>
          @endforeach
        </tr>
      @empty
        <tr><td colspan="{{ count($headings) }}">Tidak ada data untuk periode ini.</td></tr>
      @endforelse
    </tbody>
  </table>
</body>
</html>
