<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Data Penduduk — Smart Desa</title>
  <style>
    /* dompdf: CSS sederhana saja, tanpa flex/grid/webfont eksternal */
    * { font-family: DejaVu Sans, sans-serif; }
    body { font-size: 8.5px; color: #1f2933; margin: 18px; }
    h1 { font-size: 14px; margin: 0 0 2px; color: #16202b; }
    .sub { color: #6c757d; margin: 0 0 10px; font-size: 9px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: .5px solid #cfd6dd; padding: 3px 4px; text-align: left; vertical-align: top; }
    th { background: #e8f5ee; color: #14532d; font-size: 8px; text-transform: uppercase; }
    tr:nth-child(even) td { background: #f8f9fa; }
    .mono { font-family: DejaVu Sans Mono, monospace; font-size: 8px; }
    .foot { margin-top: 8px; color: #9aa5b1; font-size: 8px; }
  </style>
</head>
<body>
  <h1>Data Penduduk — Desa Sukamaju</h1>
  <p class="sub">Dicetak {{ $dicetak }} · {{ $penduduk->count() }} data</p>

  <table>
    <thead>
      <tr>
        <th>No</th><th>NIK</th><th>Nama</th><th>L/P</th><th>Tempat, Tgl Lahir</th>
        <th>Umur</th><th>Agama</th><th>Pendidikan</th><th>Pekerjaan</th>
        <th>Kawin</th><th>Alamat</th><th>Status</th>
      </tr>
    </thead>
    <tbody>
      @foreach ($penduduk as $p)
      <tr>
        <td>{{ $loop->iteration }}</td>
        <td class="mono">{{ $p->nik_tersamar }}</td>
        <td>{{ $p->nama }}</td>
        <td>{{ $p->jenis_kelamin }}</td>
        <td>{{ $p->tempat_lahir }}, {{ $p->tanggal_lahir?->format('d-m-Y') }}</td>
        <td>{{ $p->umur }} th</td>
        <td>{{ $p->agama }}</td>
        <td>{{ $p->pendidikan_kk }}</td>
        <td>{{ $p->pekerjaan }}</td>
        <td>{{ $p->status_kawin }}</td>
        <td>{{ $p->dusun }} RT {{ $p->rt }}/RW {{ $p->rw }} — {{ $p->alamat }}</td>
        <td>{{ ucfirst($p->status_dasar) }}</td>
      </tr>
      @endforeach
    </tbody>
  </table>

  <p class="foot">Smart Desa — Sistem Informasi Desa · dokumen dihasilkan otomatis</p>
</body>
</html>
