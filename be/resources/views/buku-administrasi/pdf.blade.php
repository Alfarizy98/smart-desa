<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>{{ $info['judul'] }}</title>
  <style>
    @page { margin: 22px 24px 30px; }
    * { font-family: Helvetica, sans-serif; }
    body { font-size: 7.5px; color: #111; }
    .judul { text-align: center; margin-bottom: 10px; }
    .judul h1 { font-size: 12px; margin: 0; text-transform: uppercase; letter-spacing: .3px; }
    .judul p { margin: 2px 0 0; font-size: 8.5px; text-transform: uppercase; }
    table.isi { width: 100%; border-collapse: collapse; }
    .isi th, .isi td { border: .6px solid #333; padding: 3px 4px; vertical-align: top; }
    .isi th { background: #eee; font-size: 7px; text-transform: uppercase; text-align: center; }
    .isi .no th { background: #f7f7f7; font-weight: normal; font-size: 6.5px; }
    .isi tr.total td { font-weight: bold; background: #f3f3f3; }
    .num { text-align: right; }
    .ttd { width: 100%; margin-top: 18px; page-break-inside: avoid; }
    .ttd td { width: 50%; text-align: center; font-size: 8.5px; vertical-align: top; }
    .ttd .nama { margin-top: 48px; font-weight: bold; text-decoration: underline; }
    .kaki { position: fixed; bottom: -18px; left: 0; right: 0; font-size: 6.5px; color: #666; }
  </style>
</head>
<body>
  @php $angka = array_flip($data['angka']); @endphp
  <div class="judul">
    <h1>{{ $info['judul'] }}</h1>
    <p>{{ $desa->sebutan_desa }} {{ $desa->nama_desa }} · Kecamatan {{ $desa->nama_kecamatan }} · {{ $desa->nama_kabupaten }}</p>
    <p>{{ $periodeLabel }}</p>
  </div>

  <table class="isi">
    <thead>
      <tr>@foreach ($data['kolom'] as $k)<th>{{ $k }}</th>@endforeach</tr>
      <tr class="no">@foreach ($data['kolom'] as $i => $k)<th>{{ $i + 1 }}</th>@endforeach</tr>
    </thead>
    <tbody>
      @forelse ($data['baris'] as $r)
        <tr class="{{ ($r[0] ?? null) === '' ? 'total' : '' }}">
          @foreach ($r as $i => $sel)<td class="{{ isset($angka[$i]) ? 'num' : '' }}">{{ $sel }}</td>@endforeach
        </tr>
      @empty
        <tr><td colspan="{{ count($data['kolom']) }}" style="text-align:center; padding: 10px;">Belum ada data.</td></tr>
      @endforelse
    </tbody>
  </table>

  <table class="ttd">
    <tr>
      <td>Mengetahui,<br>Kepala {{ $desa->sebutan_desa }} {{ $desa->nama_desa }}<div class="nama">{{ $desa->nama_kepala_desa ?: '........................................' }}</div>@if($desa->nip_kepala_desa)NIP. {{ $desa->nip_kepala_desa }}@endif</td>
      <td>{{ $desa->nama_desa }}, {{ $dicetak->translatedFormat('d F Y') }}<br>Sekretaris Desa<div class="nama">{{ $desa->nama_sekretaris ?: '........................................' }}</div>@if($desa->nip_sekretaris)NIP. {{ $desa->nip_sekretaris }}@endif</td>
    </tr>
  </table>

  <div class="kaki">Dicetak {{ $dicetak->translatedFormat('d M Y H:i') }} · Permendagri No. 47 Tahun 2016 tentang Administrasi Pemerintahan Desa</div>
</body>
</html>
