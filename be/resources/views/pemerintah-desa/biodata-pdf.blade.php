<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Biodata {{ $p->nama_lengkap }}</title>
  @php
    $tgl = fn ($d) => $d ? $d->translatedFormat('d F Y') : '-';
    // dompdf tidak merender data-URI SVG inisial → foto hanya bila ada file unggahan
    $foto = $p->foto && \Illuminate\Support\Facades\Storage::disk('public')->exists($p->foto)
        ? \Illuminate\Support\Facades\Storage::disk('public')->path($p->foto) : null;
    $baris = [
        'Nama Lengkap' => $p->nama_lengkap,
        'NIK' => $p->nik ?? '-',
        'Tag ID Card' => $p->tag_id_card ?? '-',
        'Tempat, Tanggal Lahir' => ($p->tempat_lahir ?? '-').', '.$tgl($p->tanggal_lahir),
        'Jenis Kelamin' => \App\Models\PemerintahDesa::JK[$p->jenis_kelamin] ?? '-',
        'Agama' => $p->agama ?? '-',
        'Pendidikan' => $p->pendidikan ?? '-',
        'Jabatan' => $p->jabatan?->nama ?? '-',
        // Identitas kepegawaian yang terisi saja: NIP (+ pangkat) untuk ASN, NIPD untuk perangkat
        ...($p->nip ? ['NIP' => $p->nip, 'Pangkat / Golongan' => $p->pangkat_golongan ?? '-'] : []),
        ...($p->nipd ? ['NIPD' => $p->nipd] : []),
        'No. Keputusan Pengangkatan' => $p->no_sk_pengangkatan ?? '-',
        'Tgl. Keputusan Pengangkatan' => $tgl($p->tanggal_sk_pengangkatan),
        'No. Keputusan Pemberhentian' => $p->no_sk_pemberhentian ?? '-',
        'Tgl. Keputusan Pemberhentian' => $tgl($p->tanggal_sk_pemberhentian),
        'Masa Jabatan' => $p->masa_jabatan ?? '-',
        'Status' => $p->status_pegawai,
    ];
  @endphp
  <style>
    * { font-family: Helvetica, sans-serif; }
    body { font-size: 11px; color: #1f2933; margin: 36px 42px; }
    .kop { text-align: center; border-bottom: 2px solid #16202b; padding-bottom: 6px; margin-bottom: 18px; }
    .kop h1 { font-size: 15px; margin: 0; text-transform: uppercase; }
    .kop p { margin: 2px 0 0; font-size: 10px; color: #4b5563; }
    h2 { font-size: 13px; text-align: center; margin: 0 0 16px; text-decoration: underline; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data td { padding: 4px 4px; vertical-align: top; }
    td.lbl { width: 38%; color: #4b5563; }
    td.sep { width: 2%; }
    .foto { width: 90px; height: 120px; border: .5px solid #9aa5b1; object-fit: cover; }
    .ttd { margin-top: 36px; width: 45%; margin-left: 55%; text-align: center; }
    .muted { color: #6c757d; font-size: 9px; }
  </style>
</head>
<body>
  <div class="kop">
    <h1>Pemerintah {{ $desa->sebutan_desa }} {{ $desa->nama_desa }}</h1>
    <p>Kecamatan {{ $desa->nama_kecamatan }} · Kabupaten {{ $desa->nama_kabupaten }}</p>
  </div>
  <h2>BIODATA PERANGKAT {{ strtoupper($desa->sebutan_desa) }}</h2>
  <table style="width:100%"><tr>
    <td style="vertical-align:top">
      <table class="data">
        @foreach ($baris as $l => $v)
          <tr><td class="lbl">{{ $l }}</td><td class="sep">:</td><td>{{ $v }}</td></tr>
        @endforeach
      </table>
    </td>
    @if ($foto)
      <td style="width:100px; vertical-align:top; text-align:right"><img class="foto" src="{{ $foto }}" alt="" /></td>
    @endif
  </tr></table>
  <div class="ttd">
    <p>{{ $desa->nama_desa }}, {{ $dicetak }}</p>
    <p style="margin-top:60px"><strong>{{ $p->nama_lengkap }}</strong></p>
  </div>
  <p class="muted">Dicetak dari Smart Desa.</p>
</body>
</html>
