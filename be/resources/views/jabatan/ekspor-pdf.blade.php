<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Master Jabatan — Smart Desa</title>
  <style>
    /* dompdf: CSS sederhana, font inti Helvetica (tidak di-embed → file kecil) */
    * { font-family: Helvetica, sans-serif; }
    body { font-size: 9px; color: #1f2933; margin: 18px; }
    h1 { font-size: 14px; margin: 0 0 2px; color: #16202b; }
    .sub { color: #6c757d; margin: 0 0 10px; font-size: 9px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: .5px solid #cfd6dd; padding: 4px 5px; text-align: left; vertical-align: top; }
    th { background: #e8f5ee; color: #14532d; font-size: 8px; text-transform: uppercase; }
    tr:nth-child(even) td { background: #f8f9fa; }
    .num { text-align: right; }
    .sw { display: inline-block; width: 9px; height: 9px; border: .5px solid #9aa5b1; vertical-align: middle; }
  </style>
</head>
<body>
  <h1>Master Jabatan</h1>
  <p class="sub">Dicetak {{ $dicetak }} · {{ count($baris) }} data</p>
  <table>
    <thead>
      <tr>@foreach ($headings as $h)<th class="{{ in_array($loop->index, [0, 4, 6], true) ? 'num' : '' }}">{{ $h }}</th>@endforeach</tr>
    </thead>
    <tbody>
      @forelse ($baris as [$no, $nama, $kode, $atasan, $tingkat, $warna, $pegawai, $status, $tupoksi])
        <tr>
          <td class="num">{{ $no }}</td><td>{{ $nama }}</td><td>{{ $kode }}</td><td>{{ $atasan }}</td>
          <td class="num">{{ $tingkat }}</td><td><span class="sw" style="background: {{ $warna }}"></span> {{ $warna }}</td>
          <td class="num">{{ $pegawai }}</td><td>{{ $status }}</td><td>{{ $tupoksi }}</td>
        </tr>
      @empty
        <tr><td colspan="{{ count($headings) }}">Tidak ada data.</td></tr>
      @endforelse
    </tbody>
  </table>
</body>
</html>
