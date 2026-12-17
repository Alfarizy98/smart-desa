<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Calon Pemilih — Smart Desa</title>
  <style>
    /* dompdf: CSS sederhana, font inti Helvetica (tidak di-embed → file kecil) */
    * { font-family: Helvetica, sans-serif; }
    body { font-size: 7.5px; color: #1f2933; margin: 18px; }
    h1 { font-size: 14px; margin: 0 0 2px; color: #16202b; }
    .sub { color: #6c757d; margin: 0 0 10px; font-size: 9px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: .5px solid #cfd6dd; padding: 4px 5px; text-align: left; vertical-align: top; }
    th { background: #e8f5ee; color: #14532d; font-size: 7.5px; text-transform: uppercase; }
    tr:nth-child(even) td { background: #f8f9fa; }
    .num { text-align: right; }
  </style>
</head>
<body>
  <h1>Daftar Calon Pemilih — {{ $desa->sebutan_desa }} {{ $desa->nama_desa }}</h1>
  <p class="sub">Tanggal pemilihan {{ $tanggal->format('d-m-Y') }} · dicetak {{ $dicetak }} · {{ count($baris) }} pemilih · NIK &amp; No. KK disamarkan</p>
  <table>
    <thead>
      <tr>@foreach ($headings as $h)<th class="{{ $loop->first ? 'num' : '' }}">{{ $h }}</th>@endforeach</tr>
    </thead>
    <tbody>
      @forelse ($baris as $b)
        <tr>@foreach ($b as $sel)<td class="{{ $loop->first ? 'num' : '' }}">{{ $sel }}</td>@endforeach</tr>
      @empty
        <tr><td colspan="{{ count($headings) }}">Tidak ada data.</td></tr>
      @endforelse
    </tbody>
  </table>
</body>
</html>
