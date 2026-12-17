<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>{{ $judul }} — Smart Desa</title>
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
  </style>
</head>
<body>
  <h1>{{ $judul }}</h1>
  <p class="sub">Dicetak {{ $dicetak }} · {{ count($baris) }} data</p>
  <table>
    <thead>
      <tr>
        @foreach ($headings as $i => $h)
          <th class="{{ $i >= 4 ? 'num' : '' }}">{{ $h }}</th>
        @endforeach
      </tr>
    </thead>
    <tbody>
      @forelse ($baris as $b)
        <tr>
          @foreach ($b as $i => $nilai)
            <td class="{{ $i >= 4 || $i === 0 ? 'num' : '' }}">{{ $nilai }}</td>
          @endforeach
        </tr>
      @empty
        <tr><td colspan="{{ count($headings) }}">Tidak ada data.</td></tr>
      @endforelse
    </tbody>
  </table>
</body>
</html>
