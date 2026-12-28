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
    .tte { margin-top: 10px; border: 1px solid #9aa5b1; page-break-inside: avoid; width: 100%; }
    .tte td { padding: 6px 8px; vertical-align: middle; font-size: 8pt; line-height: 1.35; color: #222; }
    .tte .kode { font-family: Courier, monospace; font-size: 9pt; font-weight: bold; letter-spacing: 1px; }
  </style>
</head>
<body>
{!! $isi !!}
@isset($tte)
<table class="tte">
  <tr>
    <td style="width: 92px;"><img src="{{ $qr }}" style="width: 84px; height: 84px;" alt="QR"></td>
    <td>
      @php
        $tteJabatan = $tte->jabatan ? " ({$tte->jabatan})" : "";
        $tteBsre = $tte->jenis === \App\Models\TteDokumen::BSRE ? " menggunakan sertifikat elektronik yang diterbitkan BSrE-BSSN" : "";
      @endphp
      <strong>Dokumen ini ditandatangani secara elektronik</strong> oleh {{ $tte->penandatangan }}{{ $tteJabatan }}
      pada {{ $tte->ditandatangani_pada->timezone(config('app.timezone'))->translatedFormat('d F Y, H:i') }}{{ $tteBsre }}.<br>
      Kode verifikasi: <span class="kode">{{ $tte->kode }}</span><br>
      Pindai QR atau buka {{ $tte->url_verifikasi }} untuk memeriksa keaslian dokumen ini.
    </td>
  </tr>
</table>
@endisset
</body>
</html>
