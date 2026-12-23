<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Kartu Keluarga {{ $kk['no_kk'] }}</title>
  {{-- CSS sederhana yang aman untuk dompdf (tanpa flex/grid/var) --}}
  <style>
    @page { size: A4 landscape; margin: 12mm 12mm; }
    body { font-family: Helvetica, Arial, sans-serif; font-size: 8.5pt; color: #10243f; }
    h1 { text-align: center; font-size: 15pt; letter-spacing: 3px; margin: 0; }
    .no { text-align: center; font-size: 11pt; font-weight: bold; margin: 2px 0 10px; }
    .identitas { width: 100%; margin-bottom: 8px; }
    .identitas td { padding: 1px 3px; vertical-align: top; }
    .identitas .l { width: 135px; }
    .identitas .t { width: 8px; }
    .identitas .v { font-weight: bold; }
    .data { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    .data th { background: #dbe9f6; border: 1px solid #8eaccb; padding: 4px 3px; font-size: 7pt; text-transform: uppercase; }
    .data td { border: 1px solid #b6cde3; padding: 3px; text-align: center; }
    .data td.kiri { text-align: left; }
    .kaki { width: 100%; font-size: 7.5pt; color: #4a5d73; margin-top: 4px; }
  </style>
</head>
<body>
@php
  $isi = fn ($v) => filled($v) ? mb_strtoupper(trim((string) $v)) : '-';
  $nik = fn ($a) => $a->id === $p->id ? $a->nik : (\App\Models\Penduduk::samarkanNik($a->nik) ?? '-');
  $kiri = [['Nama Kepala Keluarga', $kk['kepala']], ['Alamat', $kk['alamat']], ['RT/RW', $kk['rt'] || $kk['rw'] ? $isi($kk['rt']).'/'.$isi($kk['rw']) : '-'], ['Dusun', $kk['dusun']]];
  $kanan = [['Desa/Kelurahan', $desa->nama_desa], ['Kecamatan', $desa->nama_kecamatan], ['Kabupaten/Kota', $desa->nama_kabupaten], ['Kode Pos', $desa->kode_pos], ['Provinsi', $desa->nama_provinsi]];
@endphp
  <h1>KARTU KELUARGA</h1>
  <div class="no">No. {{ $kk['no_kk'] }}</div>

  <table class="identitas">
    @for ($i = 0; $i < 5; $i++)
      <tr>
        @if (isset($kiri[$i]))<td class="l">{{ $kiri[$i][0] }}</td><td class="t">:</td><td class="v">{{ $isi($kiri[$i][1]) }}</td>@else<td></td><td></td><td></td>@endif
        <td class="l">{{ $kanan[$i][0] }}</td><td class="t">:</td><td class="v">{{ $isi($kanan[$i][1]) }}</td>
      </tr>
    @endfor
  </table>

  <table class="data">
    <thead><tr><th>No</th><th>Nama Lengkap</th><th>NIK</th><th>Jenis Kelamin</th><th>Tempat Lahir</th><th>Tanggal Lahir</th><th>Agama</th><th>Pendidikan</th><th>Jenis Pekerjaan</th><th>Gol. Darah</th></tr></thead>
    <tbody>
      @foreach ($kk['anggota'] as $a)
        <tr><td>{{ $loop->iteration }}</td><td class="kiri">{{ $isi($a->nama) }}</td><td>{{ $nik($a) }}</td><td>{{ $isi($a->jenis_kelamin_label) }}</td><td>{{ $isi($a->tempat_lahir) }}</td>
          <td>{{ $a->tanggal_lahir?->format('d-m-Y') ?? '-' }}</td><td>{{ $isi($a->agama) }}</td><td>{{ $isi($a->pendidikan_kk) }}</td><td>{{ $isi($a->pekerjaan) }}</td><td>{{ $isi($a->golongan_darah) }}</td></tr>
      @endforeach
    </tbody>
  </table>

  <table class="data">
    <thead><tr><th>No</th><th>Status Perkawinan</th><th>Status Hubungan dalam Keluarga</th><th>Kewarganegaraan</th><th>Nama Ayah</th><th>Nama Ibu</th></tr></thead>
    <tbody>
      @foreach ($kk['anggota'] as $a)
        <tr><td>{{ $loop->iteration }}</td><td>{{ $isi($a->status_kawin) }}</td><td>{{ $isi($a->shdk) }}</td><td>{{ $isi($a->kewarganegaraan) }}</td>
          <td class="kiri">{{ $isi($a->nama_ayah) }}</td><td class="kiri">{{ $isi($a->nama_ibu) }}</td></tr>
      @endforeach
    </tbody>
  </table>

  <table class="kaki">
    <tr>
      <td>{{ $kk['terbit'] ? 'Dikeluarkan tanggal '.$kk['terbit']->format('d-m-Y').' · ' : '' }}Dicetak dari Layanan Mandiri {{ $desa->nama_desa }}, {{ now()->format('d-m-Y H:i') }}</td>
      <td style="text-align:right">Tampilan data dari desa, bukan pengganti Kartu Keluarga.</td>
    </tr>
  </table>
</body>
</html>
