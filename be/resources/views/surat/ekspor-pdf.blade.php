<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Arsip Layanan Surat — Smart Desa</title>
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
  <h1>Arsip Layanan Surat — {{ \App\Models\IdentitasDesa::ambil()->sebutan_desa }} {{ \App\Models\IdentitasDesa::ambil()->nama_desa }}</h1>
  <p class="sub">Dicetak {{ $dicetak }} · {{ $surat->count() }} surat</p>

  <table>
    <thead>
      <tr>
        <th>No</th><th>No. Surat</th><th>Jenis Surat</th><th>Pemohon</th><th>NIK</th>
        <th>Dusun</th><th>Keperluan</th><th>Penanda Tangan</th><th>Tanggal</th><th>User</th><th>Status</th>
      </tr>
    </thead>
    <tbody>
      @foreach ($surat as $s)
      <tr>
        <td>{{ $loop->iteration }}</td>
        <td class="mono">{{ $s->no_surat ?? '—' }}</td>
        <td>{{ $s->nama_surat }}</td>
        <td>{{ $s->nama_pemohon }}@if ($s->isNonWarga()) (non-warga)@endif</td>
        <td class="mono">{{ $s->nik_pemohon ?? '—' }}</td>
        <td>{{ $s->penduduk?->dusun ?? '—' }}</td>
        <td>{{ $s->keperluan ?? '—' }}</td>
        <td>{{ $s->penandatangan ?? '—' }}</td>
        <td>{{ $s->tanggal->format('d-m-Y') }}</td>
        <td>{{ $s->user?->name ?? '—' }}</td>
        <td>{{ $s->status }}</td>
      </tr>
      @endforeach
    </tbody>
  </table>

  <p class="foot">Smart Desa — Sistem Informasi Desa · dokumen dihasilkan otomatis</p>
</body>
</html>
