{{-- Kartu Data Warga bergaya e-KTP (ukuran ID-1). $p = Penduduk pemilik akun, $desa = IdentitasDesa.
     Hanya tampilan data desa; bukan dokumen kependudukan resmi. --}}
@php
  $isi = fn ($v) => filled($v) ? mb_strtoupper(trim((string) $v)) : '-';
  $baris = [
      ['Nama', $isi($p->nama)],
      ['Tempat/Tgl Lahir', $isi($p->tempat_lahir).', '.($p->tanggal_lahir?->format('d-m-Y') ?? '-')],
      ['Jenis Kelamin', $isi($p->jenis_kelamin_label), ['Gol. Darah', $isi($p->golongan_darah)]],
      ['Alamat', $isi($p->alamat)],
      ['RT/RW', $p->rt || $p->rw ? $isi($p->rt).'/'.$isi($p->rw) : '-', null, true],
      ['Kel/Desa', $isi($desa->nama_desa), null, true],
      ['Kecamatan', $isi($desa->nama_kecamatan), null, true],
      ['Agama', $isi($p->agama)],
      ['Status Perkawinan', $isi($p->status_kawin)],
      ['Pekerjaan', $isi($p->pekerjaan)],
      ['Kewarganegaraan', $isi($p->kewarganegaraan)],
      ['Berlaku Hingga', 'SEUMUR HIDUP'],
  ];
  $foto = $p->foto && \Illuminate\Support\Facades\Storage::disk('public')->exists($p->foto) ? asset('storage/'.$p->foto) : null;
@endphp
<div class="ws-ektp-wadah">
  <article class="ws-ektp" aria-label="Kartu Data Warga {{ $p->nama }}">
    <header class="ws-ektp__kepala">
      <strong>PROVINSI {{ $isi($desa->nama_provinsi) }}</strong>
      <strong>KABUPATEN {{ $isi($desa->nama_kabupaten) }}</strong>
    </header>
    <p class="ws-ektp__nik"><span>NIK</span><b>: {{ $p->nik ?: '-' }}</b></p>
    <div class="ws-ektp__badan">
      <dl class="ws-ektp__data">
        @foreach ($baris as $b)
          <div @class(['ws-ektp__baris', 'is-jorok' => $b[3] ?? false])>
            <dt>{{ $b[0] }}</dt>
            <dd>{{ $b[1] }}@if ($b[2] ?? null)<span class="ws-ektp__sela"><span>{{ $b[2][0] }}</span> : {{ $b[2][1] }}</span>@endif</dd>
          </div>
        @endforeach
      </dl>
      <div class="ws-ektp__sisi">
        @if ($foto)
          <img class="ws-ektp__foto" src="{{ $foto }}" alt="Pasfoto {{ $p->nama }}" />
        @else
          <div class="ws-ektp__foto ws-ektp__foto--inisial" aria-hidden="true">{{ $p->inisial }}</div>
        @endif
        <div class="ws-ektp__terbit">{{ $isi($desa->nama_kabupaten) }}<br />{{ ($p->created_at ?? now())->format('d-m-Y') }}</div>
        <div class="ws-ektp__ttd">{{ $p->nama }}</div>
      </div>
    </div>
  </article>
</div>
