{{-- Kartu Data Warga. $p = Penduduk pemilik akun, $desa = IdentitasDesa. Data hanya dibaca. --}}
@php
  $isi = fn ($v) => filled($v) ? mb_strtoupper(trim((string) $v)) : '-';
  $kata = preg_split('/\s+/', trim($p->nama));
  $inisial = mb_strtoupper(mb_substr($kata[0], 0, 1).mb_substr($kata[1] ?? '', 0, 1));
  $baris = [
      ['Nama', $isi($p->nama)],
      ['Tempat/Tgl Lahir', $isi($p->tempat_lahir).', '.($p->tanggal_lahir?->format('d-m-Y') ?? '-')],
      ['Jenis Kelamin', $isi($p->jenis_kelamin_label)],
      ['Gol. Darah', $isi($p->golongan_darah)],
      ['Alamat', $isi($p->alamat)],
      ['RT/RW', $p->rt || $p->rw ? $isi($p->rt).'/'.$isi($p->rw) : '-', true],
      ['Kel/Desa', $isi($desa->nama_desa), true],
      ['Kecamatan', $isi($desa->nama_kecamatan), true],
      ['Agama', $isi($p->agama)],
      ['Status Perkawinan', $isi($p->status_kawin)],
      ['Pekerjaan', $isi($p->pekerjaan)],
      ['Kewarganegaraan', $isi($p->kewarganegaraan)],
      ['Berlaku Hingga', 'SEUMUR HIDUP'],
  ];
@endphp
<article class="ws-kartu" aria-label="Kartu Data Warga {{ $p->nama }}">
  <header>
    <strong>PROVINSI {{ $isi($desa->nama_provinsi) }}</strong>
    <strong>KABUPATEN {{ $isi($desa->nama_kabupaten) }}</strong>
  </header>
  <p class="ws-kartu__nik"><span>NIK</span> {{ $isi($p->nik) }}</p>
  <div class="ws-kartu__badan">
    <dl>
      @foreach ($baris as $b)
        <dt @class(['is-jorok' => $b[2] ?? false])>{{ $b[0] }}</dt><dd>{{ $b[1] }}</dd>
      @endforeach
    </dl>
    <div class="ws-kartu__sisi">
      <div class="ws-kartu__inisial" aria-hidden="true">{{ $inisial }}</div>
      <div class="ws-kartu__terbit">{{ $isi($desa->nama_kabupaten) }}<br />{{ $p->created_at?->format('d-m-Y') ?? '-' }}<em>{{ $p->nama }}</em></div>
    </div>
  </div>
</article>
