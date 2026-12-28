<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Kartu Inventaris {{ $item->kode_barang }}</title>
  @php
    use App\Models\InventarisDesa;
    $tgl = fn ($d) => $d ? $d->translatedFormat('d F Y') : '-';
    $kib = InventarisDesa::GOLONGAN_INFO[$item->golongan][2] ?? '-';
    $baris = [
      'Kode Register' => $item->kode_barang,
      'Nama Aset' => $item->nama_barang,
      'Golongan' => "KIB {$kib} — {$item->golongan}",
    ];
    if ($item->isTanah()) {
      $baris += [
        'Luas' => $item->luas_teks ?? '-',
        'Status Hak' => $item->status_hak ?: '-',
        'Nomor Sertifikat/Persil' => $item->nomor_sertifikat ?: '-',
        'Kelas Tanah' => $item->kelas ?: '-',
        'Penggunaan' => $item->penggunaan ?: '-',
        'Patok Tanda Batas' => $item->patok_batas ? 'Ada' : 'Tidak Ada',
        'Papan Nama' => $item->papan_nama ? 'Ada' : 'Tidak Ada',
      ];
    } else {
      $baris += [
        'Merk/Tipe/Ukuran' => $item->merk_tipe ?: '-',
        'Jumlah' => $item->jumlah . ' ' . $item->satuan,
        'Kondisi' => $item->kondisi,
      ];
    }
    $baris += [
      'Lokasi/Penempatan' => $item->lokasi ?: '-',
      'Tahun Perolehan' => (string) $item->tahun_perolehan,
    ];
    if ($item->isTanah()) { $baris['Tanggal Perolehan'] = $tgl($item->tanggal_perolehan); }
    $baris += [
      'Asal Perolehan' => $item->asal,
      'Nilai Perolehan' => $item->harga_teks,
      'Status' => $item->dihapus ? 'Dihapuskan (' . $item->alasan_hapus . ') pada ' . $tgl($item->tanggal_hapus) : 'Masih dimiliki desa',
    ];
    if ($item->mutasi) { $baris['Mutasi'] = $item->mutasi; }
    $baris['Keterangan'] = $item->keterangan ?: '-';
  @endphp
  <style>
    @page { margin: 36px 42px 40px; }
    * { font-family: Helvetica, sans-serif; }
    body { font-size: 10.5px; color: #1f2933; }
    .kop { text-align: center; border-bottom: 2px solid #16202b; padding-bottom: 6px; margin-bottom: 16px; }
    .kop h1 { font-size: 14px; margin: 0; text-transform: uppercase; }
    .kop p { margin: 2px 0 0; font-size: 9.5px; color: #4b5563; }
    h2 { font-size: 12.5px; text-align: center; margin: 0 0 2px; text-transform: uppercase; letter-spacing: .3px; }
    .sub { text-align: center; font-size: 9.5px; color: #4b5563; margin: 0 0 14px; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data td { border: .6px solid #9aa5b1; padding: 5px 7px; vertical-align: top; }
    td.lbl { width: 34%; background: #f3f5f4; color: #374151; }
    .ttd { width: 100%; margin-top: 30px; page-break-inside: avoid; }
    .ttd td { width: 50%; text-align: center; vertical-align: top; font-size: 10px; }
    .ttd .nama { margin-top: 56px; font-weight: bold; text-decoration: underline; }
    .kaki { position: fixed; bottom: -22px; left: 0; right: 0; font-size: 7.5px; color: #6b7280; }
  </style>
</head>
<body>
  <div class="kop">
    <h1>Pemerintah {{ $desa->sebutan_desa }} {{ $desa->nama_desa }}</h1>
    <p>Kecamatan {{ $desa->nama_kecamatan }} · {{ $desa->nama_kabupaten }}</p>
  </div>
  <h2>Kartu Inventaris {{ $item->isTanah() ? 'Tanah' : 'Barang' }}</h2>
  <p class="sub">{{ $item->kode_barang }} · posisi {{ $tgl($dicetak) }}</p>

  <table class="data">
    @foreach ($baris as $l => $v)
      <tr><td class="lbl">{{ $l }}</td><td>{{ $v }}</td></tr>
    @endforeach
  </table>

  <table class="ttd">
    <tr>
      <td>Mengetahui,<br>Kepala {{ $desa->sebutan_desa }} {{ $desa->nama_desa }}<div class="nama">{{ $desa->nama_kepala_desa ?: '........................................' }}</div>@if($desa->nip_kepala_desa)NIP. {{ $desa->nip_kepala_desa }}@endif</td>
      <td>{{ $desa->nama_desa }}, {{ $tgl($dicetak) }}<br>Pengurus Barang / Sekretaris Desa<div class="nama">{{ $desa->nama_sekretaris ?: '........................................' }}</div>@if($desa->nip_sekretaris)NIP. {{ $desa->nip_sekretaris }}@endif</td>
    </tr>
  </table>

  <div class="kaki">Dicetak {{ $dicetak->translatedFormat('d M Y H:i') }} · Inventaris & Kekayaan Desa (Permendagri No. 1 Tahun 2016 tentang Pengelolaan Aset Desa)</div>
</body>
</html>
