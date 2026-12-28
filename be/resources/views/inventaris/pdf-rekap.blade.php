<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Rekapitulasi Inventaris Desa {{ $tahun }}</title>
  @php
    use App\Models\InventarisDesa;
    $n = fn ($v) => number_format((int) $v, 0, ',', '.');
  @endphp
  <style>
    @page { margin: 26px 30px 34px; }
    * { font-family: Helvetica, sans-serif; }
    body { font-size: 8.5px; color: #111; }
    .judul { text-align: center; margin-bottom: 12px; }
    .judul h1 { font-size: 12.5px; margin: 0; text-transform: uppercase; letter-spacing: .3px; }
    .judul p { margin: 2px 0 0; font-size: 9px; text-transform: uppercase; }
    h3 { font-size: 9.5px; margin: 14px 0 5px; text-transform: uppercase; }
    table.isi { width: 100%; border-collapse: collapse; }
    .isi th, .isi td { border: .6px solid #333; padding: 4px 5px; vertical-align: top; }
    .isi th { background: #eee; font-size: 7.5px; text-transform: uppercase; text-align: center; }
    .isi .no th { background: #f7f7f7; font-weight: normal; font-size: 7px; }
    .isi tr.total td { font-weight: bold; background: #f0f0f0; }
    .num { text-align: right; }
    .c { text-align: center; }
    .muted { color: #666; }
    .dua { width: 100%; border-collapse: collapse; }
    .dua > tbody > tr > td { vertical-align: top; padding: 0; }
    .ttd { width: 100%; margin-top: 18px; page-break-inside: avoid; }
    .ttd td { width: 50%; text-align: center; font-size: 9px; vertical-align: top; }
    .ttd .nama { margin-top: 48px; font-weight: bold; text-decoration: underline; }
    .kaki { position: fixed; bottom: -20px; left: 0; right: 0; font-size: 7px; color: #666; }
  </style>
</head>
<body>
  <div class="judul">
    <h1>Rekapitulasi Inventaris dan Kekayaan Desa</h1>
    <p>{{ $desa->sebutan_desa }} {{ $desa->nama_desa }} · Kecamatan {{ $desa->nama_kecamatan }} · {{ $desa->nama_kabupaten }}</p>
    <p>Tahun Anggaran {{ $tahun }} (posisi 31 Desember {{ $tahun }})</p>
  </div>

  <table class="isi">
    <thead>
      <tr>
        <th rowspan="2">No</th><th rowspan="2">Golongan Aset</th><th rowspan="2">Jumlah</th><th rowspan="2">Luas / Unit</th>
        <th colspan="4">Nilai Perolehan (Rp)</th><th colspan="3">Kondisi (jenis barang)</th>
      </tr>
      <tr><th>Awal Tahun</th><th>Penambahan</th><th>Penghapusan</th><th>Akhir Tahun</th><th>Baik</th><th>Rusak Ringan</th><th>Rusak Berat</th></tr>
      <tr class="no">@for ($i = 1; $i <= 11; $i++)<th>{{ $i }}</th>@endfor</tr>
    </thead>
    <tbody>
      @foreach ($golongan as $k => $g)
        <tr>
          <td class="c">{{ $k + 1 }}</td>
          <td>KIB {{ $g['kib'] }} — {{ $g['golongan'] }}</td>
          <td class="c">{{ $n($g['item']) }} {{ $g['tanah'] ? 'bidang' : 'jenis' }}</td>
          <td class="num">{{ $g['tanah'] ? InventarisDesa::luas($g['luas']) : $n($g['unit']) . ' unit' }}</td>
          <td class="num">{{ $n($g['nilai_awal']) }}</td>
          <td class="num">{{ $g['tambah'] ? $n($g['tambah']) : '-' }}</td>
          <td class="num">{{ $g['kurang'] ? $n($g['kurang']) : '-' }}</td>
          <td class="num">{{ $n($g['nilai_akhir']) }}</td>
          @if ($g['tanah'])
            <td class="c muted" colspan="3">-</td>
          @else
            <td class="c">{{ $g['baik'] }}</td><td class="c">{{ $g['rusak_ringan'] }}</td><td class="c">{{ $g['rusak_berat'] }}</td>
          @endif
        </tr>
      @endforeach
      <tr class="total">
        <td></td><td>JUMLAH</td><td class="c">{{ $n($total['item']) }} aset</td><td></td>
        <td class="num">{{ $n($total['nilai_awal']) }}</td><td class="num">{{ $n($total['tambah']) }}</td>
        <td class="num">{{ $n($total['kurang']) }}</td><td class="num">{{ $n($total['nilai_akhir']) }}</td>
        <td class="c">{{ $total['baik'] }}</td><td class="c">{{ $total['rusak_ringan'] }}</td><td class="c">{{ $total['rusak_berat'] }}</td>
      </tr>
    </tbody>
  </table>

  <table class="dua">
    <tr>
      <td style="width: 38%; padding-right: 12px;">
        <h3>Menurut Asal Perolehan</h3>
        <table class="isi">
          <thead><tr><th>Asal</th><th>Jumlah</th><th>Nilai (Rp)</th><th>%</th></tr></thead>
          <tbody>
            @forelse ($asal as $a)
              <tr><td>{{ $a['asal'] }}</td><td class="c">{{ $a['item'] }}</td><td class="num">{{ $n($a['nilai']) }}</td><td class="num">{{ $a['persen'] }}</td></tr>
            @empty
              <tr><td colspan="4" class="c muted">Belum ada aset.</td></tr>
            @endforelse
          </tbody>
        </table>
      </td>
      <td>
        <h3>Mutasi Tahun {{ $tahun }}</h3>
        <table class="isi">
          <thead><tr><th>No</th><th>Kode</th><th>Nama Aset</th><th>Golongan</th><th>Mutasi</th><th>Nilai (Rp)</th></tr></thead>
          <tbody>
            @php $no = 0; @endphp
            @foreach ($tambah as $i)
              <tr><td class="c">{{ ++$no }}</td><td>{{ $i->kode_barang }}</td><td>{{ $i->nama_barang }}</td><td>{{ $i->golongan }}</td><td>Penambahan ({{ $i->asal }})</td><td class="num">{{ $n($i->harga) }}</td></tr>
            @endforeach
            @foreach ($kurang as $i)
              <tr><td class="c">{{ ++$no }}</td><td>{{ $i->kode_barang }}</td><td>{{ $i->nama_barang }}</td><td>{{ $i->golongan }}</td><td>Penghapusan ({{ $i->alasan_hapus }}, {{ $i->tanggal_hapus->translatedFormat('d/m/Y') }})</td><td class="num">({{ $n($i->harga) }})</td></tr>
            @endforeach
            @if ($no === 0)
              <tr><td colspan="6" class="c muted">Tidak ada mutasi aset.</td></tr>
            @endif
          </tbody>
        </table>
      </td>
    </tr>
  </table>

  <table class="ttd">
    <tr>
      <td>Mengetahui,<br>Kepala {{ $desa->sebutan_desa }} {{ $desa->nama_desa }}<div class="nama">{{ $desa->nama_kepala_desa ?: '........................................' }}</div>@if($desa->nip_kepala_desa)NIP. {{ $desa->nip_kepala_desa }}@endif</td>
      <td>{{ $desa->nama_desa }}, {{ $dicetak->translatedFormat('d F Y') }}<br>Pengurus Barang / Sekretaris Desa<div class="nama">{{ $desa->nama_sekretaris ?: '........................................' }}</div>@if($desa->nip_sekretaris)NIP. {{ $desa->nip_sekretaris }}@endif</td>
    </tr>
  </table>

  <div class="kaki">Dicetak {{ $dicetak->translatedFormat('d M Y H:i') }} · Permendagri No. 1 Tahun 2016 tentang Pengelolaan Aset Desa</div>
</body>
</html>
