<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Pengaduan Warga — Smart Desa</title>
  <style>
    * { font-family: Helvetica, sans-serif; }
    body { font-size: 8.5px; color: #1f2933; margin: 18px; }
    h1 { font-size: 14px; margin: 0 0 2px; color: #16202b; }
    .sub { color: #6c757d; margin: 0 0 10px; font-size: 9px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: .5px solid #cfd6dd; padding: 4px 5px; text-align: left; vertical-align: top; }
    th { background: #e8f5ee; color: #14532d; font-size: 7.5px; text-transform: uppercase; }
    tr:nth-child(even) td { background: #f8f9fa; }
    .num { text-align: right; }
    .anon { font-style: italic; color: #6c757d; }
  </style>
</head>
<body>
  <h1>Pengaduan Warga</h1>
  <p class="sub">Dicetak {{ $dicetak }} · {{ count($baris) }} pengaduan</p>
  <table>
    <thead>
      <tr>@foreach ($headings as $h)<th class="{{ in_array($loop->index, [0, 11], true) ? 'num' : '' }}">{{ $h }}</th>@endforeach</tr>
    </thead>
    <tbody>
      @forelse ($baris as $r)
        <tr>
          @foreach ($r as $i => $v)
            <td class="{{ in_array($i, [0, 11], true) ? 'num' : '' }} {{ $i === 3 && $v === 'Pelapor Anonim' ? 'anon' : '' }}">{{ $v }}</td>
          @endforeach
        </tr>
      @empty
        <tr><td colspan="{{ count($headings) }}">Tidak ada data.</td></tr>
      @endforelse
    </tbody>
  </table>
</body>
</html>
