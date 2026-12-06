<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>{{ $surat->no_surat ?? $surat->nama_surat }}</title>
  {{-- CSS sederhana yang aman untuk dompdf (tanpa flex/grid/var) --}}
  <style>
    /* Helvetica = font inti PDF (tidak di-embed → file kecil); muat 1 halaman A4 */
    @page { size: A4; margin: 14mm 20mm; }
    body { font-family: Helvetica, Arial, sans-serif; font-size: 11pt; line-height: 1.35; color: #000; }
    p { margin: 0 0 6px; }
    table { border-collapse: collapse; page-break-inside: avoid; }
    td { vertical-align: top; padding: 1px 2px; }
    img { max-width: 100%; }
  </style>
</head>
<body>
{!! $isi !!}
</body>
</html>
